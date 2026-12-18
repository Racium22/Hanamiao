<?php
declare(strict_types=1);

/**
 * FILE: actions/customer_order_action.php
 * Xử lý Khách hàng tự Sửa thông tin đơn hàng hoặc Hủy đơn hàng:
 * - ChoXacNhan: luôn cho phép sửa/hủy.
 * - DangChuanBi: chỉ cho phép sửa/hủy trong CÙNG NGÀY ĐẶT; khi hủy tự động hoàn kho hoa bằng PDO Transaction.
 * - Sang ngày mới sau khi đã duyệt (hoặc DangGiao/HoanThanh/DaHuy): chặn triệt để ở phía server.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/business_functions.php';

initSession();
requireLogin('../index.php?page=login');

$returnStatus = trim((string)($_POST['return_status'] ?? 'all'));
$allowedTabs = ['all', 'ChoXacNhan', 'DangChuanBi', 'DangGiao', 'HoanThanh', 'DaHuy'];
if (!in_array($returnStatus, $allowedTabs, true)) {
    $returnStatus = 'all';
}
$backUrl = '../index.php?page=my_orders' . ($returnStatus === 'all' ? '' : '&status=' . urlencode($returnStatus));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=my_orders');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ' . $backUrl);
    exit;
}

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

    $perm = canCustomerModifyOrder($order);
    $orderCode = '#DH' . str_pad((string)$idDh, 4, '0', STR_PAD_LEFT);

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

            $restoreStmt = $pdo->prepare('UPDATE Hoa SET SoLuongTon = SoLuongTon + ? WHERE ID_H = ?');
            foreach ($restoreList as $item) {
                $hoanQty = (int)$item['TongBongHoan'];
                $idH = (int)$item['ID_H'];
                $restoreStmt->execute([$hoanQty, $idH]);
                restoreFlowerStockFifo($pdo, $idH, $hoanQty);
            }
            $restoredStock = true;
        }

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

    // action === 'update_info'
    if (!$perm['can_edit']) {
        $pdo->rollBack();
        setFlash('error', $perm['reason']);
        header('Location: ' . $backUrl);
        exit;
    }

    $tenKhach = trim((string)($_POST['ten_khach'] ?? ''));
    $sdtKhach = preg_replace('/\s+/', '', trim((string)($_POST['sdt_khach'] ?? '')));
    $tenNguoiNhan = trim((string)($_POST['ten_nguoi_nhan'] ?? ''));
    $sdtNguoiNhan = preg_replace('/\s+/', '', trim((string)($_POST['sdt_nguoi_nhan'] ?? '')));
    $diaChiGiao = trim((string)($_POST['dia_chi_giao'] ?? ''));
    $ngayGiaoRaw = trim((string)($_POST['ngay_giao'] ?? ''));
    $ghiChu = trim((string)($_POST['ghi_chu'] ?? ''));

    $editBack = $backUrl . '&edit=' . $idDh;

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
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Customer Order Action] ' . $exception->getMessage());
    setFlash('error', 'Không thể xử lý đơn hàng lúc này.');
}

header('Location: ' . $backUrl);
exit;

