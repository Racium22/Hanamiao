<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/tags.php
 * Quản lý thẻ dịp lễ (TagName). Việc gắn thẻ cho sản phẩm thực hiện ở trang Chi tiết sản phẩm.
 */

$tags = [];
$editTag = null;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;


if ($pdo instanceof PDO) {
    try {
        $tags = $pdo->query(
            'SELECT tn.ID_Tag, tn.TenTag, tn.Slug, tn.MauSac, tn.MoTa, tn.TrangThai, COUNT(spt.ID_SP) AS SoSanPham
             FROM TagName tn
             LEFT JOIN SanPham_TagName spt ON spt.ID_Tag = tn.ID_Tag
             GROUP BY tn.ID_Tag
             ORDER BY tn.ID_Tag ASC'
        )->fetchAll();

        if ($editId > 0) {
            $stmt = $pdo->prepare('SELECT ID_Tag, TenTag, Slug, MauSac, MoTa, TrangThai FROM TagName WHERE ID_Tag = ?');
            $stmt->execute([$editId]);
            $editTag = $stmt->fetch() ?: null;
        }

    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Tags] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách thẻ dịp lễ.';
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Thẻ dịp lễ</h1>
        <p class="admin-page-subtitle">Quản lý tên thẻ và màu sắc hiển thị. Gắn thẻ cho sản phẩm tại trang Chi tiết sản phẩm.</p>
    </div>
    <?php if ($editTag): ?>
        <a class="admin-btn admin-btn-outline" href="index.php?page=tags">Thêm thẻ mới</a>
    <?php endif; ?>
</div>

<div class="admin-split-grid">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title"><?php echo $editTag ? 'Cập nhật thẻ #' . (int)$editTag['ID_Tag'] : 'Thêm thẻ mới'; ?></h2>
        </div>

        <form action="actions/tag_save.php" method="post" class="admin-form">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id_tag" value="<?php echo (int)($editTag['ID_Tag'] ?? 0); ?>">

            <div class="admin-field">
                <label for="ten_tag" class="admin-label">Tên thẻ <span class="required-mark">*</span></label>
                <input id="ten_tag" name="ten_tag" type="text" class="admin-input" maxlength="100" placeholder="Ví dụ: Lễ tình nhân 14/2" value="<?php echo h($editTag['TenTag'] ?? ''); ?>" required>
            </div>

            <div class="admin-field">
                <label for="mau_sac" class="admin-label">Màu nền thẻ <span class="required-mark">*</span></label>
                <?php $colorVal = (string)($editTag['MauSac'] ?? '#e11d48'); ?>
                <div style="display:flex;align-items:center;gap:10px;">
                    <input id="mau_sac" name="mau_sac" type="color" value="<?php echo h($colorVal); ?>" style="width:46px;height:36px;padding:2px;border:1px solid var(--border-strong);border-radius:6px;background:#fff;cursor:pointer;">
                    <span style="display:inline-flex;align-items:center;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:600;color:#fff;background-color:<?php echo h($colorVal); ?>;">
                        Chữ trắng trên nền màu
                    </span>
                </div>
            </div>

            <div class="admin-field">
                <label for="mo_ta" class="admin-label">Mô tả</label>
                <input id="mo_ta" name="mo_ta" type="text" class="admin-input" maxlength="255" value="<?php echo h($editTag['MoTa'] ?? ''); ?>">
            </div>

            <div class="admin-field">
                <label for="trang_thai" class="admin-label">Trạng thái</label>
                <?php $st = (int)($editTag['TrangThai'] ?? 1); ?>
                <select id="trang_thai" name="trang_thai" class="admin-input">
                    <option value="1"<?php echo $st === 1 ? ' selected' : ''; ?>>Đang hiển thị</option>
                    <option value="0"<?php echo $st === 0 ? ' selected' : ''; ?>>Tạm ẩn</option>
                </select>
            </div>

            <div class="admin-form-actions">
                <?php if ($editTag): ?>
                    <a class="admin-btn admin-btn-outline" href="index.php?page=tags">Hủy</a>
                <?php endif; ?>
                <button type="submit" class="admin-btn admin-btn-primary">
                    <?php echo $editTag ? 'Lưu thay đổi' : 'Thêm thẻ mới'; ?>
                </button>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Danh sách thẻ (<?php echo count($tags); ?>)</h2>
        </div>

        <?php if (count($tags) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có thẻ nào.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:64px;">STT</th>
                            <th>Thẻ hiển thị</th>
                            <th class="text-center">Số sản phẩm</th>
                            <th>Trạng thái</th>
                            <th class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tags as $idx => $t): ?>
                            <?php
                            $id = (int)$t['ID_Tag'];
                            $active = (int)$t['TrangThai'] === 1;
                            $bg = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$t['MauSac']) ? (string)$t['MauSac'] : '#7a2e4d';
                            ?>
                            <tr>
                                <td class="text-center tabular-nums"><?php echo $idx + 1; ?></td>
                                <td>
                                    <span style="display:inline-flex;align-items:center;padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;color:#fff;background-color:<?php echo h($bg); ?>;">
                                        <?php echo h($t['TenTag']); ?>
                                    </span>
                                </td>
                                <td class="text-center tabular-nums"><?php echo (int)$t['SoSanPham']; ?></td>
                                <td>
                                    <span class="admin-badge <?php echo $active ? 'badge-success' : 'badge-neutral'; ?>">
                                        <?php echo $active ? 'Hiển thị' : 'Tạm ẩn'; ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=tags&amp;edit=<?php echo $id; ?>">Sửa</a>
                                        <form action="actions/tag_save.php" method="post">
                                            <?php echo csrfInput(); ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id_tag" value="<?php echo $id; ?>">
                                            <button type="submit" class="admin-btn admin-btn-outline admin-btn-sm">
                                                <?php echo $active ? 'Ẩn' : 'Hiện'; ?>
                                            </button>
                                        </form>
                                        <form action="actions/tag_save.php" method="post" onsubmit="return confirm('Xóa thẻ này khỏi hệ thống?');">
                                            <?php echo csrfInput(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_tag" value="<?php echo $id; ?>">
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
