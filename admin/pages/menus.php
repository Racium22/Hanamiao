<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/menus.php
 * Quản lý Menu đa cấp gắn mã quyền RBAC (Lab 08 / TX04 / Lab 11 / TX08).
 */

$menus = [];
$allMenusForParent = [];
$permissionsList = [];
$editMenu = null;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$filterPos = trim((string)($_GET['vitri'] ?? 'all'));
if (!in_array($filterPos, ['all', 'storefront', 'admin'], true)) {
    $filterPos = 'all';
}

if ($pdo instanceof PDO) {
    try {
        $allMenusForParent = getAllMenus($pdo, null, false);
        $menus = $filterPos === 'all' ? $allMenusForParent : getAllMenus($pdo, $filterPos, false);

        $permissionsList = $pdo->query(
            'SELECT MaQuyen, TenQuyen FROM Quyen ORDER BY MaQuyen ASC'
        )->fetchAll();

        if ($editId > 0) {
            $stmt = $pdo->prepare(
                'SELECT ID, ID_Cha, TenMenu, MoTa, url, MaQuyen, ViTri, ThuTu, TrangThai
                 FROM Menu WHERE ID = ? LIMIT 1'
            );
            $stmt->execute([$editId]);
            $editMenu = $stmt->fetch() ?: null;
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Menus] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách menu.';
    }
}

$menuNamesById = [0 => 'Menu gốc'];
foreach ($allMenusForParent as $m) {
    $menuNamesById[(int)$m['ID']] = (string)$m['TenMenu'];
}
$permNamesByCode = [];
foreach ($permissionsList as $p) {
    $permNamesByCode[(string)$p['MaQuyen']] = (string)$p['TenQuyen'];
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Quản lý menu đa cấp &amp; phân quyền</h1>
        <p class="admin-page-subtitle">Cấu hình cây menu đa cấp cho Storefront và Admin, gán mã quyền truy cập từ bảng Quyen (RBAC 5 bảng).</p>
    </div>
    <?php if ($editMenu): ?>
        <a class="admin-btn admin-btn-outline" href="index.php?page=menus">Thêm menu mới</a>
    <?php endif; ?>
</div>

<div class="admin-split-grid">
    <div class="admin-stack-col">
        <section class="admin-card">
            <div class="admin-card-head">
                <h2 class="admin-card-title"><?php echo $editMenu ? 'Cập nhật menu #' . (int)$editMenu['ID'] : 'Thêm danh mục menu'; ?></h2>
            </div>

            <form action="actions/menu_save.php" method="post" class="admin-form">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?php echo (int)($editMenu['ID'] ?? 0); ?>">

                <div class="admin-field">
                    <label for="ten_menu" class="admin-label">Tên danh mục <span class="required-mark">*</span></label>
                    <input id="ten_menu" name="ten_menu" type="text" class="admin-input" maxlength="150" value="<?php echo h($editMenu['TenMenu'] ?? ''); ?>" required>
                </div>

                <div class="admin-form-row">
                    <div class="admin-field">
                        <label for="vi_tri" class="admin-label">Khu vực hiển thị <span class="required-mark">*</span></label>
                        <?php $selPos = (string)($editMenu['ViTri'] ?? ($filterPos !== 'all' ? $filterPos : 'storefront')); ?>
                        <select id="vi_tri" name="vi_tri" class="admin-input" required>
                            <option value="storefront"<?php echo $selPos === 'storefront' ? ' selected' : ''; ?>>Storefront (Khách hàng)</option>
                            <option value="admin"<?php echo $selPos === 'admin' ? ' selected' : ''; ?>>Admin (Quản trị)</option>
                        </select>
                    </div>

                    <div class="admin-field">
                        <label for="id_cha" class="admin-label">Danh mục cha <span class="required-mark">*</span></label>
                        <select id="id_cha" name="id_cha" class="admin-input" required>
                            <option value="0">-- Menu gốc --</option>
                            <?php inTuyChonCha($allMenusForParent, 0, 0, (int)($editMenu['ID_Cha'] ?? 0), (int)($editMenu['ID'] ?? 0)); ?>
                        </select>
                    </div>
                </div>

                <div class="admin-field">
                    <label for="ma_quyen" class="admin-label">Quyền truy cập (từ bảng Quyen)</label>
                    <?php $selPerm = (string)($editMenu['MaQuyen'] ?? ''); ?>
                    <select id="ma_quyen" name="ma_quyen" class="admin-input">
                        <option value="">-- Không gán (Menu nhóm không có URL) --</option>
                        <?php foreach ($permissionsList as $p): ?>
                            <option value="<?php echo h($p['MaQuyen']); ?>"<?php echo $selPerm === $p['MaQuyen'] ? ' selected' : ''; ?>>
                                <?php echo h($p['TenQuyen'] . ' (' . $p['MaQuyen'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-field">
                    <label for="mo_ta" class="admin-label">Mô tả</label>
                    <input id="mo_ta" name="mo_ta" type="text" class="admin-input" maxlength="255" value="<?php echo h($editMenu['MoTa'] ?? ''); ?>">
                </div>

                <div class="admin-field">
                    <label for="url" class="admin-label">Đường dẫn nội bộ (tùy chọn)</label>
                    <input
                        id="url"
                        name="url"
                        type="text"
                        class="admin-input"
                        maxlength="255"
                        placeholder="index.php?page=products&lsp=1"
                        value="<?php echo h($editMenu['url'] ?? ''); ?>"
                    >
                    <span class="cell-sub">Chỉ chấp nhận đường dẫn nội bộ dạng <code>index.php?page=...</code> hoặc để trống.</span>
                </div>

                <div class="admin-form-row">
                    <div class="admin-field">
                        <label for="thu_tu" class="admin-label">Thứ tự hiển thị</label>
                        <input id="thu_tu" name="thu_tu" type="number" min="0" max="999" class="admin-input tabular-nums" value="<?php echo (int)($editMenu['ThuTu'] ?? 0); ?>">
                    </div>

                    <div class="admin-field">
                        <label for="trang_thai" class="admin-label">Trạng thái</label>
                        <?php $selSt = (int)($editMenu['TrangThai'] ?? 1); ?>
                        <select id="trang_thai" name="trang_thai" class="admin-input">
                            <option value="1"<?php echo $selSt === 1 ? ' selected' : ''; ?>>Hiển thị</option>
                            <option value="0"<?php echo $selSt === 0 ? ' selected' : ''; ?>>Đang ẩn</option>
                        </select>
                    </div>
                </div>

                <div class="admin-form-actions">
                    <?php if ($editMenu): ?>
                        <a class="admin-btn admin-btn-outline" href="index.php?page=menus">Hủy</a>
                    <?php endif; ?>
                    <button type="submit" class="admin-btn admin-btn-primary">
                        <?php echo $editMenu ? 'Lưu thay đổi' : 'Thêm danh mục'; ?>
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card-head">
                <h2 class="admin-card-title">Xem trước cây menu (<?php echo $filterPos === 'all' ? 'Storefront + Admin' : strtoupper($filterPos); ?>)</h2>
            </div>
            <?php if (count($menus) === 0): ?>
                <p class="admin-muted">Chưa có mục menu nào.</p>
            <?php else: ?>
                <div class="admin-menu-preview">
                    <?php inMenu($menus, 0, ''); ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <section class="admin-card">
        <div class="admin-card-head" style="flex-wrap:wrap;gap:10px;">
            <h2 class="admin-card-title">Danh sách menu (<?php echo count($menus); ?>)</h2>
            <div class="admin-row-actions">
                <a class="admin-btn admin-btn-sm <?php echo $filterPos === 'all' ? 'admin-btn-primary' : 'admin-btn-outline'; ?>" href="index.php?page=menus">Tất cả</a>
                <a class="admin-btn admin-btn-sm <?php echo $filterPos === 'storefront' ? 'admin-btn-primary' : 'admin-btn-outline'; ?>" href="index.php?page=menus&amp;vitri=storefront">Storefront</a>
                <a class="admin-btn admin-btn-sm <?php echo $filterPos === 'admin' ? 'admin-btn-primary' : 'admin-btn-outline'; ?>" href="index.php?page=menus&amp;vitri=admin">Admin</a>
            </div>
        </div>

        <?php if (count($menus) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có dữ liệu menu.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tên menu</th>
                            <th>Khu vực / Cha</th>
                            <th>Quyền truy cập</th>
                            <th class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menus as $m): ?>
                            <?php
                            $mid = (int)$m['ID'];
                            $pid = (int)$m['ID_Cha'];
                            $mq = (string)($m['MaQuyen'] ?? '');
                            $active = (int)$m['TrangThai'] === 1;
                            ?>
                            <tr>
                                <td class="tabular-nums">#<?php echo $mid; ?></td>
                                <td>
                                    <div class="cell-primary">
                                        <?php echo h($m['TenMenu']); ?>
                                        <?php if (!$active): ?>
                                            <span class="admin-badge badge-error" style="margin-left:4px;">Ẩn</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cell-sub"><?php echo !empty($m['url']) ? h($m['url']) : 'Nhóm menu (không URL)'; ?></div>
                                </td>
                                <td>
                                    <span class="admin-badge <?php echo $m['ViTri'] === 'admin' ? 'badge-primary' : 'badge-neutral'; ?>">
                                        <?php echo $m['ViTri'] === 'admin' ? 'Admin' : 'Storefront'; ?>
                                    </span>
                                    <div class="cell-sub" style="margin-top:4px;">Cha: <?php echo h($menuNamesById[$pid] ?? ('#' . $pid)); ?></div>
                                </td>
                                <td>
                                    <?php if ($mq !== ''): ?>
                                        <span class="admin-badge badge-success"><?php echo h($mq); ?></span>
                                        <div class="cell-sub" style="margin-top:4px;"><?php echo h($permNamesByCode[$mq] ?? ''); ?></div>
                                    <?php else: ?>
                                        <span class="admin-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right">
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=menus&amp;edit=<?php echo $mid; ?>">Sửa</a>
                                        <form action="actions/menu_save.php" method="post" data-confirm="Xóa danh mục menu này?">
                                            <?php echo csrfInput(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $mid; ?>">
                                            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
