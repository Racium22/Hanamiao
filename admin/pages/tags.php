<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/tags.php
 * Quản lý thẻ dịp lễ (Thẻ tên). Việc gắn thẻ cho sản phẩm thực hiện ở trang Chi tiết sản phẩm.
 */

$tags = [];
$editTag = null;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$viewTagId = isset($_GET['tag']) ? (int)$_GET['tag'] : 0;
$selectedTag = null;
$taggedProducts = [];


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

        // Tải danh sách sản phẩm thuộc thẻ đang chọn kèm giá hiện hành và số thành phần bó
        if ($viewTagId > 0) {
            $tagInfoStmt = $pdo->prepare('SELECT ID_Tag, TenTag, Slug, MauSac, MoTa, TrangThai FROM TagName WHERE ID_Tag = ? LIMIT 1');
            $tagInfoStmt->execute([$viewTagId]);
            $selectedTag = $tagInfoStmt->fetch() ?: null;

            if ($selectedTag !== null) {
                $prodStmt = $pdo->prepare(
                    'SELECT sp.ID_SP, sp.TenSanPham, sp.HinhAnh, sp.TrangThai,
                            lsp.TenLoaiSanPham,
                            (
                                SELECT g.GiaBan
                                FROM LichSuGia g
                                WHERE g.ID_SP = sp.ID_SP
                                  AND g.NgayBatDau <= NOW()
                                  AND (g.NgayKetThuc IS NULL OR g.NgayKetThuc > NOW())
                                ORDER BY (g.NgayKetThuc IS NULL) DESC, g.NgayBatDau DESC, g.ID_GB DESC
                                LIMIT 1
                            ) AS GiaBanHienTai,
                            (SELECT COUNT(*) FROM ThanhPhanBo t WHERE t.ID_SP = sp.ID_SP AND t.TrangThai = 1) AS SoThanhPhan
                     FROM SanPham_TagName spt
                     INNER JOIN SanPham sp ON sp.ID_SP = spt.ID_SP
                     INNER JOIN LoaiSanPham lsp ON lsp.ID_LSP = sp.ID_LSP
                     WHERE spt.ID_Tag = ?
                     ORDER BY sp.ID_SP DESC'
                );
                $prodStmt->execute([$viewTagId]);
                $taggedProducts = $prodStmt->fetchAll();
            }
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
                            $isViewing = ($viewTagId === $id);
                            ?>
                            <tr<?php echo $isViewing ? ' style="background:rgba(122,46,77,0.06);"' : ''; ?>>
                                <td class="text-center tabular-nums"><?php echo $idx + 1; ?></td>
                                <td>
                                    <a
                                        href="index.php?page=tags&amp;tag=<?php echo $id; ?>#tag-products"
                                        title="Xem tất cả hoa có thẻ <?php echo h($t['TenTag']); ?>"
                                        style="display:inline-flex;align-items:center;padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;color:#fff;text-decoration:none;background-color:<?php echo h($bg); ?>;<?php echo $isViewing ? 'box-shadow:0 0 0 2px #fff, 0 0 0 4px ' . h($bg) . ';' : ''; ?>"
                                    >
                                        <?php echo h($t['TenTag']); ?>
                                    </a>
                                </td>
                                <td class="text-center tabular-nums">
                                    <a href="index.php?page=tags&amp;tag=<?php echo $id; ?>#tag-products" style="color:inherit;text-decoration:underline;font-weight:600;" title="Xem danh sách sản phẩm">
                                        <?php echo (int)$t['SoSanPham']; ?>
                                    </a>
                                </td>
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
                                        <form action="actions/tag_save.php" method="post" data-confirm="Xóa thẻ tên &quot;<?php echo h($t['TenTag']); ?>&quot; khỏi hệ thống?">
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

<?php if ($selectedTag !== null): ?>
    <?php
    $selBg = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$selectedTag['MauSac']) ? (string)$selectedTag['MauSac'] : '#7a2e4d';
    ?>
    <section class="admin-card" id="tag-products" style="margin-top:20px;">
        <div class="admin-card-head">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h2 class="admin-card-title" style="margin:0;">Danh sách hoa thuộc thẻ:</h2>
                <span style="display:inline-flex;align-items:center;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:600;color:#fff;background-color:<?php echo h($selBg); ?>;">
                    <?php echo h($selectedTag['TenTag']); ?>
                </span>
                <span class="admin-muted">(<?php echo count($taggedProducts); ?> sản phẩm)</span>
            </div>
            <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=tags">Đóng danh sách</a>
        </div>

        <?php if (count($taggedProducts) === 0): ?>
            <div class="admin-empty-inline">
                <p class="admin-muted">Chưa có sản phẩm hoa nào được gắn thẻ "<?php echo h($selectedTag['TenTag']); ?>".</p>
            </div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:64px;">STT</th>
                            <th>Sản phẩm hoa</th>
                            <th class="text-right">Giá hiện hành</th>
                            <th class="text-right">Thành phần</th>
                            <th>Trạng thái</th>
                            <th class="text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($taggedProducts as $pIdx => $sp): ?>
                            <?php
                            $spId = (int)$sp['ID_SP'];
                            $spActive = (int)$sp['TrangThai'] === 1;
                            ?>
                            <tr>
                                <td class="text-center tabular-nums"><?php echo $pIdx + 1; ?></td>
                                <td>
                                    <div class="admin-item-cell">
                                        <img class="admin-thumb-sm" src="<?php echo h(getImageUrl($sp['HinhAnh'], '../')); ?>" alt="<?php echo h($sp['TenSanPham']); ?>">
                                        <div>
                                            <div class="cell-primary"><?php echo h($sp['TenSanPham']); ?></div>
                                            <div class="cell-sub"><?php echo h($sp['TenLoaiSanPham']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right tabular-nums font-medium">
                                    <?php echo h(formatMoney($sp['GiaBanHienTai'])); ?>
                                </td>
                                <td class="text-right tabular-nums">
                                    <?php echo (int)$sp['SoThanhPhan']; ?> loại hoa
                                </td>
                                <td>
                                    <span class="admin-badge <?php echo $spActive ? 'badge-success' : 'badge-neutral'; ?>">
                                        <?php echo $spActive ? 'Đang bán' : 'Ngừng'; ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <?php
                                    $tagBackParam = urlencode('index.php?page=tags&tag=' . (int)$selectedTag['ID_Tag'] . '#tag-products');
                                    ?>
                                    <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=product_detail&amp;sp=<?php echo $spId; ?>&amp;tab=tags&amp;back=<?php echo h($tagBackParam); ?>">
                                        Chi tiết
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
