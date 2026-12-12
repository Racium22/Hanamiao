<?php
declare(strict_types=1);

/**
 * FILE: actions/logout_action.php
 * Đăng xuất phiên người dùng Storefront an toàn (POST + CSRF + xóa Cookie + session_destroy).
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../functions/helpers.php';

initSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=home');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Yêu cầu đăng xuất không hợp lệ.');
    header('Location: ../index.php?page=home');
    exit;
}

logoutUser();
header('Location: ../index.php?page=home');
exit;

