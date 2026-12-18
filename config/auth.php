<?php
declare(strict_types=1);

/**
 * FILE: config/auth.php
 * Nhiệm vụ: Quản lý Session độc lập (session_name), CSRF Token và trạng thái đăng nhập
 *           cho cả khu vực Storefront và khu vực Quản trị.
 */

const HANAMIAO_SESSION_NAME = 'HANAMIAO_SESSION';

// Khởi tạo Session với cookie HttpOnly và SameSite=Lax
function initSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(HANAMIAO_SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Sinh và xác thực CSRF token chống giả mạo yêu cầu liên trang
function generateCsrfToken(): string
{
    initSession();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfInput(): string
{
    $token = htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verifyCsrfToken(?string $token): bool
{
    initSession();
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function getCurrentUser(): ?array
{
    initSession();
    if (isset($_SESSION['auth_user']) && is_array($_SESSION['auth_user'])) {
        return $_SESSION['auth_user'];
    }
    // Tương thích ngược nếu còn phiên cũ admin_user
    if (isset($_SESSION['admin_user']) && is_array($_SESSION['admin_user'])) {
        return $_SESSION['admin_user'];
    }
    return null;
}

function isLoggedIn(): bool
{
    return getCurrentUser() !== null;
}

function getCurrentAdmin(): ?array
{
    return getCurrentUser();
}

function isAdminLoggedIn(): bool
{
    $user = getCurrentUser();
    if ($user === null) {
        return false;
    }
    $role = (string)($user['MaVaiTro'] ?? $user['Quyen'] ?? 'guest');
    return $role !== '' && $role !== 'guest' && $role !== 'khachhang';
}

function isCustomerLoggedIn(): bool
{
    $user = getCurrentUser();
    if ($user === null) {
        return false;
    }
    $role = (string)($user['MaVaiTro'] ?? $user['Quyen'] ?? 'guest');
    return $role === 'khachhang';
}

// Thiết lập phiên đăng nhập và tái sinh Session ID để chống Session Fixation
function loginUser(array $user): void
{
    initSession();
    session_regenerate_id(true);

    // Giữ lại giỏ hàng nếu khách đã thêm sản phẩm trước khi đăng nhập
    $savedCart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];

    $roleCode = (string)($user['MaVaiTro'] ?? $user['Quyen'] ?? 'khachhang');
    $roleName = (string)($user['TenVaiTro'] ?? ($roleCode === 'admin' ? 'Quản trị viên' : $roleCode));

    $payload = [
        'ID_ND' => (int)$user['ID_ND'],
        'TenND' => (string)$user['TenND'],
        'TenDangNhap' => (string)$user['TenDangNhap'],
        'Email' => (string)($user['Email'] ?? ''),
        'MaVaiTro' => $roleCode,
        'TenVaiTro' => $roleName,
        // Giữ khóa Quyen tương thích ngược
        'Quyen' => $roleCode,
    ];

    $_SESSION = [];
    $_SESSION['cart'] = $savedCart;
    $_SESSION['auth_user'] = $payload;
    if ($roleCode !== 'khachhang' && $roleCode !== 'guest') {
        $_SESSION['admin_user'] = $payload;
    }
    $_SESSION['user_id'] = $payload['ID_ND'];
    $_SESSION['username'] = $payload['TenDangNhap'];
    $_SESSION['ho_ten'] = $payload['TenND'];
    $_SESSION['role_code'] = $roleCode;
}

function loginAdmin(array $user): void
{
    loginUser($user);
}

function refreshSessionUser(array $updatedFields): void
{
    initSession();
    if (!isset($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
        return;
    }
    foreach (['TenND', 'TenDangNhap', 'Email', 'MaVaiTro', 'TenVaiTro'] as $k) {
        if (array_key_exists($k, $updatedFields)) {
            $_SESSION['auth_user'][$k] = (string)$updatedFields[$k];
        }
    }
    $_SESSION['auth_user']['Quyen'] = $_SESSION['auth_user']['MaVaiTro'];
    if (isset($_SESSION['admin_user'])) {
        $_SESSION['admin_user'] = $_SESSION['auth_user'];
    }
    $_SESSION['username'] = $_SESSION['auth_user']['TenDangNhap'];
    $_SESSION['ho_ten'] = $_SESSION['auth_user']['TenND'];
    $_SESSION['role_code'] = $_SESSION['auth_user']['MaVaiTro'];
}

// Hủy phiên đăng nhập và xóa cookie phiên phía trình duyệt
function logoutUser(): void
{
    initSession();
    $_SESSION = [];
    session_unset();

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }

    session_destroy();
}

function logoutAdmin(): void
{
    logoutUser();
}

function requireLogin(string $loginUrl = 'index.php?page=login'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

function requireAdminLogin(string $loginUrl = 'login.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
    if (!isAdminLoggedIn()) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>403 — Không có quyền truy cập</title></head>'
            . '<body style="font-family:Inter,Arial,sans-serif;padding:32px;color:#2c2c2c;">'
            . '<h1>403 — Không có quyền truy cập khu vực quản trị</h1>'
            . '<p>Tài khoản khách hàng không được phép truy cập khu vực quản trị.</p>'
            . '<p><a href="../index.php?page=home">Quay lại cửa hàng Hanamiao</a></p>'
            . '</body></html>';
        exit;
    }
}

function requireRole(array $allowedRoles, string $fallbackUrl = 'index.php?page=dashboard'): void
{
    requireAdminLogin();
    $user = getCurrentUser();
    $role = (string)($user['MaVaiTro'] ?? 'guest');
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>403 — Không có quyền truy cập</title></head>'
            . '<body style="font-family:Inter,Arial,sans-serif;padding:32px;color:#2c2c2c;">'
            . '<h1>403 — Bạn không có quyền thực hiện chức năng này</h1>'
            . '<p><a href="' . htmlspecialchars($fallbackUrl, ENT_QUOTES, 'UTF-8') . '">Quay lại</a></p>'
            . '</body></html>';
        exit;
    }
}
