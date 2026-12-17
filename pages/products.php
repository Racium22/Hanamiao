<?php
declare(strict_types=1);

/**
 * FILE: pages/products.php
 * Danh sách sản phẩm Storefront: tìm kiếm, lọc theo LoaiSanPham, khoảng giá, sắp xếp (hiển thị toàn bộ không phân trang).
 */

$selectedLsp = isset($_GET['lsp']) ? max(0, (int)$_GET['lsp']) : 0;
$selectedLh = isset($_GET['lh']) ? max(0, (int)$_GET['lh']) : 0;
$selectedHoa = isset($_GET['hoa']) ? max(0, (int)$_GET['hoa']) : 0;
$selectedTag = isset($_GET['tag']) && is_string($_GET['tag']) ? trim($_GET['tag']) : '';
$keyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$priceRange = isset($_GET['price']) && is_string($_GET['price']) ? trim($_GET['price']) : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? trim($_GET['sort']) : 'default';

$allowedPrices = ['', 'under400', '400to600', 'over600'];
if (!in_array($priceRange, $allowedPrices, true)) {
    $priceRange = '';
}

$allowedSorts = ['default', 'price_asc', 'price_desc', 'newest'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'default';
}

$products = [];

if ($pdo instanceof PDO) {
    try {
        $products = searchProductsWithMeta($pdo, [
            'lsp' => $selectedLsp,
            'lh' => $selectedLh,
            'hoa' => $selectedHoa,
            'tag' => $selectedTag,
            'q' => $keyword,
            'price' => $priceRange,
            'sort' => $sort,
            'limit' => 0,
        ]);
    } catch (PDOException $exception) {
        error_log('[Hanamiao Products List] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách sản phẩm lúc này.';
    }
}

$totalProducts = count($products);

$hasActiveFilters = ($selectedLsp > 0 || $selectedLh > 0 || $selectedHoa > 0 || $selectedTag !== '' || $keyword !== '' || $priceRange !== '' || $sort !== 'default');
$selectedLspName = '';
foreach ($productTypes as $type) {
    if ((int)$type['ID_LSP'] === $selectedLsp) {
        $selectedLspName = (string)$type['TenLoaiSanPham'];
        break;
    }
}
$selectedFlowerName = ($pdo instanceof PDO) ? getFlowerFilterTitle($pdo, $selectedLh, $selectedHoa) : '';
$selectedTagName = ($pdo instanceof PDO && $selectedTag !== '') ? getTagFilterTitle($pdo, $selectedTag) : '';
?>

<section class="content-section">
    <div class="section-header">
        <div>
            <h1 class="page-title">
                <?php
                if ($selectedLspName !== '') {
                    echo h($selectedLspName);
                } elseif ($selectedTagName !== '') {
                    echo h($selectedTagName);
                } elseif ($selectedFlowerName !== '') {
                    echo h($selectedFlowerName);
                } else {
                    echo 'Tất cả sản phẩm hoa';
                }
                ?>
            </h1>
            <p class="section-subtitle tabular-nums">
                Tìm thấy <strong><?php echo $totalProducts; ?></strong> mẫu hoa đang mở bán
            </p>
        </div>
        <?php if ($hasActiveFilters): ?>
            <a class="link-inline" href="index.php?page=products">Xóa bộ lọc</a>
        <?php endif; ?>
    </div>

    <form id="price-filter" class="filter-bar panel" action="index.php" method="get">
        <input type="hidden" name="page" value="products">
        <?php if ($selectedLsp > 0): ?>
            <input type="hidden" name="lsp" value="<?php echo $selectedLsp; ?>">
        <?php endif; ?>
        <?php if ($selectedLh > 0): ?>
            <input type="hidden" name="lh" value="<?php echo $selectedLh; ?>">
        <?php endif; ?>
        <?php if ($selectedHoa > 0): ?>
            <input type="hidden" name="hoa" value="<?php echo $selectedHoa; ?>">
        <?php endif; ?>
        <?php if ($selectedTag !== ''): ?>
            <input type="hidden" name="tag" value="<?php echo h($selectedTag); ?>">
        <?php endif; ?>

        <div class="filter-group">
            <label for="filter-q" class="field-label">Từ khóa</label>
            <input
                id="filter-q"
                type="search"
                name="q"
                class="input-control"
                placeholder="Tên bó hoa, loại hoa..."
                value="<?php echo h($keyword); ?>"
            >
        </div>

        <div class="filter-group">
            <label for="filter-price" class="field-label">Khoảng giá</label>
            <select id="filter-price" name="price" class="input-control">
                <option value="">Tất cả mức giá</option>
                <option value="under400"<?php echo $priceRange === 'under400' ? ' selected' : ''; ?>>Dưới 400.000 đ</option>
                <option value="400to600"<?php echo $priceRange === '400to600' ? ' selected' : ''; ?>>400.000 – 600.000 đ</option>
                <option value="over600"<?php echo $priceRange === 'over600' ? ' selected' : ''; ?>>Trên 600.000 đ</option>
            </select>
        </div>

        <div class="filter-group">
            <label for="filter-sort" class="field-label">Sắp xếp</label>
            <select id="filter-sort" name="sort" class="input-control">
                <option value="default"<?php echo $sort === 'default' ? ' selected' : ''; ?>>Mặc định</option>
                <option value="price_asc"<?php echo $sort === 'price_asc' ? ' selected' : ''; ?>>Giá thấp đến cao</option>
                <option value="price_desc"<?php echo $sort === 'price_desc' ? ' selected' : ''; ?>>Giá cao đến thấp</option>
                <option value="newest"<?php echo $sort === 'newest' ? ' selected' : ''; ?>>Mới nhất</option>
            </select>
        </div>

        <div class="filter-submit">
            <button type="submit" class="btn btn-primary btn-block">Lọc</button>
        </div>
    </form>

    <?php if (count($products) === 0): ?>
        <div class="panel empty-state">
            <h2 class="empty-title">Không tìm thấy sản phẩm phù hợp</h2>
            <p class="text-muted">Thử thay đổi từ khóa, chọn lại loại sản phẩm hoặc mở rộng khoảng giá.</p>
            <a class="btn btn-outline" href="index.php?page=products">Xem tất cả sản phẩm</a>
        </div>
    <?php else: ?>
        <div class="product-grid product-grid-4">
            <?php foreach ($products as $product): ?>
                <?php
                $idSp = (int)$product['ID_SP'];
                $imgSrc = getImageUrl($product['HinhAnh']);
                $hasTodayStock = (int)$product['SoLuongKhaDung'] > 0;
                $hasPrice = $product['GiaBanHienTai'] !== null;
                $moTa = trim((string)($product['MoTa'] ?? ''));
                ?>
                <article class="product-card">
                    <a class="product-thumb" href="index.php?page=product_detail&amp;id=<?php echo $idSp; ?>">
                        <img src="<?php echo h($imgSrc); ?>" alt="<?php echo h($product['TenSanPham']); ?>" loading="lazy">
                        <span class="product-thumb-badge badge <?php echo $hasTodayStock ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo $hasTodayStock ? 'Còn hàng' : 'Đặt trước'; ?>
                        </span>
                    </a>
                    <div class="product-body">
                        <div class="product-meta">
                            <span class="product-category"><?php echo h($product['TenLoaiSanPham']); ?></span>
                        </div>
                        <h2 class="product-title">
                            <a href="index.php?page=product_detail&amp;id=<?php echo $idSp; ?>">
                                <?php echo h($product['TenSanPham']); ?>
                            </a>
                        </h2>
                        <p class="product-desc-short">
                            <?php echo h($moTa !== '' ? $moTa : 'Mẫu hoa tươi được kết thủ công tỉ mỉ tại tiệm hoa Hanamiao.'); ?>
                        </p>
                        <p class="product-price tabular-nums"><?php echo h(formatMoney($product['GiaBanHienTai'])); ?></p>
                        <div class="product-footer product-footer-actions">
                            <?php if ($hasPrice): ?>
                                <form action="actions/cart_action.php" method="post" data-ajax-cart>
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="id_sp" value="<?php echo $idSp; ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <input type="hidden" name="redirect" value="products">
                                    <button type="submit" class="btn btn-outline btn-add-icon" aria-label="Thêm vào giỏ hàng" title="Thêm vào giỏ hàng">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="8" cy="21" r="1"></circle>
                                            <circle cx="19" cy="21" r="1"></circle>
                                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                                        </svg>
                                    </button>
                                </form>
                                <form action="actions/cart_action.php" method="post" class="product-order-form">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="id_sp" value="<?php echo $idSp; ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <input type="hidden" name="redirect" value="cart">
                                    <button type="submit" class="btn btn-primary btn-block">Đặt hàng</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline btn-block" disabled>Liên hệ</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
