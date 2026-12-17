<?php
declare(strict_types=1);

/**
 * FILE: pages/product_detail.php
 * Chi tiết sản phẩm: giá hiện hành (LichSuGia), mô tả chi tiết, thành phần bó hoa (ThanhPhanBo) & đặt hàng.
 * Không hiển thị số lượng tồn kho nội bộ; hỗ trợ đặt giao hôm nay hoặc đặt trước cho ngày mai trở đi.
 */

$idSp = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
$bomList = [];
$tagList = [];
$relatedProducts = [];

if ($pdo instanceof PDO && $idSp > 0) {
    try {
        $product = getProductDetailById($pdo, $idSp);
        if ($product !== null) {
            $bomList = getProductBom($pdo, $idSp);
            $relatedProducts = searchProductsWithMeta($pdo, [
                'lsp' => (int)$product['ID_LSP'],
                'exclude_id' => $idSp,
                'limit' => 4,
            ]);
            try {
                $tagList = getProductTags($pdo, $idSp);
            } catch (PDOException $e) {
                $tagList = [];
            }
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Product Detail] ' . $exception->getMessage());
        $dbError = 'Không thể tải chi tiết sản phẩm.';
    }
}
?>

<?php if ($product === null): ?>
    <section class="panel empty-state">
        <h1 class="page-title">Không tìm thấy sản phẩm</h1>
        <p class="text-muted">Mẫu hoa bạn tìm kiếm không tồn tại hoặc hiện đang tạm ngừng kinh doanh.</p>
        <a class="btn btn-primary" href="index.php?page=products">Quay lại danh sách sản phẩm</a>
    </section>
<?php else: ?>
    <?php
    $imgSrc = getImageUrl($product['HinhAnh']);
    $hasTodayStock = (int)$product['SoLuongKhaDung'] > 0;
    $hasPrice = $product['GiaBanHienTai'] !== null;
    $moTa = trim((string)($product['MoTa'] ?? ''));
    ?>
    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="index.php?page=home">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <a href="index.php?page=products&amp;lsp=<?php echo (int)$product['ID_LSP']; ?>">
            <?php echo h($product['TenLoaiSanPham']); ?>
        </a>
        <span aria-hidden="true">/</span>
        <span class="breadcrumb-current"><?php echo h($product['TenSanPham']); ?></span>
    </nav>

    <section class="panel detail-card">
        <div class="detail-grid">
            <div class="detail-media">
                <img src="<?php echo h($imgSrc); ?>" alt="<?php echo h($product['TenSanPham']); ?>">
            </div>

            <div class="detail-info">
                <div class="detail-badges">
                    <span class="badge badge-neutral"><?php echo h($product['TenLoaiSanPham']); ?></span>
                    <span class="badge <?php echo $hasTodayStock ? 'badge-success' : 'badge-warning'; ?>">
                        <?php echo $hasTodayStock ? 'Còn hàng' : 'Đặt trước (giao từ ngày mai)'; ?>
                    </span>
                </div>

                <h1 class="detail-title"><?php echo h($product['TenSanPham']); ?></h1>

                <?php if (count($tagList) > 0): ?>
                    <div class="detail-tags" aria-label="Thẻ dịp lễ">
                        <?php foreach ($tagList as $tag): ?>
                            <?php
                            $tagSlug = (string)$tag['Slug'];
                            $paletteIdx = ((int)$tag['ID_Tag'] % 7) + 1;
                            $tagColor = trim((string)($tag['MauSac'] ?? ''));
                            $tagStyle = preg_match('/^#[0-9a-fA-F]{6}$/', $tagColor)
                                ? 'background-color:' . $tagColor . ';color:#ffffff;'
                                : '';
                            ?>
                            <a
                                class="tag-pill tag-slug-<?php echo h($tagSlug); ?> tag-color-<?php echo $paletteIdx; ?>"
                                <?php if ($tagStyle !== ''): ?>style="<?php echo h($tagStyle); ?>"<?php endif; ?>
                                href="index.php?page=products&amp;tag=<?php echo urlencode($tagSlug); ?>"
                            >
                                <?php echo h($tag['TenTag']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <p class="detail-price tabular-nums"><?php echo h(formatMoney($product['GiaBanHienTai'])); ?></p>

                <div class="detail-desc-box">
                    <h2 class="detail-desc-heading">Mô tả sản phẩm</h2>
                    <p class="detail-desc">
                        <?php echo $moTa !== '' ? nl2br(h($moTa)) : 'Mẫu hoa tươi được kết thủ công tại tiệm hoa Hanamiao.'; ?>
                    </p>
                </div>

                <?php if (!$hasTodayStock && $hasPrice): ?>
                    <div class="alert alert-warning" style="margin-bottom:14px;">
                        Mẫu hoa này hiện nhận <strong>đặt trước</strong> để cửa hàng nhập hoa tươi mới — bạn có thể thêm vào giỏ và chọn ngày giao từ ngày mai trở đi.
                    </div>
                <?php endif; ?>

                <?php if ($hasPrice): ?>
                    <form class="add-cart-form" action="actions/cart_action.php" method="post" data-ajax-cart>
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="id_sp" value="<?php echo (int)$product['ID_SP']; ?>">
                        <input type="hidden" name="redirect" value="cart">

                        <div class="qty-field">
                            <label for="detail-qty" class="field-label">Số lượng</label>
                            <div class="qty-stepper">
                                <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Giảm số lượng">&minus;</button>
                                <input
                                    id="detail-qty"
                                    type="number"
                                    name="qty"
                                    class="input-control qty-input tabular-nums"
                                    value="1"
                                    min="1"
                                    max="50"
                                    required
                                >
                                <button type="button" class="qty-btn" data-qty-step="1" aria-label="Tăng số lượng">+</button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-add-cart">Thêm vào giỏ hàng</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-error detail-unavailable">
                        Sản phẩm hiện chưa có mức giá hiệu lực. Vui lòng liên hệ tiệm hoa để được báo giá.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="section-header section-header-compact">
            <div>
                <h2 class="section-title">Thành phần bó hoa (Định mức chuẩn)</h2>
                <p class="section-subtitle">Danh sách các loại hoa tươi và số bông dùng để kết 1 sản phẩm hoàn chỉnh.</p>
            </div>
        </div>

        <?php if (count($bomList) === 0): ?>
            <p class="text-muted">Chưa cập nhật định mức thành phần hoa cho sản phẩm này.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="store-table">
                    <thead>
                        <tr>
                            <th>Nguyên liệu hoa</th>
                            <th>Loại hoa</th>
                            <th class="text-right">Định mức / bó</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bomList as $part): ?>
                            <?php $soBong = (int)$part['SoBong']; ?>
                            <tr>
                                <td class="font-medium"><?php echo h($part['TenHoa']); ?></td>
                                <td class="text-muted"><?php echo h($part['TenLH']); ?></td>
                                <td class="text-right tabular-nums"><?php echo $soBong; ?> bông</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <?php if (count($relatedProducts) > 0): ?>
        <section class="content-section">
            <div class="section-header">
                <h2 class="section-title">Sản phẩm cùng danh mục</h2>
                <a class="link-inline" href="index.php?page=products&amp;lsp=<?php echo (int)$product['ID_LSP']; ?>">Xem thêm &rarr;</a>
            </div>
            <div class="product-grid product-grid-4">
                <?php foreach ($relatedProducts as $rel): ?>
                    <?php
                    $relId = (int)$rel['ID_SP'];
                    $relStock = (int)$rel['SoLuongKhaDung'] > 0;
                    $relDesc = trim((string)($rel['MoTa'] ?? ''));
                    ?>
                    <article class="product-card">
                        <a class="product-thumb" href="index.php?page=product_detail&amp;id=<?php echo $relId; ?>">
                            <img src="<?php echo h(getImageUrl($rel['HinhAnh'])); ?>" alt="<?php echo h($rel['TenSanPham']); ?>" loading="lazy">
                            <span class="product-thumb-badge badge <?php echo $relStock ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo $relStock ? 'Còn hàng' : 'Đặt trước'; ?>
                            </span>
                        </a>
                        <div class="product-body">
                            <div class="product-meta">
                                <span class="product-category"><?php echo h($rel['TenLoaiSanPham']); ?></span>
                            </div>
                            <h3 class="product-title">
                                <a href="index.php?page=product_detail&amp;id=<?php echo $relId; ?>">
                                    <?php echo h($rel['TenSanPham']); ?>
                                </a>
                            </h3>
                            <p class="product-desc-short">
                                <?php echo h($relDesc !== '' ? $relDesc : 'Mẫu hoa tươi kết thủ công tại Hanamiao.'); ?>
                            </p>
                            <p class="product-price tabular-nums"><?php echo h(formatMoney($rel['GiaBanHienTai'])); ?></p>
                            <div class="product-footer product-footer-actions">
                                <?php if ($rel['GiaBanHienTai'] !== null): ?>
                                    <form action="actions/cart_action.php" method="post" data-ajax-cart>
                                        <?php echo csrfInput(); ?>
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="id_sp" value="<?php echo $relId; ?>">
                                        <input type="hidden" name="qty" value="1">
                                        <input type="hidden" name="redirect" value="cart">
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
                                        <input type="hidden" name="id_sp" value="<?php echo $relId; ?>">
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
        </section>
    <?php endif; ?>
<?php endif; ?>
