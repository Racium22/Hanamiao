<?php
declare(strict_types=1);

/**
 * FILE: actions/order_save.php
 * Nhiệm vụ: Lưu đơn hàng mới (DonHang + ChiTietDonHang) bằng PDO Transaction.
 * Giá bán và tổng tiền được tính lại 100% ở phía server từ LichSuGia.
 */

// Nạp các tệp cấu hình xác thực, kết nối CSDL, hàm tiện ích và nghiệp vụ
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/business_functions.php';

// Khởi tạo phiên làm việc (Session)
initSession();

// Chỉ chấp nhận yêu cầu POST từ biểu mẫu thanh toán
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=checkout');
    exit;
}

// Kiểm tra mã bảo mật CSRF token
$token = $_POST['csrf_token'] ?? null;
if (!verifyCsrfToken(is_string($token) ? $token : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ. Vui lòng thử lại.');
    header('Location: ../index.php?page=checkout');
    exit;
}

// Kiểm tra giỏ hàng trong Session không được rỗng
$sessionCart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (count($sessionCart) === 0) {
    setFlash('error', 'Giỏ hàng của bạn đang trống.');
    header('Location: ../index.php?page=cart');
    exit;
}

// Nhận và chuẩn hóa dữ liệu thông tin đặt hàng từ POST
$old = [
    'ten_khach' => trim((string)($_POST['ten_khach'] ?? '')),
    'sdt_khach' => preg_replace('/\s+/', '', trim((string)($_POST['sdt_khach'] ?? ''))),
    'ten_nguoi_nhan' => trim((string)($_POST['ten_nguoi_nhan'] ?? '')),
    'sdt_nguoi_nhan' => preg_replace('/\s+/', '', trim((string)($_POST['sdt_nguoi_nhan'] ?? ''))),
    'dia_chi_giao' => trim((string)($_POST['dia_chi_giao'] ?? '')),
    'ngay_giao' => trim((string)($_POST['ngay_giao'] ?? '')),
    'ghi_chu' => trim((string)($_POST['ghi_chu'] ?? '')),
];

// Kiểm tra tính hợp lệ (validate) của thông tin người đặt, người nhận, địa chỉ và ngày giao
$errors = [];

if ($old['ten_khach'] === '' || mb_strlen($old['ten_khach']) > 120) {
    $errors['ten_khach'] = 'Vui lòng nhập họ tên người đặt (tối đa 120 ký tự).';
}
if (!preg_match('/^0\d{8,10}$/', $old['sdt_khach'])) {
    $errors['sdt_khach'] = 'Số điện thoại người đặt không hợp lệ (9–11 số, bắt đầu bằng 0).';
}
if ($old['ten_nguoi_nhan'] === '' || mb_strlen($old['ten_nguoi_nhan']) > 120) {
    $errors['ten_nguoi_nhan'] = 'Vui lòng nhập họ tên người nhận (tối đa 120 ký tự).';
}
if (!preg_match('/^0\d{8,10}$/', $old['sdt_nguoi_nhan'])) {
    $errors['sdt_nguoi_nhan'] = 'Số điện thoại người nhận không hợp lệ (9–11 số, bắt đầu bằng 0).';
}
if ($old['dia_chi_giao'] === '' || mb_strlen($old['dia_chi_giao']) > 255) {
    $errors['dia_chi_giao'] = 'Vui lòng nhập địa chỉ giao hoa đầy đủ.';
}

$deliveryTimestamp = strtotime($old['ngay_giao']);
if ($old['ngay_giao'] === '' || $deliveryTimestamp === false) {
    $errors['ngay_giao'] = 'Vui lòng chọn thời gian giao hợp lệ.';
} elseif ($deliveryTimestamp < (time() - 300)) {
    $errors['ngay_giao'] = 'Thời gian giao hoa không được ở trong quá khứ.';
}

// Nếu có lỗi nhập liệu, lưu lại dữ liệu cũ + danh sách lỗi vào Session và quay lại trang checkout
if (count($errors) > 0) {
    $_SESSION['checkout_old'] = $old;
    $_SESSION['checkout_errors'] = $errors;
    setFlash('error', 'Vui lòng kiểm tra lại các thông tin được đánh dấu đỏ.');
    header('Location: ../index.php?page=checkout');
    exit;
}

// Định dạng lại thời gian giao và ghi chú chuẩn để lưu CSDL
$ngayGiaoSql = date('Y-m-d H:i:s', $deliveryTimestamp);
$ghiChuSql = $old['ghi_chu'] !== '' ? mb_substr($old['ghi_chu'], 0, 255) : null;

$pdo = null;
try {
    // Kết nối CSDL và bắt đầu Transaction lưu đơn hàng cùng chi tiết đơn hàng
    $pdo = getConnection();
    // Transaction tạo đồng bộ DonHang + ChiTietDonHang; rollback nếu phát sinh lỗi hoặc thiếu nguyên liệu
    $pdo->beginTransaction();

    // Tải lại chi tiết sản phẩm & giá bán hiệu lực từ CSDL (không tin giá từ client)
    $cartData = getCartDetailedItems($pdo, $sessionCart);
    if (count($cartData['items']) === 0 || $cartData['has_issue']) {
        $pdo->rollBack();
        setFlash('error', 'Một số sản phẩm trong giỏ đã ngừng kinh doanh hoặc chưa có giá hiệu lực. Vui lòng kiểm tra lại giỏ hàng.');
        header('Location: ../index.php?page=cart');
        exit;
    }

    // Nghiệp vụ kho theo ngày giao:
    // - Giao trong ngày hôm nay: bắt buộc đủ tổng hoa nguyên liệu dùng chung trong kho hiện tại.
    // - Giao từ ngày mai trở đi: cho phép đặt trước tự do để tiệm nhập hoa mới.
    $isSameDayDelivery = (date('Y-m-d', $deliveryTimestamp) === date('Y-m-d'));
    if ($isSameDayDelivery && !empty($cartData['needs_preorder'])) {
        $pdo->rollBack();
        $_SESSION['checkout_old'] = $old;
        $_SESSION['checkout_errors'] = [
            'ngay_giao' => 'Kho hoa hôm nay không đủ nguyên liệu cho số lượng trong giỏ. Vui lòng chọn ngày giao từ ngày mai trở đi để tiệm nhập thêm hoa tươi, hoặc giảm số lượng.',
        ];
        setFlash('error', 'Kho hôm nay không đủ hoa cho đơn giao ngay trong ngày. Hãy chọn ngày giao từ ngày mai trở đi.');
        header('Location: ../index.php?page=checkout');
        exit;
    }

    // Tính tổng tiền đơn hàng ở phía server và gắn ID khách hàng nếu đã đăng nhập
    $tongTien = 0.0;
    foreach ($cartData['items'] as $item) {
        $tongTien += (float)$item['ThanhTien'];
    }

    $currentUser = getCurrentUser();
    $idKhachHang = $currentUser !== null ? (int)$currentUser['ID_ND'] : null;

    // Thêm bản ghi đơn hàng mới vào bảng DonHang với trạng thái ChoXacNhan
    $insertOrderSql = "INSERT INTO DonHang (
                           ID_ND, ID_KhachHang, NgayLapDon, TenKhach, SDTKhach, DiaChiGiao,
                           NgayGiao, TrangThaiDon, TenNguoiNhan, SDTNguoiNhan, GhiChu, TongTien
                       ) VALUES (NULL, ?, NOW(), ?, ?, ?, ?, 'ChoXacNhan', ?, ?, ?, ?)";
    $orderStmt = $pdo->prepare($insertOrderSql);
    $orderStmt->execute([
        $idKhachHang,
        $old['ten_khach'],
        $old['sdt_khach'],
        $old['dia_chi_giao'],
        $ngayGiaoSql,
        $old['ten_nguoi_nhan'],
        $old['sdt_nguoi_nhan'],
        $ghiChuSql,
        $tongTien,
    ]);

    $newOrderId = (int)$pdo->lastInsertId();

    // Thêm từng dòng sản phẩm vào bảng ChiTietDonHang
    $insertDetailSql = "INSERT INTO ChiTietDonHang (ID_DH, ID_SP, SoLuong, DonGia, ThanhTien)
                        VALUES (?, ?, ?, ?, ?)";
    $detailStmt = $pdo->prepare($insertDetailSql);

    foreach ($cartData['items'] as $item) {
        $detailStmt->execute([
            $newOrderId,
            (int)$item['ID_SP'],
            (int)$item['SoLuong'],
            (float)$item['GiaBan'],
            (float)$item['ThanhTien'],
        ]);
    }

    // Xác nhận (commit) Transaction lưu đơn hàng
    $pdo->commit();

    // Xóa giỏ hàng và dữ liệu tạm sau khi đặt đơn thành công
    unset($_SESSION['cart'], $_SESSION['checkout_old'], $_SESSION['checkout_errors']);

    // Tạo thông báo thành công và chuyển hướng sang trang tra cứu đơn hàng (PRG)
    $orderCode = '#DH' . str_pad((string)$newOrderId, 4, '0', STR_PAD_LEFT);
    setFlash('success', 'Đặt hàng thành công! Mã đơn hàng của bạn là ' . $orderCode . '.');

    $redirectParams = http_build_query([
        'page' => 'order_lookup',
        'id' => $newOrderId,
        'sdt' => $old['sdt_khach'],
        'placed' => 1,
    ]);
    header('Location: ../index.php?' . $redirectParams);
    exit;
} catch (PDOException $exception) {
    // Xử lý ngoại lệ CSDL: hoàn tác Transaction nếu đang mở, ghi log và quay lại trang checkout
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Order Save] ' . $exception->getMessage());
    $_SESSION['checkout_old'] = $old;
    setFlash('error', 'Có lỗi xảy ra khi lưu đơn hàng. Vui lòng thử lại sau.');
    header('Location: ../index.php?page=checkout');
    exit;
}

