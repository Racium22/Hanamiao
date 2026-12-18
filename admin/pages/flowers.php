<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/flowers.php
 * Quản lý Kho hoa tươi nguyên liệu (Hoa) kèm tải ảnh thật vào images/hoa/.
 */

$flowers = [];
$flowerTypes = [];
$editFlower = null;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$detailId = isset($_GET['detail']) ? (int)$_GET['detail'] : 0;
$detailFlower = null;
$detailBatches = [];

// Kiểm tra quyền RBAC cho các thao tác quản lý kho hoa và chặn truy cập ?edit trái phép
$canFlowerCreate = hasPermission('flower.create', $pdo);
$canFlowerUpdate = hasPermission('flower.update', $pdo);
$canFlowerDelete = hasPermission('flower.delete', $pdo);
$canImportManage = hasPermission('import.manage', $pdo);
$canWastageManage = hasPermission('wastage.manage', $pdo);

if ($editId > 0 && !$canFlowerUpdate) {
    renderForbiddenAndExit('Tài khoản của bạn không có quyền "flower.update" để chỉnh sửa hoa nguyên liệu.', 'index.php?page=flowers');
}

if ($pdo instanceof PDO) {
    try {
        $flowerTypes = $pdo->query('SELECT ID_LH, TenLH FROM LoaiHoa WHERE TrangThai = 1 ORDER BY TenLH ASC')->fetchAll();
        $flowers = $pdo->query(
            'SELECT h.ID_H, h.TenHoa, h.ID_LH, h.SoLuongTon, h.HinhAnh, h.TrangThai, lh.TenLH
             FROM Hoa h
             INNER JOIN LoaiHoa lh ON lh.ID_LH = h.ID_LH
             ORDER BY h.SoLuongTon ASC, h.ID_H DESC'
        )->fetchAll();

        if ($editId > 0) {
            $stmt = $pdo->prepare('SELECT ID_H, TenHoa, ID_LH, SoLuongTon, HinhAnh, TrangThai FROM Hoa WHERE ID_H = ?');
            $stmt->execute([$editId]);
            $editFlower = $stmt->fetch() ?: null;
        }

        // Tải chi tiết các lô nhập còn/đã dùng theo thứ tự FIFO
        if ($detailId > 0) {
            $dStmt = $pdo->prepare(
                'SELECT h.ID_H, h.TenHoa, h.SoLuongTon, h.HinhAnh, lh.TenLH
                 FROM Hoa h
                 INNER JOIN LoaiHoa lh ON lh.ID_LH = h.ID_LH
                 WHERE h.ID_H = ?
                 LIMIT 1'
            );
            $dStmt->execute([$detailId]);
            $detailFlower = $dStmt->fetch() ?: null;
            if ($detailFlower !== null) {
                $detailBatches = getFlowerImportBatches($pdo, $detailId);
            }
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Flowers] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách kho hoa tươi.';
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Kho hoa tươi nguyên liệu</h1>
        <p class="admin-page-subtitle">Theo dõi số lượng bông tồn kho; nhập thêm hoặc ghi hao hụt ở phân hệ tương ứng để đồng bộ tồn.</p>
    </div>
    <div class="admin-page-actions">
        <?php if ($detailFlower !== null): ?>
            <a class="admin-btn admin-btn-outline" href="index.php?page=flowers">Đóng chi tiết</a>
        <?php endif; ?>
        <?php if ($canImportManage): ?>
            <a class="admin-btn admin-btn-outline" href="index.php?page=imports">Nhập thêm hoa</a>
        <?php else: ?>
            <button type="button" class="admin-btn admin-btn-outline" disabled title="Chưa có quyền import.manage">Nhập thêm hoa</button>
        <?php endif; ?>
        <?php if ($canWastageManage): ?>
            <a class="admin-btn admin-btn-outline" href="index.php?page=wastage">Ghi hao hụt</a>
        <?php else: ?>
            <button type="button" class="admin-btn admin-btn-outline" disabled title="Chưa có quyền wastage.manage">Ghi hao hụt</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($detailFlower !== null): ?>
    <?php
    $sumBatchRemain = 0;
    $sumBatchValue = 0.0;
    $firstActiveBatchId = 0;
    foreach ($detailBatches as $bRow) {
        $rem = (int)$bRow['SoLuongCon'];
        $sumBatchRemain += $rem;
        $sumBatchValue += $rem * (float)$bRow['GiaNhap'];
        if ($firstActiveBatchId === 0 && $rem > 0) {
            $firstActiveBatchId = (int)$bRow['ID_CTPN'];
        }
    }
    ?>
    <section class="admin-card admin-section-gap">
        <div class="admin-card-head">
            <div class="admin-item-cell">
                <img class="admin-thumb-sm" src="<?php echo h(getImageUrl($detailFlower['HinhAnh'], '../')); ?>" alt="<?php echo h($detailFlower['TenHoa']); ?>">
                <div>
                    <h2 class="admin-card-title">Chi tiết lô nhập — <?php echo h($detailFlower['TenHoa']); ?></h2>
                    <p class="cell-sub">
                        Loại hoa: <strong><?php echo h($detailFlower['TenLH']); ?></strong>
                        &middot; Tổng tồn hiện tại: <strong class="tabular-nums"><?php echo (int)$detailFlower['SoLuongTon']; ?> bông</strong>
                    </p>
                </div>
            </div>
            <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=flowers">Đóng</a>
        </div>

        <?php if (count($detailBatches) === 0): ?>
            <div class="admin-empty-inline">
                <p class="admin-muted">Loại hoa này chưa có lịch sử phiếu nhập kho nào.</p>
            </div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Phiếu nhập</th>
                            <th>Ngày nhập</th>
                            <th>Nhà cung cấp</th>
                            <th class="text-right">SL nhập</th>
                            <th class="text-right">Còn trong lô</th>
                            <th class="text-right">Giá nhập / bông</th>
                            <th class="text-right">Giá trị tồn lô</th>
                            <th class="text-center">Trạng thái lô</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detailBatches as $b): ?>
                            <?php
                            $bId = (int)$b['ID_CTPN'];
                            $pnId = (int)$b['ID_PN'];
                            $pnCode = '#PN' . str_pad((string)$pnId, 4, '0', STR_PAD_LEFT);
                            $slNhap = (int)$b['SoLuong'];
                            $slCon = (int)$b['SoLuongCon'];
                            $giaNhap = (float)$b['GiaNhap'];
                            $giaTriTon = $slCon * $giaNhap;
                            $isPriority = ($bId === $firstActiveBatchId && $slCon > 0);
                            ?>
                            <tr>
                                <td class="tabular-nums font-medium">
                                    <?php if ($canImportManage): ?>
                                        <a class="admin-link" href="index.php?page=imports&amp;view=<?php echo $pnId; ?>"><?php echo h($pnCode); ?></a>
                                    <?php else: ?>
                                        <?php echo h($pnCode); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="tabular-nums"><?php echo h(formatDate((string)$b['NgayLapPhieu'])); ?></td>
                                <td><?php echo h($b['TenNCC']); ?></td>
                                <td class="text-right tabular-nums"><?php echo $slNhap; ?> bông</td>
                                <td class="text-right tabular-nums font-medium"><?php echo $slCon; ?> bông</td>
                                <td class="text-right tabular-nums"><?php echo h(formatMoney($giaNhap)); ?></td>
                                <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($giaTriTon)); ?></td>
                                <td class="text-center">
                                    <?php if ($isPriority): ?>
                                        <span class="admin-badge badge-primary">Đang sử dụng</span>
                                    <?php elseif ($slCon > 0): ?>
                                        <span class="admin-badge badge-success">Còn tồn</span>
                                    <?php else: ?>
                                        <span class="admin-badge badge-neutral">Đã dùng hết</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-right">Tổng còn theo các lô nhập</th>
                            <th class="text-right tabular-nums"><?php echo $sumBatchRemain; ?> bông</th>
                            <th></th>
                            <th class="text-right tabular-nums"><?php echo h(formatMoney($sumBatchValue)); ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<div class="admin-split-grid">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title"><?php echo $editFlower ? 'Cập nhật hoa #' . (int)$editFlower['ID_H'] : 'Thêm loại hoa vào kho'; ?></h2>
        </div>

        <form action="actions/flower_save.php" method="post" enctype="multipart/form-data" class="admin-form">
            <?php echo csrfInput(); ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id_h" value="<?php echo (int)($editFlower['ID_H'] ?? 0); ?>">

            <div class="admin-field">
                <label for="ten_hoa" class="admin-label">Tên hoa nguyên liệu <span class="required-mark">*</span></label>
                <input id="ten_hoa" name="ten_hoa" type="text" class="admin-input" maxlength="150" value="<?php echo h($editFlower['TenHoa'] ?? ''); ?>" required>
            </div>

            <div class="admin-field">
                <label for="id_lh" class="admin-label">Nhóm loại hoa <span class="required-mark">*</span></label>
                <?php $selLh = (int)($editFlower['ID_LH'] ?? 0); ?>
                <select id="id_lh" name="id_lh" class="admin-input" required>
                    <option value="">-- Chọn loại hoa --</option>
                    <?php foreach ($flowerTypes as $lh): ?>
                        <?php $lhid = (int)$lh['ID_LH']; ?>
                        <option value="<?php echo $lhid; ?>"<?php echo $selLh === $lhid ? ' selected' : ''; ?>>
                            <?php echo h($lh['TenLH']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="admin-form-row">
                <div class="admin-field">
                    <label for="so_luong_ton" class="admin-label">
                        <?php echo $editFlower ? 'Tồn kho hiện tại (bông)' : 'Tồn kho ban đầu (bông)'; ?>
                    </label>
                    <input
                        id="so_luong_ton"
                        name="so_luong_ton"
                        type="number"
                        min="0"
                        class="admin-input tabular-nums"
                        value="<?php echo (int)($editFlower['SoLuongTon'] ?? 0); ?>"
                        <?php echo $editFlower ? 'readonly' : ''; ?>
                    >
                    <?php if ($editFlower): ?>
                        <span class="cell-sub">Tồn kho thay đổi tự động qua Phiếu nhập, Hao hụt &amp; Đơn hàng.</span>
                    <?php endif; ?>
                </div>

                <div class="admin-field">
                    <label for="trang_thai" class="admin-label">Trạng thái</label>
                    <?php $st = (int)($editFlower['TrangThai'] ?? 1); ?>
                    <select id="trang_thai" name="trang_thai" class="admin-input">
                        <option value="1"<?php echo $st === 1 ? ' selected' : ''; ?>>Đang dùng</option>
                        <option value="0"<?php echo $st === 0 ? ' selected' : ''; ?>>Ngừng dùng</option>
                    </select>
                </div>
            </div>

            <div class="admin-field">
                <label for="hinh_anh" class="admin-label">Ảnh hoa thật (JPG, PNG, WebP &le; 3MB)</label>
                <?php if ($editFlower && !empty($editFlower['HinhAnh'])): ?>
                    <div class="admin-thumb-preview">
                        <img src="<?php echo h(getImageUrl($editFlower['HinhAnh'], '../')); ?>" alt="<?php echo h($editFlower['TenHoa']); ?>">
                        <span class="cell-sub"><?php echo h($editFlower['HinhAnh']); ?></span>
                    </div>
                <?php endif; ?>
                <input id="hinh_anh" name="hinh_anh" type="file" accept="image/jpeg,image/png,image/webp" class="admin-input admin-file-input">
            </div>

            <div class="admin-form-actions">
                <?php if ($editFlower): ?>
                    <a class="admin-btn admin-btn-outline" href="index.php?page=flowers">Hủy</a>
                <?php endif; ?>
                <?php $canSubmitFlower = $editFlower ? $canFlowerUpdate : $canFlowerCreate; ?>
                <button type="submit" class="admin-btn admin-btn-primary"<?php echo $canSubmitFlower ? '' : ' disabled title="Chưa được cấp quyền ' . ($editFlower ? 'flower.update' : 'flower.create') . '"'; ?>>
                    <?php echo $editFlower ? 'Lưu thay đổi' : 'Thêm vào kho'; ?>
                </button>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Danh mục hoa trong kho (<?php echo count($flowers); ?>)</h2>
        </div>

        <?php if (count($flowers) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có hoa nguyên liệu nào trong kho.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table admin-table-single-line">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:48px;">STT</th>
                            <th>Hoa nguyên liệu</th>
                            <th>Loại hoa</th>
                            <th class="text-center">Số lượng hiện tại</th>
                            <th class="text-center" style="width:1%;">Trạng thái</th>
                            <th class="text-right" style="width:1%;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flowers as $idx => $hoa): ?>
                            <?php
                            $id = (int)$hoa['ID_H'];
                            $ton = (int)$hoa['SoLuongTon'];
                            $active = (int)$hoa['TrangThai'] === 1;
                            $tonClass = $ton === 0 ? 'badge-error' : ($ton <= 20 ? 'badge-warning' : 'badge-success');
                            ?>
                            <tr>
                                <td class="text-center tabular-nums"><?php echo $idx + 1; ?></td>
                                <td>
                                    <div class="admin-item-cell">
                                        <img class="admin-thumb-xs" src="<?php echo h(getImageUrl($hoa['HinhAnh'], '../')); ?>" alt="<?php echo h($hoa['TenHoa']); ?>">
                                        <span class="cell-primary"><?php echo h($hoa['TenHoa']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo h($hoa['TenLH']); ?></td>
                                <td class="text-center">
                                    <span class="admin-badge <?php echo $tonClass; ?> tabular-nums">
                                        <?php echo $ton; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="admin-badge admin-badge-compact <?php echo $active ? 'badge-success' : 'badge-neutral'; ?>">
                                        <?php echo $active ? 'Đang dùng' : 'Ngừng'; ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=flowers&amp;detail=<?php echo $id; ?>">Chi tiết</a>
                                        <?php if ($canFlowerUpdate): ?>
                                            <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=flowers&amp;edit=<?php echo $id; ?>">Sửa</a>
                                        <?php else: ?>
                                            <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" disabled title="Chưa có quyền flower.update">Sửa</button>
                                        <?php endif; ?>
                                        <?php if ($canFlowerDelete): ?>
                                            <form action="actions/flower_save.php" method="post">
                                                <?php echo csrfInput(); ?>
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="id_h" value="<?php echo $id; ?>">
                                                <button type="submit" class="admin-btn <?php echo $active ? 'admin-btn-danger' : 'admin-btn-outline'; ?> admin-btn-sm">
                                                    <?php echo $active ? 'Ngừng' : 'Mở lại'; ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" disabled title="Chưa có quyền flower.delete">
                                                <?php echo $active ? 'Ngừng' : 'Mở lại'; ?>
                                            </button>
                                        <?php endif; ?>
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

