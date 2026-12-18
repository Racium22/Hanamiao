<?php
declare(strict_types=1);

/**
 * FILE: config/permission.php
 * Nhiệm vụ: Kiểm tra phân quyền RBAC phía máy chủ đọc trực tiếp từ CSDL (VaiTroQuyen)
 *           ở mỗi yêu cầu (chuẩn Lab 10 / TX07 / Lab 11 / TX08).
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';

/**
 * Lấy mã vai trò (MaVaiTro) của người dùng hiện tại; trả về 'guest' nếu chưa đăng nhập.
 */
function getCurrentRoleCode(): string
{
    $user = getCurrentUser();
    if ($user === null) {
        return 'guest';
    }
    $role = trim((string)($user['MaVaiTro'] ?? $user['Quyen'] ?? 'guest'));
    return $role !== '' ? $role : 'guest';
}

/**
 * Đọc danh sách MaQuyen của vai trò trực tiếp từ bảng VaiTroQuyen.
 * Cache nội bộ trong phạm vi 1 HTTP request để tránh truy vấn lặp lại nhiều lần.
 */
function loadRolePermissions(?PDO $pdo = null, ?string $roleCode = null, bool $forceReload = false): array
{
    static $cache = [];

    $role = $roleCode ?? getCurrentRoleCode();
    if ($role === 'admin') {
        return ['*'];
    }

    if (!$forceReload && isset($cache[$role])) {
        return $cache[$role];
    }

    try {
        $conn = $pdo instanceof PDO ? $pdo : getConnection();
        $stmt = $conn->prepare('SELECT MaQuyen FROM VaiTroQuyen WHERE MaVaiTro = ?');
        $stmt->execute([$role]);
        $perms = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $cache[$role] = is_array($perms) ? $perms : [];
    } catch (PDOException $exception) {
        error_log('[Hanamiao RBAC Load] ' . $exception->getMessage());
        $cache[$role] = [];
    }

    return $cache[$role];
}

/**
 * Kiểm tra người dùng hiện tại có sở hữu mã quyền cụ thể hay không (admin toàn quyền, permission.manage chỉ dành cho admin).
 */
function hasPermission(string $permissionCode, ?PDO $pdo = null): bool
{
    if ($permissionCode === 'public') {
        return true;
    }

    $role = getCurrentRoleCode();
    if ($role === 'admin') {
        return true;
    }

    if ($permissionCode === 'permission.manage') {
        // Quy ước Lab 10 & anh1.jpg: chỉ Admin được phân quyền để chống tự nâng quyền
        return false;
    }

    $permissions = loadRolePermissions($pdo, $role);
    return in_array($permissionCode, $permissions, true);
}

/**
 * Kiểm tra người dùng có ít nhất một trong các mã quyền trong danh sách hay không.
 */
function hasAnyPermission(array $permissionCodes, ?PDO $pdo = null): bool
{
    foreach ($permissionCodes as $code) {
        if (hasPermission((string)$code, $pdo)) {
            return true;
        }
    }
    return false;
}

/**
 * Trả mã HTTP 403 Forbidden cùng giao diện thông báo từ chối truy cập và dừng thực thi ngay lập tức.
 */
function renderForbiddenAndExit(string $message = 'Bạn không có quyền truy cập chức năng này.', string $backUrl = 'index.php?page=dashboard'): void
{
    http_response_code(403);
    $safeMsg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $safeBack = htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
        . '<title>403 — Không có quyền truy cập</title></head>'
        . '<body style="font-family:Inter,Arial,sans-serif;background:#f4f4f6;color:#2c2c2c;margin:0;padding:40px 16px;">'
        . '<div style="max-width:520px;margin:40px auto;background:#fff;border:1px solid #e4e4e7;border-radius:10px;padding:28px;">'
        . '<h1 style="margin:0 0 10px;font-size:20px;color:#7a2e4d;">403 — Không có quyền truy cập</h1>'
        . '<p style="margin:0 0 20px;color:#52525b;line-height:1.5;">' . $safeMsg . '</p>'
        . '<a href="' . $safeBack . '" style="display:inline-block;padding:8px 16px;border:1px solid #d4d4d8;border-radius:6px;color:#2c2c2c;text-decoration:none;font-size:14px;">Quay lại</a>'
        . '</div></body></html>';
    exit;
}

/**
 * Guard phía server cho các trang/action: bắt buộc đăng nhập và có đúng mã quyền RBAC mới được chạy tiếp.
 */
function requirePermission(string $permissionCode, ?PDO $pdo = null, string $backUrl = '../index.php?page=dashboard'): void
{
    if (!isLoggedIn()) {
        http_response_code(403);
        renderForbiddenAndExit('Vui lòng đăng nhập với tài khoản được cấp quyền để tiếp tục.', $backUrl);
    }

    if (!hasPermission($permissionCode, $pdo)) {
        renderForbiddenAndExit('Tài khoản của bạn không có quyền "' . $permissionCode . '" để thực hiện thao tác này.', $backUrl);
    }
}

/**
 * Guard riêng cho các thao tác tối cao (như phân quyền): chỉ cho phép vai trò 'admin'.
 */
function requireAdmin(string $backUrl = '../index.php?page=dashboard'): void
{
    if (getCurrentRoleCode() !== 'admin') {
        renderForbiddenAndExit('Chỉ Quản trị viên (Admin) mới được phép truy cập chức năng phân quyền này.', $backUrl);
    }
}

