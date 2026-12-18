<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/permission_save.php
 * Lưu ma trận phân quyền RBAC cho từng vai trò bằng PDO Transaction (chỉ Admin).
 * Lọc quyền hợp lệ qua whitelist, sau đó xóa và ghi lại trong Transaction.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

requireAdminLogin('../login.php');
requireAdmin('../index.php?page=dashboard');

$group = trim((string)($_POST['group'] ?? 'all'));
$redirectUrl = '../index.php?page=permissions' . ($group !== '' && $group !== 'all' ? '&group=' . urlencode($group) : '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=permissions');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ' . $redirectUrl);
    exit;
}

$selectedRole = trim((string)($_POST['ma_vai_tro'] ?? ''));
if ($selectedRole === '' || $selectedRole === 'admin') {
    setFlash('error', 'Vai trò không hợp lệ hoặc không được chỉnh sửa quyền của Admin.');
    header('Location: ' . $redirectUrl);
    exit;
}

try {
    $pdo = getConnection();

    $roleStmt = $pdo->prepare('SELECT TenVaiTro FROM VaiTro WHERE MaVaiTro = ? LIMIT 1');
    $roleStmt->execute([$selectedRole]);
    $roleName = $roleStmt->fetchColumn();
    if (!$roleName) {
        setFlash('error', 'Vai trò không tồn tại trong hệ thống.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Lấy toàn bộ quyền hợp lệ trong bảng Quyen (trừ permission.manage chỉ dành riêng Admin)
    $validPermissions = $pdo->query(
        "SELECT MaQuyen FROM Quyen WHERE MaQuyen <> 'permission.manage'"
    )->fetchAll(PDO::FETCH_COLUMN);

    $submitted = isset($_POST['permissions']) && is_array($_POST['permissions'])
        ? $_POST['permissions']
        : [];
    $visibleSubmitted = isset($_POST['visible_permissions']) && is_array($_POST['visible_permissions'])
        ? array_values(array_intersect($validPermissions, $_POST['visible_permissions']))
        : $validPermissions;

    $granted = array_values(array_intersect($visibleSubmitted, $submitted));

    // Transaction: xóa quyền cũ trong phạm vi nhóm đang hiển thị và ghi lại quyền mới
    $pdo->beginTransaction();
    try {
        if (count($visibleSubmitted) > 0) {
            $placeholders = implode(',', array_fill(0, count($visibleSubmitted), '?'));
            $delStmt = $pdo->prepare(
                "DELETE FROM VaiTroQuyen WHERE MaVaiTro = ? AND MaQuyen IN ({$placeholders})"
            );
            $delStmt->execute(array_merge([$selectedRole], $visibleSubmitted));
        }

        $insStmt = $pdo->prepare('INSERT INTO VaiTroQuyen (MaVaiTro, MaQuyen) VALUES (?, ?)');
        foreach ($granted as $permCode) {
            $insStmt->execute([$selectedRole, $permCode]);
        }

        $pdo->commit();
        setFlash('success', 'Đã lưu phân quyền cho vai trò "' . $roleName . '" (' . count($granted) . ' quyền được chọn).');
    } catch (Throwable $txError) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[Hanamiao Permission Save TX] ' . $txError->getMessage());
        setFlash('error', 'Không thể lưu phân quyền. Đã hoàn tác giao dịch.');
    }
} catch (PDOException $exception) {
    error_log('[Hanamiao Permission Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể kết nối cơ sở dữ liệu.');
}

header('Location: ' . $redirectUrl);
exit;

