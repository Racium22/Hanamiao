<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/permissions.php
 * Màn hình Ma trận phân quyền theo vai trò (RBAC) — chỉ dành cho Quản trị viên (Admin).
 */

// Chỉ cho phép vai trò Admin truy cập trang phân quyền
requireAdmin('index.php?page=dashboard');

$roles = [];
$permissions = [];
$grantedByRole = [];
$selectedGroup = trim((string)($_GET['group'] ?? 'all'));

$permGroups = [
    'all' => 'Tất cả quyền',
    'ops' => 'Vận hành & Đơn hàng',
    'product' => 'Sản phẩm & Giá',
    'inventory' => 'Kho hoa & Nhập/Hao hụt',
    'system' => 'Hệ thống',
];

$groupPrefixes = [
    'ops' => ['dashboard.', 'notification.', 'order.'],
    'product' => ['product.', 'bom.', 'price.'],
    'inventory' => ['flower.', 'supplier.', 'import.', 'wastage.'],
    'system' => ['user.', 'menu.', 'permission.', 'public'],
];

if ($pdo instanceof PDO) {
    try {
        $roles = $pdo->query(
            "SELECT MaVaiTro, TenVaiTro, MoTa
             FROM VaiTro
             WHERE MaVaiTro <> 'admin'
             ORDER BY FIELD(MaVaiTro, 'quanly', 'nhanvien', 'khachhang', 'guest'), MaVaiTro ASC"
        )->fetchAll();

        $allPermissions = $pdo->query(
            "SELECT MaQuyen, TenQuyen, MoTa
             FROM Quyen
             ORDER BY FIELD(MaQuyen,
                 'dashboard.view', 'notification.view',
                 'order.view', 'order.update', 'order.report',
                 'product.view', 'product.search', 'product.create', 'product.update', 'product.delete',
                 'bom.manage', 'price.manage',
                 'flower.view', 'flower.create', 'flower.update', 'flower.delete',
                 'supplier.manage', 'import.manage', 'wastage.manage',
                 'user.manage', 'menu.manage', 'permission.manage', 'public'
             ), MaQuyen ASC"
        )->fetchAll();

        if ($selectedGroup !== 'all' && isset($groupPrefixes[$selectedGroup])) {
            foreach ($allPermissions as $perm) {
                $code = (string)$perm['MaQuyen'];
                foreach ($groupPrefixes[$selectedGroup] as $prefix) {
                    if ($code === $prefix || str_starts_with($code, $prefix)) {
                        $permissions[] = $perm;
                        break;
                    }
                }
            }
        } else {
            $selectedGroup = 'all';
            $permissions = $allPermissions;
        }

        // Nạp bản đồ quyền đã cấp theo từng vai trò (VaiTroQuyen)
        $rows = $pdo->query('SELECT MaVaiTro, MaQuyen FROM VaiTroQuyen')->fetchAll();
        foreach ($rows as $row) {
            $grantedByRole[(string)$row['MaVaiTro']][(string)$row['MaQuyen']] = true;
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Permissions] ' . $exception->getMessage());
        $dbError = 'Không thể tải dữ liệu phân quyền.';
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Phân quyền theo vai trò</h1>
        <p class="admin-page-subtitle">
            Đánh dấu các quyền rồi nhấn <strong>Lưu quyền</strong> tại dòng tương ứng. Admin được toàn quyền theo mã PHP, không chỉnh ở bảng này.
        </p>
    </div>
</div>

<section class="admin-card">
    <div class="admin-card-head" style="flex-wrap:wrap;gap:10px;">
        <h2 class="admin-card-title">Ma trận Vai trò &times; Quyền nghiệp vụ (<?php echo count($permissions); ?> quyền)</h2>
        <div class="admin-row-actions">
            <?php foreach ($permGroups as $gKey => $gLabel): ?>
                <a
                    class="admin-btn admin-btn-sm <?php echo $selectedGroup === $gKey ? 'admin-btn-primary' : 'admin-btn-outline'; ?>"
                    href="index.php?page=permissions<?php echo $gKey === 'all' ? '' : '&amp;group=' . h($gKey); ?>"
                >
                    <?php echo h($gLabel); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (count($roles) === 0 || count($permissions) === 0): ?>
        <div class="admin-empty-inline"><p class="admin-muted">Chưa có dữ liệu vai trò hoặc quyền.</p></div>
    <?php else: ?>
        <?php foreach ($roles as $r): ?>
            <?php $formId = 'perm-form-' . preg_replace('/[^a-z0-9_]/i', '', (string)$r['MaVaiTro']); ?>
            <form id="<?php echo h($formId); ?>" action="actions/permission_save.php" method="post" hidden>
                <?php echo csrfInput(); ?>
                <input type="hidden" name="ma_vai_tro" value="<?php echo h($r['MaVaiTro']); ?>">
                <input type="hidden" name="group" value="<?php echo h($selectedGroup); ?>">
                <?php foreach ($permissions as $p): ?>
                    <input type="hidden" name="visible_permissions[]" value="<?php echo h($p['MaQuyen']); ?>">
                <?php endforeach; ?>
            </form>
        <?php endforeach; ?>

        <div class="admin-table-wrap">
            <table class="admin-table admin-rbac-table">
                <thead>
                    <tr>
                        <th style="min-width:155px;position:sticky;left:0;background:var(--surface-subtle,#f8fafc);z-index:2;">Vai trò</th>
                        <?php foreach ($permissions as $p): ?>
                            <th style="text-align:center;min-width:105px;" title="<?php echo h($p['MaQuyen'] . ' — ' . ($p['MoTa'] ?? '')); ?>">
                                <div><?php echo h($p['TenQuyen']); ?></div>
                                <div class="cell-sub" style="font-weight:400;font-size:11px;"><?php echo h($p['MaQuyen']); ?></div>
                            </th>
                        <?php endforeach; ?>
                        <th style="text-align:center;min-width:110px;">Lưu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roles as $r): ?>
                        <?php
                        $roleCode = (string)$r['MaVaiTro'];
                        $formId = 'perm-form-' . preg_replace('/[^a-z0-9_]/i', '', $roleCode);
                        ?>
                        <tr>
                            <td style="position:sticky;left:0;background:var(--surface,#fff);z-index:1;">
                                <div class="cell-primary"><?php echo h($r['TenVaiTro']); ?></div>
                                <div class="cell-sub"><code><?php echo h($roleCode); ?></code></div>
                            </td>
                            <?php foreach ($permissions as $p): ?>
                                <?php
                                $permCode = (string)$p['MaQuyen'];
                                $checked = isset($grantedByRole[$roleCode][$permCode]);
                                $isAdminOnlyPerm = ($permCode === 'permission.manage');
                                ?>
                                <td style="text-align:center;">
                                    <input
                                        type="checkbox"
                                        form="<?php echo h($formId); ?>"
                                        name="permissions[]"
                                        value="<?php echo h($permCode); ?>"
                                        aria-label="<?php echo h($r['TenVaiTro'] . ' - ' . $p['TenQuyen']); ?>"
                                        <?php echo $checked ? 'checked' : ''; ?>
                                        <?php echo $isAdminOnlyPerm ? 'disabled title="Chỉ Admin mới có quyền này theo mã PHP"' : ''; ?>
                                    >
                                </td>
                            <?php endforeach; ?>
                            <td style="text-align:center;">
                                <button type="submit" form="<?php echo h($formId); ?>" class="admin-btn admin-btn-primary admin-btn-sm">
                                    Lưu quyền
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

