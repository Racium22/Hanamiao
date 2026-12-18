<?php
declare(strict_types=1);

/**
 * FILE: actions/logout_action.php
 * Đăng xuất phiên người dùng Storefront an toàn (POST + CSRF + xóa Cookie + session_destroy).
 */

// Nạp tệp cấu hình xác thực và hàm tiện ích
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/helpers.php';

// Khởi tạo phiên làm việc (Session)
initSession();

// Chỉ chấp nhận yêu cầu POST để tránh đăng xuất trái phép qua liên kết GET
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=home');
    exit;
}

// Kiểm tra mã bảo mật CSRF token
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Yêu cầu đăng xuất không hợp lệ.');
    header('Location: ../index.php?page=home');
    exit;
}

// Hủy phiên đăng nhập và chuyển hướng về trang chủ theo mô hình PRG
logoutUser();
header('Location: ../index.php?page=home');
exit;

