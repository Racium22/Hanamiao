<?php
declare(strict_types=1);

/**
 * FILE: actions/register_action.php
 * Xử lý đăng ký tài khoản khách hàng mới (MaVaiTro = 'khachhang').
 */

// Nạp các tệp cấu hình xác thực, kết nối CSDL và hàm tiện ích
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';

// Khởi tạo phiên làm việc (Session)
initSession();

// Chỉ chấp nhận yêu cầu POST từ biểu mẫu đăng ký
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=register');
    exit;
}

// Kiểm tra mã bảo mật CSRF token
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=register');
    exit;
}

// Nhận dữ liệu đăng ký từ POST và lưu tạm vào Session để điền lại nếu có lỗi
$tenNd = trim((string)($_POST['ten_nd'] ?? ''));
$tenDangNhap = trim((string)($_POST['ten_dang_nhap'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$matKhau = (string)($_POST['mat_khau'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

$_SESSION['old_register'] = [
    'ten_nd' => $tenNd,
    'ten_dang_nhap' => $tenDangNhap,
    'email' => $email,
];

// Kiểm tra tính hợp lệ (validate) của họ tên, tên đăng nhập, email và mật khẩu
if ($tenNd === '' || $tenDangNhap === '' || $email === '') {
    setFlash('error', 'Vui lòng điền đầy đủ Họ tên, Tên đăng nhập và Email.');
    header('Location: ../index.php?page=register');
    exit;
}

if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $tenDangNhap)) {
    setFlash('error', 'Tên đăng nhập chỉ gồm chữ, số, dấu chấm, gạch ngang/dưới (3–60 ký tự).');
    header('Location: ../index.php?page=register');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Địa chỉ Email không đúng định dạng.');
    header('Location: ../index.php?page=register');
    exit;
}

if (mb_strlen($matKhau) < 6) {
    setFlash('error', 'Mật khẩu phải có ít nhất 6 ký tự.');
    header('Location: ../index.php?page=register');
    exit;
}

if ($matKhau !== $confirm) {
    setFlash('error', 'Mật khẩu nhập lại không khớp.');
    header('Location: ../index.php?page=register');
    exit;
}

try {
    // Kết nối CSDL và kiểm tra trùng lặp tên đăng nhập, email
    $pdo = getConnection();

    $dupUser = $pdo->prepare('SELECT ID_ND FROM NguoiDung WHERE TenDangNhap = ? LIMIT 1');
    $dupUser->execute([$tenDangNhap]);
    if ($dupUser->fetch()) {
        setFlash('error', 'Tên đăng nhập "' . $tenDangNhap . '" đã được sử dụng.');
        header('Location: ../index.php?page=register');
        exit;
    }

    $dupEmail = $pdo->prepare('SELECT ID_ND FROM NguoiDung WHERE Email = ? LIMIT 1');
    $dupEmail->execute([$email]);
    if ($dupEmail->fetch()) {
        setFlash('error', 'Email "' . $email . '" đã tồn tại trong hệ thống.');
        header('Location: ../index.php?page=register');
        exit;
    }

    // Băm mật khẩu an toàn và thêm tài khoản khách hàng mới vào bảng NguoiDung
    $hash = password_hash($matKhau, PASSWORD_DEFAULT);
    $ins = $pdo->prepare(
        'INSERT INTO NguoiDung (TenND, TenDangNhap, Email, MatKhau, MaVaiTro, TrangThai)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    $ins->execute([$tenNd, $tenDangNhap, $email, $hash, 'khachhang']);

    // Xóa dữ liệu form tạm và chuyển hướng sang trang đăng nhập (PRG)
    unset($_SESSION['old_register']);
    setFlash('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
    header('Location: ../index.php?page=login');
    exit;
} catch (PDOException $exception) {
    // Xử lý ngoại lệ CSDL, ghi log và thông báo lỗi cho người dùng
    error_log('[Hanamiao Storefront Register] ' . $exception->getMessage());
    setFlash('error', 'Không thể tạo tài khoản lúc này. Vui lòng thử lại sau.');
    header('Location: ../index.php?page=register');
    exit;
}

