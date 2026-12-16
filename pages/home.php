<?php
declare(strict_types=1);
/**
 * FILE: pages/home.php
 * Trang chủ Storefront phong cách FlowerCorner:
 * - Hero Banner Slider bằng JavaScript thuần (3 ảnh local, tự trượt + nút điều hướng + chấm tròn)
 * - Dải cam kết dịch vụ & danh mục nhanh
 * - Lưới 4 cột sản phẩm hoa có mô tả ngắn, hiệu ứng hover mượt, trạng thái Còn hàng / Đặt trước
 * - Thanh phân trang ở cuối danh sách
 */

$currentPage = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$perPage = 8;
$paged = [
    'items' => [],
    'total' => 0,
    'page' => 1,
    'per_page' => $perPage,
    'total_pages' => 1,
];

if ($pdo instanceof PDO) {
    try {
        $paged = searchProductsPaginated($pdo, ['sort' => 'default'], $currentPage, $perPage);
    } catch (PDOException $exception) {
        error_log('[Hanamiao Home Products] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách sản phẩm từ cơ sở dữ liệu.';
    }
}

$featuredProducts = $paged['items'];
$totalProducts = (int)$paged['total'];
$currentPage = (int)$paged['page'];
$totalPages = (int)$paged['total_pages'];

$heroSlides = [
    [
        'img' => 'images/banner/hero-hanamiao.jpg',
        'kicker' => 'TIỆM HOA TƯƠI HANAMIAO',
        'title' => 'Gửi trọn cảm xúc trong từng bó hoa tươi',
        'copy' => 'Hoa tươi tuyển chọn kỹ lưỡng mỗi sáng · Kết đúng định mức mẫu · Giao hoa đúng hẹn tại Quảng Ninh.',
        'cta' => 'Khám phá mẫu hoa',
        'url' => 'index.php?page=products',
    ],
    [
        'img' => 'images/banner/hero-sinh-nhat.jpg',
        'kicker' => 'BỘ SƯU TẬP BÓ HOA TƯƠI',
        'title' => 'Hồng đỏ, Tulip & Baby trắng tinh tế',
        'copy' => 'Thiết kế gói giấy Hàn Quốc trang nhã cho dịp sinh nhật, kỷ niệm và những khoảnh khắc đáng nhớ.',
        'cta' => 'Xem bó hoa tươi',
        'url' => 'index.php?page=products&lsp=1',
    ],
    [
        'img' => 'images/banner/hero-khai-truong.jpg',
        'kicker' => 'GIỎ HOA CHÚC MỪNG & SỰ KIỆN',
        'title' => 'Rực rỡ sắc hoa cho ngày khai trương',
        'copy' => 'Nhận đặt hoa theo lịch giao ngày mai hoặc dịp lễ — chuẩn bị hoa tươi mới theo đúng yêu cầu.',
        'cta' => 'Xem giỏ hoa chúc mừng',
        'url' => 'index.php?page=products&lsp=2',
    ],
];
?>

<section class="hero-slider" data-hero-slider aria-label="Trình chiếu bộ sưu tập Hanamiao">
    <div class="hero-slides-track" data-slider-track>
        <?php foreach ($heroSlides as $idx => $slide): ?>
            <div class="hero-slide<?php echo $idx === 0 ? ' is-active' : ''; ?>" data-slide>
                <img src="<?php echo h($slide['img']); ?>" alt="<?php echo h($slide['title']); ?>">
                <div class="hero-overlay">
                    <span class="hero-kicker"><?php echo h($slide['kicker']); ?></span>
                    <h2 class="hero-heading"><?php echo h($slide['title']); ?></h2>
                    <p class="hero-copy"><?php echo h($slide['copy']); ?></p>
                    <a class="btn btn-primary hero-cta" href="<?php echo h($slide['url']); ?>"><?php echo h($slide['cta']); ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <button type="button" class="slider-arrow slider-prev" data-slider-prev aria-label="Ảnh trước">&#10094;</button>
    <button type="button" class="slider-arrow slider-next" data-slider-next aria-label="Ảnh tiếp theo">&#10095;</button>

    <div class="slider-dots" role="tablist" aria-label="Chọn ảnh trình chiếu">
        <?php foreach ($heroSlides as $idx => $slide): ?>
            <button
                type="button"
                class="slider-dot<?php echo $idx === 0 ? ' is-active' : ''; ?>"
                data-slider-dot="<?php echo $idx; ?>"
                aria-label="Chuyển tới ảnh <?php echo $idx + 1; ?>"
            ></button>
        <?php endforeach; ?>
    </div>
</section>

<?php if (count($productTypes) > 0): ?>
    <section class="category-bar" aria-label="Danh mục hoa">
        <a class="cat-pill is-active" href="index.php?page=products">Tất cả mẫu hoa</a>
        <?php foreach ($productTypes as $type): ?>
            <a class="cat-pill" href="index.php?page=products&amp;lsp=<?php echo (int)$type['ID_LSP']; ?>">
                <?php echo h($type['TenLoaiSanPham']); ?>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<section class="content-section" id="san-pham-noi-bat">
    <div class="section-header">
        <div>
            <h1 class="page-title">Mẫu hoa nổi bật tại Hanamiao</h1>
            <p class="section-subtitle tabular-nums">
                Hiển thị <strong><?php echo count($featuredProducts); ?></strong> / <?php echo $totalProducts; ?> mẫu hoa tươi đang mở bán.
            </p>
        </div>
        <a class="link-inline" href="index.php?page=products">Xem &amp; lọc tất cả &rarr;</a>
    </div>

    <?php if (count($featuredProducts) === 0): ?>
        <div class="panel empty-state">
            <h2 class="empty-title">Chưa có sản phẩm nào đang mở bán</h2>
            <p class="text-muted">Hiện chưa có mẫu hoa nào được mở bán. Vui lòng quay lại sau hoặc liên hệ cửa hàng.</p>
            <a class="btn btn-outline" href="admin/index.php">Mở trang quản trị</a>
        </div>
    <?php else: ?>
        <div class="product-grid product-grid-4">
            <?php foreach ($featuredProducts as $product): ?>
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
                                    <input type="hidden" name="redirect" value="home">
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
                                    <input type="hidden" name="redirect" value="checkout">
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

        <?php if ($totalPages > 1): ?>
            <nav class="pagination-bar" aria-label="Phân trang sản phẩm">
                <?php if ($currentPage > 1): ?>
                    <a class="page-link" href="index.php?page=home&amp;p=<?php echo $currentPage - 1; ?>#san-pham-noi-bat">&lsaquo; Trước</a>
                <?php else: ?>
                    <span class="page-link is-disabled">&lsaquo; Trước</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a
                        class="page-link tabular-nums<?php echo $i === $currentPage ? ' is-active' : ''; ?>"
                        href="index.php?page=home&amp;p=<?php echo $i; ?>#san-pham-noi-bat"
                        <?php echo $i === $currentPage ? 'aria-current="page"' : ''; ?>
                    ><?php echo $i; ?></a>
                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a class="page-link" href="index.php?page=home&amp;p=<?php echo $currentPage + 1; ?>#san-pham-noi-bat">Sau &rsaquo;</a>
                <?php else: ?>
                    <span class="page-link is-disabled">Sau &rsaquo;</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
