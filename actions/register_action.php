<?php
declare(strict_types=1);

/**
 * FILE: actions/register_action.php
 * Xử lý đăng ký tài khoản khách hàng mới (MaVaiTro = 'khachhang').
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';

initSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=register');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=register');
    exit;
}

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

    // Băm mật khẩu an toàn và gán vai trò mặc định là khách hàng (khachhang)
    $hash = password_hash($matKhau, PASSWORD_DEFAULT);
    $ins = $pdo->prepare(
        'INSERT INTO NguoiDung (TenND, TenDangNhap, Email, MatKhau, MaVaiTro, TrangThai)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    $ins->execute([$tenNd, $tenDangNhap, $email, $hash, 'khachhang']);

    unset($_SESSION['old_register']);
    setFlash('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
    header('Location: ../index.php?page=login');
    exit;
} catch (PDOException $exception) {
    error_log('[Hanamiao Storefront Register] ' . $exception->getMessage());
    setFlash('error', 'Không thể tạo tài khoản lúc này. Vui lòng thử lại sau.');
    header('Location: ../index.php?page=register');
    exit;
}

