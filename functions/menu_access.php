<?php
declare(strict_types=1);

/**
 * FILE: functions/menu_access.php
 * Nhiệm vụ: Kiểm tra quyền mở trang, quyền hiển thị cây menu đa cấp (có $seen chống vòng lặp)
 *           và quyền thao tác nghiệp vụ trên từng menu theo chuẩn RBAC 5 bảng (Lab 11 / TX08).
 */

require_once __DIR__ . '/../config/permission.php';
require_once __DIR__ . '/menu_functions.php';

function canOpenPage(array $menu, ?PDO $pdo = null): bool
{
    $url = trim((string)($menu['url'] ?? ''));
    if ($url === '') {
        return false;
    }

    $perm = trim((string)($menu['MaQuyen'] ?? ''));
    if ($perm === 'public') {
        return true;
    }
    if ($perm === 'permission.manage') {
        return getCurrentRoleCode() === 'admin';
    }

    return $perm !== '' && hasPermission($perm, $pdo);
}

/**
 * Kiểm tra đệ quy một nút menu có thể hiển thị rõ hay bị làm mờ (Enable/Disable).
 * Dùng mảng $seen để chống vòng lặp vô hạn nếu dữ liệu ID_Cha bị lỗi.
 */
function canOpenMenuNode(array $menus, array $menu, ?PDO $pdo = null, array $seen = []): bool
{
    $id = (int)($menu['ID'] ?? 0);
    if ($id <= 0 || isset($seen[$id])) {
        return false;
    }
    $seen[$id] = true;

    $url = trim((string)($menu['url'] ?? ''));
    if ($url !== '') {
        return canOpenPage($menu, $pdo);
    }

    $children = layMenuCon($menus, $id);
    foreach ($children as $child) {
        if (canOpenMenuNode($menus, $child, $pdo, $seen)) {
            return true;
        }
    }

    return false;
}

function canMenuAction(array $menu, string $actionPermission, ?PDO $pdo = null): bool
{
    return canOpenPage($menu, $pdo) && hasPermission($actionPermission, $pdo);
}

function getMenuById(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT ID, ID_Cha, TenMenu, MoTa, url, MaQuyen, ViTri, ThuTu, TrangThai
         FROM Menu
         WHERE ID = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function extractPageKeyFromMenuUrl(string $url): string
{
    if (preg_match('/[?&]page=([A-Za-z0-9_]+)/', $url, $matches)) {
        return (string)$matches[1];
    }
    return '';
}

