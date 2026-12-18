<?php
declare(strict_types=1);

/**
 * FILE: actions/customer_order_action.php
 * Xử lý Khách hàng tự Sửa thông tin đơn hàng hoặc Hủy đơn hàng:
 * - ChoXacNhan: luôn cho phép sửa/hủy.
 * - DangChuanBi: chỉ cho phép sửa/hủy trong CÙNG NGÀY ĐẶT; khi hủy tự động hoàn kho hoa bằng PDO Transaction.
 * - Sang ngày mới sau khi đã duyệt (hoặc DangGiao/HoanThanh/DaHuy): chặn triệt để ở phía server.
 */

// Nạp các tệp cấu hình xác thực, kết nối CSDL, hàm tiện ích và nghiệp vụ
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/business_functions.php';

// Khởi tạo session và yêu cầu đăng nhập khách hàng
initSession();
requireLogin('../index.php?page=login');

// Xác định tab trạng thái đơn hàng để quay lại đúng bộ lọc sau khi xử lý
$returnStatus = trim((string)($_POST['return_status'] ?? 'all'));
$allowedTabs = ['all', 'ChoXacNhan', 'DangChuanBi', 'DangGiao', 'HoanThanh', 'DaHuy'];
if (!in_array($returnStatus, $allowedTabs, true)) {
    $returnStatus = 'all';
}
$backUrl = '../index.php?page=my_orders' . ($returnStatus === 'all' ? '' : '&status=' . urlencode($returnStatus));

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=my_orders');
    exit;
}

// Kiểm tra mã bảo mật CSRF token
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ' . $backUrl);
    exit;
}

// Lấy thông tin khách hàng hiện tại và kiểm tra tham số hành động, mã đơn hàng
$currentUser = getCurrentUser();
$idKh = (int)($currentUser['ID_ND'] ?? 0);
$action = trim((string)($_POST['action'] ?? ''));
$idDh = filter_input(INPUT_POST, 'id_dh', FILTER_VALIDATE_INT) ?: 0;

if ($idDh <= 0 || !in_array($action, ['update_info', 'cancel'], true)) {
    setFlash('error', 'Yêu cầu thao tác đơn hàng không hợp lệ.');
    header('Location: ' . $backUrl);
    exit;
}

$pdo = null;
try {
    // Mở kết nối CSDL và bắt đầu Transaction, khóa bản ghi đơn hàng cần thao tác
    $pdo = getConnection();
    // Mở Transaction và khóa dòng đơn hàng (FOR UPDATE) để tránh xung đột trạng thái/kho
    $pdo->beginTransaction();

    $ordStmt = $pdo->prepare(
        'SELECT ID_DH, ID_KhachHang, NgayLapDon, NgayDuyet, TrangThaiDon
         FROM DonHang
         WHERE ID_DH = ? AND ID_KhachHang = ?
         FOR UPDATE'
    );
    $ordStmt->execute([$idDh, $idKh]);
    $order = $ordStmt->fetch();

    if (!$order) {
        $pdo->rollBack();
        setFlash('error', 'Không tìm thấy đơn hàng thuộc tài khoản của bạn.');
        header('Location: ' . $backUrl);
        exit;
    }

    // Kiểm tra quyền sửa/hủy đơn hàng theo trạng thái và quy tắc cùng ngày đặt
    $perm = canCustomerModifyOrder($order);
    $orderCode = '#DH' . str_pad((string)$idDh, 4, '0', STR_PAD_LEFT);

    // Trường hợp 1: Hủy đơn hàng
    if ($action === 'cancel') {
        if (!$perm['can_cancel']) {
            $pdo->rollBack();
            setFlash('error', $perm['reason']);
            header('Location: ' . $backUrl);
            exit;
        }

        $restoredStock = false;
        if ((string)$order['TrangThaiDon'] === 'DangChuanBi') {
            // Đơn đã duyệt trong cùng ngày đặt -> hoàn trả số bông hoa về kho trong Transaction
            $restoreReqStmt = $pdo->prepare(
                'SELECT t.ID_H, SUM(ct.SoLuong * t.SoBong) AS TongBongHoan
                 FROM ChiTietDonHang ct
                 INNER JOIN ThanhPhanBo t ON t.ID_SP = ct.ID_SP AND t.TrangThai = 1
                 WHERE ct.ID_DH = ?
                 GROUP BY t.ID_H'
            );
            $restoreReqStmt->execute([$idDh]);
            $restoreList = $restoreReqStmt->fetchAll();

            // Cộng lại tồn kho tổng và hoàn trả vào các lô hoa theo FIFO
            $restoreStmt = $pdo->prepare('UPDATE Hoa SET SoLuongTon = SoLuongTon + ? WHERE ID_H = ?');
            foreach ($restoreList as $item) {
                $hoanQty = (int)$item['TongBongHoan'];
                $idH = (int)$item['ID_H'];
                $restoreStmt->execute([$hoanQty, $idH]);
                restoreFlowerStockFifo($pdo, $idH, $hoanQty);
            }
            $restoredStock = true;
        }

        // Cập nhật trạng thái đơn sang DaHuy và xác nhận Transaction
        $upd = $pdo->prepare("UPDATE DonHang SET TrangThaiDon = 'DaHuy' WHERE ID_DH = ? AND ID_KhachHang = ?");
        $upd->execute([$idDh, $idKh]);
        $pdo->commit();

        setFlash(
            'success',
            'Đã hủy đơn hàng ' . $orderCode . ' thành công.' . ($restoredStock ? ' Hệ thống đã cập nhật hoàn nguyên liệu về tiệm.' : '')
        );
        header('Location: ' . $backUrl);
        exit;
    }

    // Trường hợp 2: Cập nhật thông tin giao nhận đơn hàng (action === 'update_info')
    if (!$perm['can_edit']) {
        $pdo->rollBack();
        setFlash('error', $perm['reason']);
        header('Location: ' . $backUrl);
        exit;
    }

    // Nhận và làm sạch dữ liệu chỉnh sửa từ biểu mẫu POST
    $tenKhach = trim((string)($_POST['ten_khach'] ?? ''));
    $sdtKhach = preg_replace('/\s+/', '', trim((string)($_POST['sdt_khach'] ?? '')));
    $tenNguoiNhan = trim((string)($_POST['ten_nguoi_nhan'] ?? ''));
    $sdtNguoiNhan = preg_replace('/\s+/', '', trim((string)($_POST['sdt_nguoi_nhan'] ?? '')));
    $diaChiGiao = trim((string)($_POST['dia_chi_giao'] ?? ''));
    $ngayGiaoRaw = trim((string)($_POST['ngay_giao'] ?? ''));
    $ghiChu = trim((string)($_POST['ghi_chu'] ?? ''));

    $editBack = $backUrl . '&edit=' . $idDh;

    // Kiểm tra hợp lệ (validate) thông tin người đặt, người nhận, địa chỉ và thời gian giao
    if ($tenKhach === '' || mb_strlen($tenKhach) > 120 || !preg_match('/^0\d{8,10}$/', $sdtKhach)) {
        $pdo->rollBack();
        setFlash('error', 'Họ tên hoặc SĐT người đặt không hợp lệ.');
        header('Location: ' . $editBack);
        exit;
    }
    if ($tenNguoiNhan === '' || mb_strlen($tenNguoiNhan) > 120 || !preg_match('/^0\d{8,10}$/', $sdtNguoiNhan)) {
        $pdo->rollBack();
        setFlash('error', 'Họ tên hoặc SĐT người nhận không hợp lệ.');
        header('Location: ' . $editBack);
        exit;
    }
    if ($diaChiGiao === '' || mb_strlen($diaChiGiao) > 255) {
        $pdo->rollBack();
        setFlash('error', 'Địa chỉ giao hoa không được để trống.');
        header('Location: ' . $editBack);
        exit;
    }
    $ts = strtotime($ngayGiaoRaw);
    if ($ngayGiaoRaw === '' || $ts === false || $ts < (time() - 300)) {
        $pdo->rollBack();
        setFlash('error', 'Thời gian giao dự kiến không hợp lệ hoặc ở trong quá khứ.');
        header('Location: ' . $editBack);
        exit;
    }

    // Cập nhật thông tin đơn hàng vào CSDL và xác nhận Transaction
    $upd = $pdo->prepare(
        'UPDATE DonHang
         SET TenKhach = ?, SDTKhach = ?, TenNguoiNhan = ?, SDTNguoiNhan = ?, DiaChiGiao = ?, NgayGiao = ?, GhiChu = ?
         WHERE ID_DH = ? AND ID_KhachHang = ?'
    );
    $upd->execute([
        $tenKhach,
        $sdtKhach,
        $tenNguoiNhan,
        $sdtNguoiNhan,
        $diaChiGiao,
        date('Y-m-d H:i:s', $ts),
        $ghiChu === '' ? null : mb_substr($ghiChu, 0, 255),
        $idDh,
        $idKh,
    ]);

    $pdo->commit();
    setFlash('success', 'Đã cập nhật thông tin đơn hàng ' . $orderCode . ' thành công.');
} catch (PDOException $exception) {
    // Xử lý ngoại lệ CSDL: hoàn tác Transaction nếu đang mở và ghi log lỗi
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Customer Order Action] ' . $exception->getMessage());
    setFlash('error', 'Không thể xử lý đơn hàng lúc này.');
}

// Chuyển hướng về danh sách đơn hàng theo mô hình PRG
header('Location: ' . $backUrl);
exit;

