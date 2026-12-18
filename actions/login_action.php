<?php
declare(strict_types=1);

/**
 * FILE: actions/login_action.php
 * Xử lý đăng nhập thành viên (POST + CSRF + password_verify + session_regenerate_id).
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';

initSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=login');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ. Vui lòng thử lại.');
    header('Location: ../index.php?page=login');
    exit;
}

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$_SESSION['old_login'] = ['username' => $username];

if ($username === '' || $password === '') {
    setFlash('error', 'Vui lòng nhập đầy đủ tên đăng nhập/email và mật khẩu.');
    header('Location: ../index.php?page=login');
    exit;
}

try {
    $pdo = getConnection();
    $stmt = $pdo->prepare(
        'SELECT nd.ID_ND, nd.TenND, nd.TenDangNhap, nd.Email, nd.MatKhau, nd.MaVaiTro, nd.TrangThai, vt.TenVaiTro
         FROM NguoiDung nd
         INNER JOIN VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
         WHERE nd.TenDangNhap = ? OR nd.Email = ?
         LIMIT 1'
    );
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    // Xác thực mật khẩu bằng password_verify và kiểm tra trạng thái hoạt động của tài khoản
    if (!$user || !password_verify($password, (string)$user['MatKhau'])) {
        setFlash('error', 'Sai tên đăng nhập/email hoặc mật khẩu.');
        header('Location: ../index.php?page=login');
        exit;
    }

    if ((int)$user['TrangThai'] !== 1) {
        setFlash('error', 'Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ quản trị viên.');
        header('Location: ../index.php?page=login');
        exit;
    }

    unset($_SESSION['old_login']);
    loginUser($user);
    setFlash('success', 'Đăng nhập thành công. Xin chào ' . $user['TenND'] . '!');
    header('Location: ../index.php?page=home');
    exit;
} catch (PDOException $exception) {
    error_log('[Hanamiao Storefront Login] ' . $exception->getMessage());
    setFlash('error', 'Không thể kết nối cơ sở dữ liệu. Vui lòng thử lại sau.');
    header('Location: ../index.php?page=login');
    exit;
}

