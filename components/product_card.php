<?php
declare(strict_types=1);

/**
 * FILE: components/product_card.php
 * Thẻ sản phẩm dùng chung cho các trang danh sách (products, flower_types).
 * Yêu cầu biến: $product (array), $cardRedirect (string, trang quay lại sau khi thêm giỏ).
 */

$idSp = (int)$product['ID_SP'];
$imgSrc = getImageUrl($product['HinhAnh']);
$hasTodayStock = (int)$product['SoLuongKhaDung'] > 0;
$hasPrice = $product['GiaBanHienTai'] !== null;
$moTa = trim((string)($product['MoTa'] ?? ''));
$cardRedirect = $cardRedirect ?? 'products';
$selectedFlowerTotal = isset($selectedFlowerTotal) ? (int)$selectedFlowerTotal : 0;
$matchedFlowerCount = isset($product['MatchedFlowerCount']) ? (int)$product['MatchedFlowerCount'] : 0;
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
            <?php if ($selectedFlowerTotal >= 2 && $matchedFlowerCount > 0): ?>
                <span class="badge <?php echo $matchedFlowerCount >= $selectedFlowerTotal ? 'badge-match-all' : 'badge-match-partial'; ?> tabular-nums">
                    <?php echo $matchedFlowerCount >= $selectedFlowerTotal
                        ? ('Đủ ' . $matchedFlowerCount . '/' . $selectedFlowerTotal . ' loại')
                        : ('Có ' . $matchedFlowerCount . '/' . $selectedFlowerTotal . ' loại'); ?>
                </span>
            <?php endif; ?>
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
                    <input type="hidden" name="redirect" value="<?php echo h($cardRedirect); ?>">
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
