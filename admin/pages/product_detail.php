<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/product_detail.php
 * Chi tiết sản phẩm: cấu hình tập trung Thành phần bó (BOM), Giá bán (LichSuGia) và Thẻ dịp lễ (SanPham_TagName).
 */

$products = [];
$flowers = [];
$bomItems = [];
$priceHistory = [];
$hasOpenPrice = false;
$tags = [];
$assignedTagIds = [];

$selectedSp = isset($_GET['sp']) ? (int)$_GET['sp'] : 0;
$selectedProduct = null;

$allowedTabs = ['bom', 'price', 'tags'];
$activeTab = isset($_GET['tab']) && in_array($_GET['tab'], $allowedTabs, true) ? $_GET['tab'] : 'bom';
$backPageUrl = sanitizeAdminBackUrl((string)($_GET['back'] ?? ''));
$backQuerySuffix = $backPageUrl !== '' ? '&back=' . urlencode($backPageUrl) : '';

$canBomManage = hasPermission('bom.manage', $pdo);
$canPriceManage = hasPermission('price.manage', $pdo);
$canProductUpdate = hasPermission('product.update', $pdo);

if ($pdo instanceof PDO) {
    try {
        $products = $pdo->query(
            'SELECT sp.ID_SP, sp.TenSanPham, sp.HinhAnh, sp.TrangThai, lsp.TenLoaiSanPham
             FROM SanPham sp
             INNER JOIN LoaiSanPham lsp ON lsp.ID_LSP = sp.ID_LSP
             ORDER BY sp.ID_SP ASC'
        )->fetchAll();

        foreach ($products as $p) {
            if ((int)$p['ID_SP'] === $selectedSp) {
                $selectedProduct = $p;
                break;
            }
        }

        if ($selectedProduct !== null) {
            $flowers = $pdo->query('SELECT ID_H, TenHoa, SoLuongTon FROM Hoa WHERE TrangThai = 1 ORDER BY TenHoa ASC')->fetchAll();
            $bomItems = getProductBom($pdo, $selectedSp);

            $stmt = $pdo->prepare(
                'SELECT ID_GB, ID_SP, GiaBan, NgayBatDau, NgayKetThuc
                 FROM LichSuGia
                 WHERE ID_SP = ?
                 ORDER BY (NgayKetThuc IS NULL) DESC, NgayBatDau DESC, ID_GB DESC'
            );
            $stmt->execute([$selectedSp]);
            $priceHistory = $stmt->fetchAll();

            foreach ($priceHistory as $row) {
                if ($row['NgayKetThuc'] === null) {
                    $hasOpenPrice = true;
                    break;
                }
            }

            $tags = $pdo->query(
                'SELECT ID_Tag, TenTag, MauSac, TrangThai
                 FROM TagName
                 ORDER BY ID_Tag ASC'
            )->fetchAll();

            $aStmt = $pdo->prepare('SELECT ID_Tag FROM SanPham_TagName WHERE ID_SP = ?');
            $aStmt->execute([$selectedSp]);
            $assignedTagIds = array_map('intval', $aStmt->fetchAll(PDO::FETCH_COLUMN));
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Product Detail] ' . $exception->getMessage());
        $dbError = 'Không thể tải dữ liệu chi tiết sản phẩm.';
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Chi tiết sản phẩm</h1>
        <p class="admin-page-subtitle">Cấu hình thành phần bó hoa, lịch sử giá bán và thẻ dịp lễ cho từng sản phẩm.</p>
    </div>
    <?php if ($backPageUrl !== ''): ?>
        <a class="admin-btn admin-btn-outline" href="<?php echo h($backPageUrl); ?>">&larr; Quay lại</a>
    <?php endif; ?>
</div>

<?php if (count($products) === 0): ?>
    <section class="admin-card admin-empty">
        <p class="admin-muted">Chưa có sản phẩm nào để cấu hình chi tiết.</p>
        <a class="admin-btn admin-btn-primary" href="index.php?page=products">Tạo sản phẩm đầu tiên</a>
    </section>
<?php else: ?>
    <section class="admin-card admin-product-picker-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Lựa chọn sản phẩm</h2>
        </div>

        <div class="admin-product-picker-grid">
            <div class="admin-product-search-wrap" id="productSearchBox">
                <label for="productSearchInput" class="admin-label">Tìm kiếm theo tên sản phẩm</label>
                <div class="admin-product-search-field">
                    <input
                        id="productSearchInput"
                        type="text"
                        class="admin-input"
                        placeholder="Nhập tên sản phẩm..."
                        value="<?php echo $selectedProduct ? h($selectedProduct['TenSanPham']) : ''; ?>"
                        autocomplete="off"
                    >
                    <button type="button" class="admin-product-search-clear" id="productSearchClear" title="Xóa để tìm sản phẩm khác" aria-label="Xóa để tìm sản phẩm khác">&times;</button>
                </div>
                <div class="admin-product-suggest" id="productSuggestList" role="listbox" aria-label="Đề xuất sản phẩm" hidden>
                    <?php foreach ($products as $p): ?>
                        <?php
                        $pid = (int)$p['ID_SP'];
                        $pImg = getImageUrl($p['HinhAnh'] ?? null, '../');
                        $pSearchText = $p['TenSanPham'] . ' ' . $pid;
                        ?>
                        <a
                            href="index.php?page=product_detail&amp;sp=<?php echo $pid; ?>&amp;tab=<?php echo h($activeTab . $backQuerySuffix); ?>"
                            class="admin-product-suggest-item<?php echo $pid === $selectedSp ? ' is-selected' : ''; ?>"
                            data-search="<?php echo h($pSearchText); ?>"
                            role="option"
                        >
                            <img class="admin-thumb-xs" src="<?php echo h($pImg); ?>" alt="<?php echo h($p['TenSanPham']); ?>">
                            <span class="admin-product-suggest-name"><?php echo h($p['TenSanPham']); ?></span>
                        </a>
                    <?php endforeach; ?>
                    <div class="admin-product-suggest-empty" id="productSuggestEmpty" hidden>Không tìm thấy sản phẩm phù hợp.</div>
                </div>
            </div>

            <?php if ($selectedProduct !== null): ?>
                <?php
                $spImg = getImageUrl($selectedProduct['HinhAnh'] ?? null, '../');
                $spActive = (int)($selectedProduct['TrangThai'] ?? 1) === 1;
                ?>
                <div class="admin-product-preview">
                    <img class="admin-product-preview-img" src="<?php echo h($spImg); ?>" alt="<?php echo h($selectedProduct['TenSanPham']); ?>">
                    <div class="admin-product-preview-info">
                        <div class="admin-product-preview-title">
                            <span class="cell-primary"><?php echo h($selectedProduct['TenSanPham']); ?></span>
                            <span class="admin-badge <?php echo $spActive ? 'badge-success' : 'badge-neutral'; ?>">
                                <?php echo $spActive ? 'Đang bán' : 'Ngừng bán'; ?>
                            </span>
                        </div>
                        <div class="cell-sub"><?php echo h($selectedProduct['TenLoaiSanPham'] ?? ''); ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="admin-product-preview">
                    <div class="admin-product-preview-info">
                        <div class="cell-primary">Chưa chọn sản phẩm</div>
                        <div class="cell-sub">Nhập tên sản phẩm vào ô tìm kiếm để chọn và cấu hình.</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($selectedProduct !== null): ?>

    <section class="admin-card" style="margin-bottom: 16px; padding-top: 12px; padding-bottom: 12px;">
        <nav class="admin-tab-bar" id="productDetailTabs" aria-label="Mục cấu hình chi tiết sản phẩm">
            <a class="admin-tab<?php echo $activeTab === 'bom' ? ' active' : ''; ?>" data-tab-target="bom" href="index.php?page=product_detail&amp;sp=<?php echo $selectedSp; ?>&amp;tab=bom<?php echo h($backQuerySuffix); ?>">
                Thành phần bó <span class="admin-tab-count tabular-nums">(<?php echo count($bomItems); ?>)</span>
            </a>
            <a class="admin-tab<?php echo $activeTab === 'price' ? ' active' : ''; ?>" data-tab-target="price" href="index.php?page=product_detail&amp;sp=<?php echo $selectedSp; ?>&amp;tab=price<?php echo h($backQuerySuffix); ?>">
                Giá bán <span class="admin-tab-count tabular-nums">(<?php echo count($priceHistory); ?>)</span>
            </a>
            <a class="admin-tab<?php echo $activeTab === 'tags' ? ' active' : ''; ?>" data-tab-target="tags" href="index.php?page=product_detail&amp;sp=<?php echo $selectedSp; ?>&amp;tab=tags<?php echo h($backQuerySuffix); ?>">
                Thẻ dịp lễ <span class="admin-tab-count tabular-nums">(<?php echo count($assignedTagIds); ?>)</span>
            </a>
        </nav>
    </section>

    <div class="admin-tab-panel" data-tab-panel="bom"<?php echo $activeTab === 'bom' ? '' : ' hidden'; ?>>
        <div class="admin-split-grid">
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2 class="admin-card-title">Thêm / Cập nhật hoa trong bó</h2>
                </div>

                <?php if (!$canBomManage): ?>
                    <div class="admin-info-note">Tài khoản của bạn chưa được cấp quyền <code>bom.manage</code> để chỉnh sửa thành phần bó.</div>
                <?php else: ?>
                    <form action="actions/bom_save.php" method="post" class="admin-form">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id_sp" value="<?php echo $selectedSp; ?>">
                        <input type="hidden" name="return_to" value="product_detail">
                        <input type="hidden" name="back_url" value="<?php echo h($backPageUrl); ?>">

                        <div class="admin-field">
                            <label for="id_h" class="admin-label">Hoa nguyên liệu <span class="required-mark">*</span></label>
                            <select id="id_h" name="id_h" class="admin-input" required>
                                <option value="">-- Chọn loại hoa --</option>
                                <?php foreach ($flowers as $hItem): ?>
                                    <option value="<?php echo (int)$hItem['ID_H']; ?>">
                                        <?php echo h($hItem['TenHoa']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="admin-field">
                            <label for="so_bong" class="admin-label">Số bông / 1 sản phẩm <span class="required-mark">*</span></label>
                            <input id="so_bong" name="so_bong" type="number" min="1" value="5" class="admin-input tabular-nums" required>
                            <span class="cell-sub">Nếu hoa đã có trong bó, hệ thống sẽ tự cập nhật lại số bông mới.</span>
                        </div>

                        <div class="admin-form-actions">
                            <button type="submit" class="admin-btn admin-btn-primary">Lưu thành phần</button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>

            <section class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2 class="admin-card-title"><?php echo h($selectedProduct['TenSanPham']); ?></h2>
                        <p class="cell-sub">
                            Sức chứa kho hiện tại: <strong class="tabular-nums"><?php echo getMaxAvailableQty($pdo, $selectedSp); ?></strong> sản phẩm.
                        </p>
                    </div>
                </div>

                <?php if (count($bomItems) === 0): ?>
                    <div class="admin-empty-inline"><p class="admin-muted">Sản phẩm này chưa có thành phần hoa nào.</p></div>
                <?php else: ?>
                    <?php
                    // Tính giá vốn nhập nguyên liệu cho từng thành phần bó theo phương pháp FIFO
                    $bomRowsWithCost = [];
                    $totalImportCost = 0.0;
                    foreach ($bomItems as $item) {
                        $fifo = calculateFlowerFifoCost($pdo, (int)$item['ID_H'], (int)$item['SoBong']);
                        $item['_fifo'] = $fifo;
                        $totalImportCost += (float)$fifo['total_cost'];
                        $bomRowsWithCost[] = $item;
                    }
                    $currentSalePrice = getCurrentPrice($pdo, $selectedSp);
                    ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Hoa nguyên liệu</th>
                                    <th class="text-right">Số lượng</th>
                                    <th class="text-right">Giá nhập / bông</th>
                                    <th class="text-right">Thành tiền nhập</th>
                                    <th class="text-right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bomRowsWithCost as $item): ?>
                                    <?php $fifo = $item['_fifo']; ?>
                                    <tr>
                                        <td>
                                            <div class="admin-item-cell">
                                                <img class="admin-thumb-sm" src="<?php echo h(getImageUrl($item['HinhAnh'], '../')); ?>" alt="<?php echo h($item['TenHoa']); ?>">
                                                <div>
                                                    <div class="cell-primary"><?php echo h($item['TenHoa']); ?></div>
                                                    <div class="cell-sub"><?php echo h($item['TenLH']); ?> &middot; <?php echo h($fifo['source_label']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-right tabular-nums font-medium"><?php echo (int)$item['SoBong']; ?> bông</td>
                                        <td class="text-right tabular-nums"><?php echo h(formatMoney($fifo['unit_price'])); ?></td>
                                        <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($fifo['total_cost'])); ?></td>
                                        <td class="text-right">
                                            <?php if ($canBomManage): ?>
                                                <div class="admin-row-actions">
                                                    <button
                                                        type="button"
                                                        class="admin-btn admin-btn-outline admin-btn-sm js-bom-edit"
                                                        data-id-h="<?php echo (int)$item['ID_H']; ?>"
                                                        data-ten-hoa="<?php echo h($item['TenHoa']); ?>"
                                                        data-so-bong="<?php echo (int)$item['SoBong']; ?>"
                                                    >Sửa</button>
                                                    <form action="actions/bom_save.php" method="post" data-confirm="Xóa loại hoa này khỏi công thức bó?">
                                                        <?php echo csrfInput(); ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id_sp" value="<?php echo $selectedSp; ?>">
                                                        <input type="hidden" name="id_tpb" value="<?php echo (int)$item['ID_TPB']; ?>">
                                                        <input type="hidden" name="return_to" value="product_detail">
                                                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Xóa</button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="cell-sub">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-right">Tổng giá nhập</th>
                                    <th class="text-right tabular-nums" style="color:var(--primary);font-size:15px;">
                                        <?php echo h(formatMoney($totalImportCost)); ?>
                                    </th>
                                    <th></th>
                                </tr>
                                <?php if ($currentSalePrice !== null): ?>
                                    <tr>
                                        <td colspan="3" class="text-right cell-sub">Giá bán hiện hành</td>
                                        <td class="text-right tabular-nums cell-sub font-medium">
                                            <?php echo h(formatMoney($currentSalePrice)); ?>
                                        </td>
                                        <td></td>
                                    </tr>
                                <?php endif; ?>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <div class="admin-tab-panel" data-tab-panel="price"<?php echo $activeTab === 'price' ? '' : ' hidden'; ?>>
        <div class="admin-split-grid">
            <section class="admin-card">
                <div class="admin-card-head">
                    <h2 class="admin-card-title"><?php echo $hasOpenPrice ? 'Áp dụng đợt giá mới' : 'Thiết lập giá bán ban đầu'; ?></h2>
                </div>

                <?php if (!$canPriceManage): ?>
                    <div class="admin-info-note">Tài khoản của bạn chưa được cấp quyền <code>price.manage</code> để thay đổi giá bán.</div>
                <?php else: ?>
                    <form action="actions/price_save.php" method="post" class="admin-form">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="id_sp" value="<?php echo $selectedSp; ?>">
                        <input type="hidden" name="return_to" value="product_detail">
                        <input type="hidden" name="back_url" value="<?php echo h($backPageUrl); ?>">

                        <div class="admin-field">
                            <label for="gia_ban" class="admin-label">Giá bán mới (VNĐ) <span class="required-mark">*</span></label>
                            <input id="gia_ban" name="gia_ban" type="number" min="0" step="1000" class="admin-input tabular-nums" placeholder="Ví dụ: 480000" required>
                        </div>

                        <?php if ($hasOpenPrice): ?>
                            <div class="admin-info-note">
                                Sản phẩm đang có giá bán áp dụng. Khi lưu giá mới, mức giá cũ sẽ tự động kết thúc và mức giá mới có hiệu lực ngay lập tức.
                            </div>
                        <?php else: ?>
                            <div class="admin-field">
                                <label for="ngay_bat_dau" class="admin-label">Ngày bắt đầu áp dụng</label>
                                <input
                                    id="ngay_bat_dau"
                                    name="ngay_bat_dau"
                                    type="datetime-local"
                                    class="admin-input tabular-nums"
                                    min="<?php echo h(date('Y-m-d\TH:i')); ?>"
                                    value="<?php echo h(date('Y-m-d\TH:i')); ?>"
                                >
                                <span class="cell-sub">Giá bán sẽ có hiệu lực liên tục cho đến khi bạn thiết lập mức giá mới.</span>
                            </div>
                        <?php endif; ?>

                        <div class="admin-form-actions">
                            <button type="submit" class="admin-btn admin-btn-primary">
                                <?php echo $hasOpenPrice ? 'Đóng giá cũ & Áp dụng giá mới' : 'Lưu giá bán'; ?>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>

            <section class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2 class="admin-card-title"><?php echo h($selectedProduct['TenSanPham']); ?></h2>
                        <p class="cell-sub">Tổng <?php echo count($priceHistory); ?> đợt giá đã ghi nhận.</p>
                    </div>
                </div>

                <?php if (count($priceHistory) === 0): ?>
                    <div class="admin-empty-inline"><p class="admin-muted">Sản phẩm chưa có lịch sử giá bán.</p></div>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Đợt</th>
                                    <th class="text-right">Giá bán</th>
                                    <th>Ngày bắt đầu</th>
                                    <th>Ngày kết thúc</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($priceHistory as $row): ?>
                                    <?php $isCurrent = ($row['NgayKetThuc'] === null); ?>
                                    <tr>
                                        <td class="tabular-nums">#<?php echo (int)$row['ID_GB']; ?></td>
                                        <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($row['GiaBan'])); ?></td>
                                        <td class="tabular-nums"><?php echo h(formatDate((string)$row['NgayBatDau'], 'd/m/Y H:i:s')); ?></td>
                                        <td class="tabular-nums">
                                            <?php echo $isCurrent ? '<span class="cell-sub">Đang áp dụng (NULL)</span>' : h(formatDate((string)$row['NgayKetThuc'], 'd/m/Y H:i:s')); ?>
                                        </td>
                                        <td>
                                            <span class="admin-badge <?php echo $isCurrent ? 'badge-success' : 'badge-neutral'; ?>">
                                                <?php echo $isCurrent ? 'Hiệu lực' : 'Đã kết thúc'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <div class="admin-tab-panel" data-tab-panel="tags"<?php echo $activeTab === 'tags' ? '' : ' hidden'; ?>>
        <section class="admin-card">
            <div class="admin-card-head">
                <h2 class="admin-card-title">Gắn thẻ dịp lễ cho sản phẩm: <?php echo h($selectedProduct['TenSanPham']); ?></h2>
            </div>

            <?php if (!$canProductUpdate): ?>
                <div class="admin-info-note" style="margin-bottom:16px;">Tài khoản của bạn chưa được cấp quyền <code>product.update</code> nên chỉ có thể xem thẻ đang gắn.</div>
            <?php endif; ?>

            <?php if (count($tags) === 0): ?>
                <div class="admin-empty-inline"><p class="admin-muted">Cần có ít nhất 1 thẻ dịp lễ để gắn.</p></div>
            <?php else: ?>
                <form action="actions/tag_save.php" method="post" class="admin-form">
                    <?php echo csrfInput(); ?>
                    <input type="hidden" name="action" value="assign_product_tags">
                    <input type="hidden" name="id_sp" value="<?php echo $selectedSp; ?>">
                    <input type="hidden" name="return_to" value="product_detail">
                    <input type="hidden" name="back_url" value="<?php echo h($backPageUrl); ?>">

                    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
                        <?php foreach ($tags as $t): ?>
                            <?php
                            $tid = (int)$t['ID_Tag'];
                            $checked = in_array($tid, $assignedTagIds, true);
                            $bg = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$t['MauSac']) ? (string)$t['MauSac'] : '#7a2e4d';
                            ?>
                            <label style="display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border:1px solid var(--border-strong);border-radius:999px;cursor:pointer;background:#fff;">
                                <input type="checkbox" name="tag_ids[]" value="<?php echo $tid; ?>"<?php echo $checked ? ' checked' : ''; ?><?php echo $canProductUpdate ? '' : ' disabled'; ?>>
                                <span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;color:#fff;background-color:<?php echo h($bg); ?>;">
                                    <?php echo h($t['TenTag']); ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="admin-form-actions">
                        <button type="submit" class="admin-btn admin-btn-primary"<?php echo $canProductUpdate ? '' : ' disabled title="Chưa được cấp quyền product.update"'; ?>>
                            Lưu thẻ cho sản phẩm
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </div>
    <?php endif; ?>

    <script>
    // Chuyển tab cấu hình (Thành phần bó / Giá bán / Thẻ dịp lễ) và giữ đồng bộ tham số URL
    (function () {
        var tabBar = document.getElementById('productDetailTabs');
        var tabLinks = tabBar ? Array.prototype.slice.call(tabBar.querySelectorAll('.admin-tab[data-tab-target]')) : [];
        var tabPanels = Array.prototype.slice.call(document.querySelectorAll('.admin-tab-panel[data-tab-panel]'));
        var suggestLinks = Array.prototype.slice.call(document.querySelectorAll('#productSuggestList .admin-product-suggest-item'));

        if (tabLinks.length > 0 && tabPanels.length > 0) {
            tabLinks.forEach(function (link) {
                link.addEventListener('click', function (e) {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                    e.preventDefault();
                    var target = link.getAttribute('data-tab-target');
                    if (!target) return;

                    tabLinks.forEach(function (t) {
                        t.classList.toggle('active', t === link);
                    });
                    tabPanels.forEach(function (panel) {
                        panel.hidden = (panel.getAttribute('data-tab-panel') !== target);
                    });

                    // Đồng bộ tab vào href của các sản phẩm gợi ý để khi đổi sản phẩm vẫn giữ tab hiện tại
                    suggestLinks.forEach(function (sLink) {
                        var href = sLink.getAttribute('href') || '';
                        if (href.indexOf('tab=') !== -1) {
                            sLink.setAttribute('href', href.replace(/([?&])tab=[^&]*/, '$1tab=' + encodeURIComponent(target)));
                        }
                    });

                    if (window.history && window.history.replaceState) {
                        var url = new URL(window.location.href);
                        url.searchParams.set('tab', target);
                        window.history.replaceState(null, '', url.toString());
                    }
                });
            });
        }
    })();

    // Bộ tìm kiếm sản phẩm không dấu kèm danh sách gợi ý
    (function () {
        var box = document.getElementById('productSearchBox');
        var input = document.getElementById('productSearchInput');
        var clearBtn = document.getElementById('productSearchClear');
        var list = document.getElementById('productSuggestList');
        var emptyEl = document.getElementById('productSuggestEmpty');
        if (!box || !input || !list) return;

        var items = Array.prototype.slice.call(list.querySelectorAll('.admin-product-suggest-item'));
        var initialValue = input.value;

        function normalizeVi(str) {
            return (str || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd');
        }

        function filterList(query) {
            var q = normalizeVi(query.trim());
            var visibleCount = 0;
            items.forEach(function (el) {
                var hay = normalizeVi(el.getAttribute('data-search') || '');
                var matched = q === '' || hay.indexOf(q) !== -1;
                el.hidden = !matched;
                if (matched) visibleCount++;
            });
            if (emptyEl) emptyEl.hidden = visibleCount > 0;
            list.hidden = false;
        }

        input.addEventListener('focus', function () {
            if (input.value === initialValue) {
                input.select();
                filterList('');
            } else {
                filterList(input.value);
            }
        });

        input.addEventListener('input', function () {
            filterList(input.value);
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                var firstVisible = items.find(function (el) { return !el.hidden; });
                if (firstVisible) {
                    e.preventDefault();
                    window.location.href = firstVisible.getAttribute('href');
                }
            } else if (e.key === 'Escape') {
                list.hidden = true;
                input.blur();
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                input.focus();
                filterList('');
            });
        }

        document.addEventListener('click', function (e) {
            if (!box.contains(e.target)) {
                list.hidden = true;
            }
        });
    })();

    // Điền nhanh hoa và số bông vào form khi nhấn nút Sửa trong bảng thành phần bó
    (function () {
        var flowerSelect = document.getElementById('id_h');
        var qtyInput = document.getElementById('so_bong');
        var editBtns = document.querySelectorAll('.js-bom-edit');
        if (!flowerSelect || !qtyInput || editBtns.length === 0) return;

        editBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var idH = btn.getAttribute('data-id-h') || '';
                var tenHoa = btn.getAttribute('data-ten-hoa') || '';
                var soBong = btn.getAttribute('data-so-bong') || '1';

                var hasOption = Array.prototype.some.call(flowerSelect.options, function (opt) {
                    return opt.value === idH;
                });
                if (!hasOption && idH !== '') {
                    var extraOpt = document.createElement('option');
                    extraOpt.value = idH;
                    extraOpt.textContent = tenHoa;
                    flowerSelect.appendChild(extraOpt);
                }

                flowerSelect.value = idH;
                qtyInput.value = soBong;
                qtyInput.focus();
                qtyInput.select();
            });
        });
    })();
    </script>
<?php endif; ?>
