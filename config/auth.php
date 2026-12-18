<?php
declare(strict_types=1);

/**
 * FILE: config/auth.php
 * Nhiệm vụ: Quản lý Session độc lập (session_name), CSRF Token và trạng thái đăng nhập
 *           cho cả khu vực Storefront và khu vực Quản trị (Lab 10 / TX06 / RBAC 5 bảng).
 */

// Tên cookie phiên làm việc riêng cho dự án Hanamiao
const HANAMIAO_SESSION_NAME = 'HANAMIAO_SESSION';

/**
 * Khởi tạo PHP Session với các cờ bảo mật cookie (HttpOnly, SameSite=Lax).
 */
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

/**
 * Sinh (hoặc lấy lại) mã CSRF ngẫu nhiên 64 ký tự hex lưu trong Session để chống giả mạo form.
 */
function generateCsrfToken(): string
{
    initSession();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Tạo thẻ <input type="hidden"> chứa mã CSRF để nhúng trực tiếp vào các biểu mẫu POST.
 */
function csrfInput(): string
{
    $token = htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Đối chiếu mã CSRF gửi từ form với mã trong Session bằng hash_equals (chống timing attack).
 */
function verifyCsrfToken(?string $token): bool
{
    initSession();
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Lấy thông tin người dùng hiện đang đăng nhập từ Session (trả null nếu là khách vãng lai).
 */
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

/**
 * Kiểm tra xem trình duyệt hiện tại đã đăng nhập tài khoản nào chưa.
 */
function isLoggedIn(): bool
{
    return getCurrentUser() !== null;
}

/**
 * Bí danh của getCurrentUser(), dùng cho ngữ cảnh khu vực quản trị.
 */
function getCurrentAdmin(): ?array
{
    return getCurrentUser();
}

/**
 * Kiểm tra người dùng hiện tại có phải là tài khoản nội bộ (khác guest và khachhang) hay không.
 */
function isAdminLoggedIn(): bool
{
    $user = getCurrentUser();
    if ($user === null) {
        return false;
    }
    $role = (string)($user['MaVaiTro'] ?? $user['Quyen'] ?? 'guest');
    return $role !== '' && $role !== 'guest' && $role !== 'khachhang';
}

/**
 * Kiểm tra người dùng hiện tại có đăng nhập với vai trò Khách hàng hay không.
 */
function isCustomerLoggedIn(): bool
{
    $user = getCurrentUser();
    if ($user === null) {
        return false;
    }
    $role = (string)($user['MaVaiTro'] ?? $user['Quyen'] ?? 'guest');
    return $role === 'khachhang';
}

/**
 * Thiết lập phiên đăng nhập mới: làm mới Session ID (chống Session Fixation) và lưu thông tin tài khoản.
 */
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
        // Giữ khóa tương thích ngược cho các đoạn mã cũ nếu có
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

/**
 * Bí danh của loginUser() dành cho luồng đăng nhập quản trị.
 */
function loginAdmin(array $user): void
{
    loginUser($user);
}

/**
 * Đồng bộ lại thông tin người dùng trong Session ngay sau khi cập nhật hồ sơ hoặc vai trò.
 */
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

/**
 * Đăng xuất an toàn: xóa sạch dữ liệu Session, hủy cookie trên trình duyệt và đóng phiên trên server.
 */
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

/**
 * Bí danh của logoutUser() dành cho khu vực quản trị.
 */
function logoutAdmin(): void
{
    logoutUser();
}

/**
 * Bảo vệ trang/action phía Storefront: bắt buộc đã đăng nhập, nếu chưa thì chuyển hướng về trang login.
 */
function requireLogin(string $loginUrl = 'index.php?page=login'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Bảo vệ khu vực Quản trị: chưa đăng nhập thì chuyển về login, nếu là khách hàng thì chặn 403 Forbidden.
 */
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

/**
 * Kiểm tra vai trò hiện tại có nằm trong danh sách vai trò cho phép hay không (trả 403 nếu không đạt).
 */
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
