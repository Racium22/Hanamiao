<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/dashboard.php
 * Màn hình Tổng quan Admin: Hàng số liệu thực từ MySQL + Đơn hàng gần đây + Cảnh báo tồn kho thấp.
 */

$stats = [
    'pending_orders' => 0,
    'completed_revenue' => 0.0,
    'active_products' => 0,
    'low_stock_flowers' => 0,
];
$recentOrders = [];
$lowStockFlowers = [];

if ($pdo instanceof PDO) {
    try {
        // Truy vấn các chỉ số tổng quan, đơn gần đây, cảnh báo tồn thấp và dữ liệu biểu đồ
        $stats['pending_orders'] = (int)$pdo->query(
            "SELECT COUNT(*) FROM DonHang WHERE TrangThaiDon = 'ChoXacNhan'"
        )->fetchColumn();

        $stats['completed_revenue'] = (float)$pdo->query(
            "SELECT COALESCE(SUM(TongTien), 0) FROM DonHang WHERE TrangThaiDon = 'HoanThanh'"
        )->fetchColumn();

        $stats['active_products'] = (int)$pdo->query(
            "SELECT COUNT(*) FROM SanPham WHERE TrangThai = 1"
        )->fetchColumn();

        $stats['low_stock_flowers'] = (int)$pdo->query(
            "SELECT COUNT(*) FROM Hoa WHERE TrangThai = 1 AND SoLuongTon <= 20"
        )->fetchColumn();

        $recentOrders = $pdo->query(
            "SELECT ID_DH, TenKhach, SDTKhach, NgayGiao, TrangThaiDon, TongTien
             FROM DonHang
             ORDER BY NgayLapDon DESC, ID_DH DESC
             LIMIT 6"
        )->fetchAll();

        $lowStockFlowers = $pdo->query(
            "SELECT h.ID_H, h.TenHoa, h.SoLuongTon, lh.TenLH
             FROM Hoa h
             INNER JOIN LoaiHoa lh ON lh.ID_LH = h.ID_LH
             WHERE h.TrangThai = 1 AND h.SoLuongTon <= 20
             ORDER BY h.SoLuongTon ASC, h.ID_H ASC
             LIMIT 6"
        )->fetchAll();

        $statusChartRows = $pdo->query(
            "SELECT TrangThaiDon, COUNT(*) AS SoDon
             FROM DonHang
             GROUP BY TrangThaiDon
             ORDER BY SoDon DESC"
        )->fetchAll();

        $topStockRows = $pdo->query(
            "SELECT TenHoa, SoLuongTon
             FROM Hoa
             WHERE TrangThai = 1
             ORDER BY SoLuongTon DESC, ID_H ASC
             LIMIT 6"
        )->fetchAll();
    } catch (PDOException $exception) {
        error_log('[Hanamiao Dashboard] ' . $exception->getMessage());
        $dbError = 'Không thể tải số liệu tổng quan lúc này.';
    }
}
$statusChartRows = $statusChartRows ?? [];
$topStockRows = $topStockRows ?? [];
$totalOrdersAll = 0;
foreach ($statusChartRows as $sr) {
    $totalOrdersAll += (int)$sr['SoDon'];
}
$maxFlowerStock = 1;
foreach ($topStockRows as $fr) {
    $maxFlowerStock = max($maxFlowerStock, (int)$fr['SoLuongTon']);
}
$statusColorMap = [
    'ChoXacNhan' => '#d97706',
    'DangChuanBi' => '#7a2e4d',
    'DangGiao' => '#2563eb',
    'HoanThanh' => '#007a55',
    'DaHuy' => '#c70036',
];
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Tổng quan hệ thống</h1>
        <p class="admin-page-subtitle">Tổng hợp tình hình đơn hàng, doanh thu và tồn kho hoa tươi.</p>
    </div>
    <div class="admin-page-actions">
        <a class="admin-btn admin-btn-outline" href="index.php?page=imports">Lập phiếu nhập</a>
        <?php if (hasPermission('order.update', $pdo)): ?>
            <a class="admin-btn admin-btn-outline" href="index.php?page=orders&amp;create=1">Lập đơn hàng</a>
        <?php endif; ?>
        <a class="admin-btn admin-btn-primary" href="index.php?page=orders">Xem đơn hàng</a>
    </div>
</div>

<!-- Hàng chỉ số tổng quan 4 cột -->
<section class="admin-stat-strip" aria-label="Chỉ số tổng quan">
    <div class="admin-stat-cell">
        <span class="admin-stat-label">Đơn chờ xác nhận</span>
        <strong class="admin-stat-value tabular-nums"><?php echo $stats['pending_orders']; ?></strong>
        <span class="admin-stat-note">Cần kiểm tra kho &amp; duyệt</span>
    </div>
    <div class="admin-stat-cell">
        <span class="admin-stat-label">Doanh thu hoàn thành</span>
        <strong class="admin-stat-value tabular-nums"><?php echo h(formatMoney($stats['completed_revenue'])); ?></strong>
        <span class="admin-stat-note">Tổng các đơn đã giao</span>
    </div>
    <div class="admin-stat-cell">
        <span class="admin-stat-label">Sản phẩm đang bán</span>
        <strong class="admin-stat-value tabular-nums"><?php echo $stats['active_products']; ?></strong>
        <span class="admin-stat-note">Bó hoa &amp; giỏ hoa hoạt động</span>
    </div>
    <div class="admin-stat-cell">
        <span class="admin-stat-label">Hoa tồn thấp (&le; 20 bông)</span>
        <strong class="admin-stat-value tabular-nums"><?php echo $stats['low_stock_flowers']; ?></strong>
        <span class="admin-stat-note">Cần lưu ý nhập bổ sung</span>
    </div>
</section>

<!-- Biểu đồ tỷ lệ trạng thái đơn hàng (SVG) và tồn kho hoa nguyên liệu -->
<div class="admin-chart-grid" style="margin-bottom:16px;">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Biểu đồ tỷ lệ trạng thái đơn hàng</h2>
            <a class="admin-link" href="index.php?page=reports">Xem báo cáo chi tiết</a>
        </div>
        <?php if ($totalOrdersAll === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có dữ liệu đơn hàng để vẽ biểu đồ.</p></div>
        <?php else: ?>
            <div class="admin-donut-wrap">
                <svg class="admin-donut-svg" viewBox="0 0 120 120" width="136" height="136" role="img" aria-label="Biểu đồ tỷ lệ trạng thái đơn hàng">
                    <circle cx="60" cy="60" r="44" fill="none" stroke="#f0f0f3" stroke-width="18"></circle>
                    <?php
                    $circ = 2 * M_PI * 44;
                    $offset = 0.0;
                    foreach ($statusChartRows as $sr):
                        $cnt = (int)$sr['SoDon'];
                        $pct = $cnt / $totalOrdersAll;
                        $dash = $pct * $circ;
                        $color = $statusColorMap[(string)$sr['TrangThaiDon']] ?? '#7a2e4d';
                    ?>
                        <circle
                            cx="60"
                            cy="60"
                            r="44"
                            fill="none"
                            stroke="<?php echo h($color); ?>"
                            stroke-width="18"
                            stroke-dasharray="<?php echo number_format($dash, 2, '.', ''); ?> <?php echo number_format($circ, 2, '.', ''); ?>"
                            stroke-dashoffset="<?php echo number_format(-$offset, 2, '.', ''); ?>"
                            transform="rotate(-90 60 60)"
                        ></circle>
                    <?php
                        $offset += $dash;
                    endforeach;
                    ?>
                    <text x="60" y="57" text-anchor="middle" font-size="18" font-weight="700" fill="#2c2c2c"><?php echo $totalOrdersAll; ?></text>
                    <text x="60" y="72" text-anchor="middle" font-size="10" fill="#707070">Tổng đơn</text>
                </svg>
                <ul class="admin-chart-legend">
                    <?php foreach ($statusChartRows as $sr): ?>
                        <?php
                        $stCode = (string)$sr['TrangThaiDon'];
                        $stMeta = getOrderStatusMeta($stCode);
                        $cnt = (int)$sr['SoDon'];
                        $pctVal = round(($cnt / $totalOrdersAll) * 100);
                        $color = $statusColorMap[$stCode] ?? '#7a2e4d';
                        ?>
                        <li>
                            <span class="legend-dot" style="background:<?php echo h($color); ?>;"></span>
                            <span class="legend-label"><?php echo h($stMeta['label']); ?></span>
                            <strong class="legend-val tabular-nums"><?php echo $cnt; ?> (<?php echo $pctVal; ?>%)</strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Biểu đồ tồn kho hoa nguyên liệu</h2>
            <a class="admin-link" href="index.php?page=flowers">Xem kho hoa</a>
        </div>
        <?php if (count($topStockRows) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có dữ liệu tồn kho hoa.</p></div>
        <?php else: ?>
            <div class="admin-bar-list">
                <?php foreach ($topStockRows as $fr): ?>
                    <?php
                    $qty = (int)$fr['SoLuongTon'];
                    $widthPct = max(4, (int)round(($qty / $maxFlowerStock) * 100));
                    $barColor = $qty <= 20 ? '#c70036' : '#7a2e4d';
                    ?>
                    <div class="admin-bar-item">
                        <div class="admin-bar-head">
                            <span><?php echo h($fr['TenHoa']); ?></span>
                            <strong class="tabular-nums"><?php echo $qty; ?> bông</strong>
                        </div>
                        <div class="admin-bar-track">
                            <div class="admin-bar-fill" style="width:<?php echo $widthPct; ?>%;background:<?php echo $barColor; ?>;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- Đơn hàng gần đây và cảnh báo hoa tồn kho thấp -->
<div class="admin-dashboard-grid">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Đơn hàng gần đây</h2>
            <?php if (count($recentOrders) > 0): ?>
                <a class="admin-link" href="index.php?page=orders">Xem tất cả</a>
            <?php endif; ?>
        </div>

        <?php if (count($recentOrders) === 0): ?>
            <div class="admin-empty-inline">
                <p class="admin-muted">Chưa có đơn hàng nào trong hệ thống.</p>
            </div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách đặt</th>
                            <th>Ngày giao</th>
                            <th>Trạng thái</th>
                            <th class="text-right">Tổng tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <?php $statusMeta = getOrderStatusMeta((string)$order['TrangThaiDon']); ?>
                            <tr>
                                <td class="tabular-nums font-medium">
                                    <a class="admin-link" href="index.php?page=orders&amp;view=<?php echo (int)$order['ID_DH']; ?>">
                                        #DH<?php echo str_pad((string)$order['ID_DH'], 4, '0', STR_PAD_LEFT); ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="cell-primary"><?php echo h($order['TenKhach']); ?></div>
                                    <div class="cell-sub tabular-nums"><?php echo h($order['SDTKhach']); ?></div>
                                </td>
                                <td class="tabular-nums"><?php echo h(formatDate((string)$order['NgayGiao'])); ?></td>
                                <td>
                                    <span class="admin-badge <?php echo h($statusMeta['class']); ?>">
                                        <?php echo h($statusMeta['label']); ?>
                                    </span>
                                </td>
                                <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($order['TongTien'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Cảnh báo hoa tồn thấp</h2>
            <?php if (count($lowStockFlowers) > 0): ?>
                <a class="admin-link" href="index.php?page=flowers">Xem kho</a>
            <?php endif; ?>
        </div>

        <?php if (count($lowStockFlowers) === 0): ?>
            <div class="admin-empty-inline">
                <p class="admin-muted">Tất cả nguyên liệu hoa đang ở mức tồn an toàn.</p>
            </div>
        <?php else: ?>
            <ul class="admin-list">
                <?php foreach ($lowStockFlowers as $flower): ?>
                    <?php
                    $qty = (int)$flower['SoLuongTon'];
                    $badgeClass = $qty === 0 ? 'badge-error' : 'badge-warning';
                    $badgeText = $qty === 0 ? 'Hết hàng' : ('Còn ' . $qty . ' bông');
                    ?>
                    <li class="admin-list-row">
                        <div class="admin-list-main">
                            <span class="cell-primary"><?php echo h($flower['TenHoa']); ?></span>
                            <span class="cell-sub"><?php echo h($flower['TenLH']); ?></span>
                        </div>
                        <span class="admin-badge <?php echo $badgeClass; ?> tabular-nums">
                            <?php echo h($badgeText); ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

