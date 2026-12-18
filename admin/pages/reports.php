<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/reports.php
 * Báo cáo & Thống kê doanh thu, đơn hàng, nhập kho và hao hụt hoa tươi.
 * Yêu cầu quyền RBAC `order.report`.
 */

requirePermission('order.report', $pdo, 'index.php?page=dashboard');

// Xác định khoảng thời gian lọc theo ngày, tháng, quý hoặc năm

$filterType = trim((string)($_GET['loai'] ?? 'khoangngay'));
if (!in_array($filterType, ['khoangngay', 'thang', 'quy', 'nam'], true)) {
    $filterType = 'khoangngay';
}
$selMonth = max(1, min(12, (int)($_GET['thang'] ?? date('n'))));
$selQuarter = max(1, min(4, (int)($_GET['quy'] ?? (int)ceil((int)date('n') / 3))));
$selYear = max(2020, min(2035, (int)($_GET['nam'] ?? date('Y'))));

if ($filterType === 'thang') {
    $fromDate = sprintf('%04d-%02d-01', $selYear, $selMonth);
    $toDate = date('Y-m-t', strtotime($fromDate));
} elseif ($filterType === 'quy') {
    $startMonth = ($selQuarter - 1) * 3 + 1;
    $endMonth = $startMonth + 2;
    $fromDate = sprintf('%04d-%02d-01', $selYear, $startMonth);
    $toDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $selYear, $endMonth)));
} elseif ($filterType === 'nam') {
    $fromDate = sprintf('%04d-01-01', $selYear);
    $toDate = sprintf('%04d-12-31', $selYear);
} else {
    $fromDate = trim((string)($_GET['tu_ngay'] ?? date('Y-m-01', strtotime('-1 month'))));
    $toDate = trim((string)($_GET['den_ngay'] ?? date('Y-m-d')));
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $fromDate = date('Y-m-01', strtotime('-1 month'));
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $toDate = date('Y-m-d');
}
if ($fromDate > $toDate) {
    $tmp = $fromDate;
    $fromDate = $toDate;
    $toDate = $tmp;
}

$fromDt = $fromDate . ' 00:00:00';
$toDt = $toDate . ' 23:59:59';

$summary = [
    'revenue' => 0.0,
    'total_orders' => 0,
    'completed_orders' => 0,
    'import_cost' => 0.0,
    'wastage_stems' => 0,
];
$ordersByStatus = [];
$topProducts = [];
$flowerFlow = [];

if ($pdo instanceof PDO) {
    try {
        // Tổng hợp đơn hàng theo trạng thái, chi phí nhập kho, hao hụt và top sản phẩm bán chạy trong kỳ
        $ordStmt = $pdo->prepare(
            'SELECT TrangThaiDon, COUNT(*) AS SoDon, COALESCE(SUM(TongTien), 0) AS TongGiaTri
             FROM DonHang
             WHERE NgayLapDon BETWEEN ? AND ?
             GROUP BY TrangThaiDon
             ORDER BY SoDon DESC'
        );
        $ordStmt->execute([$fromDt, $toDt]);
        $ordersByStatus = $ordStmt->fetchAll();

        foreach ($ordersByStatus as $row) {
            $summary['total_orders'] += (int)$row['SoDon'];
            if ($row['TrangThaiDon'] === 'HoanThanh') {
                $summary['completed_orders'] = (int)$row['SoDon'];
                $summary['revenue'] = (float)$row['TongGiaTri'];
            }
        }

        $impStmt = $pdo->prepare(
            'SELECT COALESCE(SUM(ct.ThanhTien), 0)
             FROM ChiTietPhieuNhap ct
             INNER JOIN PhieuNhap pn ON pn.ID_PN = ct.ID_PN
             WHERE pn.NgayLapPhieu BETWEEN ? AND ?'
        );
        $impStmt->execute([$fromDt, $toDt]);
        $summary['import_cost'] = (float)$impStmt->fetchColumn();

        $wasStmt = $pdo->prepare(
            'SELECT COALESCE(SUM(ct.SoLuong), 0)
             FROM ChiTietHaoHut ct
             INNER JOIN HaoHut hh ON hh.ID_HH = ct.ID_HH
             WHERE hh.NgayGhiNhan BETWEEN ? AND ?'
        );
        $wasStmt->execute([$fromDt, $toDt]);
        $summary['wastage_stems'] = (int)$wasStmt->fetchColumn();

        $topStmt = $pdo->prepare(
            "SELECT sp.ID_SP, sp.TenSanPham, lsp.TenLoaiSanPham,
                    SUM(ct.SoLuong) AS TongSoLuong,
                    SUM(ct.ThanhTien) AS TongDoanhThu
             FROM ChiTietDonHang ct
             INNER JOIN DonHang dh ON dh.ID_DH = ct.ID_DH
             INNER JOIN SanPham sp ON sp.ID_SP = ct.ID_SP
             INNER JOIN LoaiSanPham lsp ON lsp.ID_LSP = sp.ID_LSP
             WHERE dh.NgayLapDon BETWEEN ? AND ?
               AND dh.TrangThaiDon <> 'DaHuy'
             GROUP BY sp.ID_SP, sp.TenSanPham, lsp.TenLoaiSanPham
             ORDER BY TongSoLuong DESC, TongDoanhThu DESC
             LIMIT 10"
        );
        $topStmt->execute([$fromDt, $toDt]);
        $topProducts = $topStmt->fetchAll();

        $flStmt = $pdo->prepare(
            'SELECT h.ID_H, h.TenHoa, h.SoLuongTon,
                    COALESCE((
                        SELECT SUM(ctpn.SoLuong)
                        FROM ChiTietPhieuNhap ctpn
                        INNER JOIN PhieuNhap pn ON pn.ID_PN = ctpn.ID_PN
                        WHERE ctpn.ID_H = h.ID_H AND pn.NgayLapPhieu BETWEEN ? AND ?
                    ), 0) AS TongNhap,
                    COALESCE((
                        SELECT SUM(cthh.SoLuong)
                        FROM ChiTietHaoHut cthh
                        INNER JOIN HaoHut hh ON hh.ID_HH = cthh.ID_HH
                        WHERE cthh.ID_H = h.ID_H AND hh.NgayGhiNhan BETWEEN ? AND ?
                    ), 0) AS TongHaoHut
             FROM Hoa h
             ORDER BY TongNhap DESC, TongHaoHut DESC, h.SoLuongTon ASC'
        );
        $flStmt->execute([$fromDt, $toDt, $fromDt, $toDt]);
        $flowerFlow = $flStmt->fetchAll();
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Reports] ' . $exception->getMessage());
        $dbError = 'Không thể tải dữ liệu báo cáo thống kê.';
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Báo cáo &amp; Thống kê</h1>
        <p class="admin-page-subtitle">Tổng hợp doanh thu đơn hàng, chi phí nhập kho và hao hụt hoa tươi theo khoảng thời gian.</p>
    </div>
</div>

<section class="admin-card" style="margin-bottom:16px;">
    <form method="get" action="index.php" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <input type="hidden" name="page" value="reports">
        <div class="admin-field" style="margin:0;">
            <label for="loai_tk" class="admin-label">Loại thống kê</label>
            <select id="loai_tk" name="loai" class="admin-input" onchange="this.form.submit()">
                <option value="khoangngay"<?php echo $filterType === 'khoangngay' ? ' selected' : ''; ?>>Theo khoảng ngày</option>
                <option value="thang"<?php echo $filterType === 'thang' ? ' selected' : ''; ?>>Theo tháng</option>
                <option value="quy"<?php echo $filterType === 'quy' ? ' selected' : ''; ?>>Theo quý</option>
                <option value="nam"<?php echo $filterType === 'nam' ? ' selected' : ''; ?>>Theo năm</option>
            </select>
        </div>

        <?php if ($filterType === 'thang'): ?>
            <div class="admin-field" style="margin:0;">
                <label for="tk_thang" class="admin-label">Tháng</label>
                <select id="tk_thang" name="thang" class="admin-input">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>"<?php echo $selMonth === $m ? ' selected' : ''; ?>>Tháng <?php echo $m; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="admin-field" style="margin:0;">
                <label for="tk_nam" class="admin-label">Năm</label>
                <select id="tk_nam" name="nam" class="admin-input">
                    <?php for ($y = (int)date('Y') - 2; $y <= (int)date('Y') + 1; $y++): ?>
                        <option value="<?php echo $y; ?>"<?php echo $selYear === $y ? ' selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        <?php elseif ($filterType === 'quy'): ?>
            <div class="admin-field" style="margin:0;">
                <label for="tk_quy" class="admin-label">Quý</label>
                <select id="tk_quy" name="quy" class="admin-input">
                    <?php for ($q = 1; $q <= 4; $q++): ?>
                        <option value="<?php echo $q; ?>"<?php echo $selQuarter === $q ? ' selected' : ''; ?>>Quý <?php echo $q; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="admin-field" style="margin:0;">
                <label for="tk_nam_q" class="admin-label">Năm</label>
                <select id="tk_nam_q" name="nam" class="admin-input">
                    <?php for ($y = (int)date('Y') - 2; $y <= (int)date('Y') + 1; $y++): ?>
                        <option value="<?php echo $y; ?>"<?php echo $selYear === $y ? ' selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        <?php elseif ($filterType === 'nam'): ?>
            <div class="admin-field" style="margin:0;">
                <label for="tk_nam_y" class="admin-label">Năm</label>
                <select id="tk_nam_y" name="nam" class="admin-input">
                    <?php for ($y = (int)date('Y') - 2; $y <= (int)date('Y') + 1; $y++): ?>
                        <option value="<?php echo $y; ?>"<?php echo $selYear === $y ? ' selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        <?php else: ?>
            <div class="admin-field" style="margin:0;">
                <label for="tu_ngay" class="admin-label">Từ ngày</label>
                <input id="tu_ngay" name="tu_ngay" type="date" class="admin-input" value="<?php echo h($fromDate); ?>">
            </div>
            <div class="admin-field" style="margin:0;">
                <label for="den_ngay" class="admin-label">Đến ngày</label>
                <input id="den_ngay" name="den_ngay" type="date" class="admin-input" value="<?php echo h($toDate); ?>">
            </div>
        <?php endif; ?>
        <button type="submit" class="admin-btn admin-btn-primary">Thống kê</button>
    </form>
</section>

<section class="admin-kpi-grid" style="margin-bottom:16px;">
    <article class="admin-kpi-card">
        <span class="admin-kpi-label">Doanh thu hoàn thành</span>
        <strong class="admin-kpi-value tabular-nums"><?php echo h(formatMoney($summary['revenue'])); ?></strong>
        <span class="admin-kpi-note"><?php echo (int)$summary['completed_orders']; ?> đơn hoàn thành</span>
    </article>
    <article class="admin-kpi-card">
        <span class="admin-kpi-label">Tổng đơn hàng</span>
        <strong class="admin-kpi-value tabular-nums"><?php echo (int)$summary['total_orders']; ?></strong>
        <span class="admin-kpi-note">Trong khoảng ngày đã chọn</span>
    </article>
    <article class="admin-kpi-card">
        <span class="admin-kpi-label">Chi phí nhập hoa</span>
        <strong class="admin-kpi-value tabular-nums"><?php echo h(formatMoney($summary['import_cost'])); ?></strong>
        <span class="admin-kpi-note">Tổng từ Phiếu nhập kho</span>
    </article>
    <article class="admin-kpi-card">
        <span class="admin-kpi-label">Hoa hao hụt</span>
        <strong class="admin-kpi-value tabular-nums"><?php echo (int)$summary['wastage_stems']; ?> bông</strong>
        <span class="admin-kpi-note">Tổng ghi nhận hỏng / héo</span>
    </article>
</section>

<?php
$rptColors = [
    'ChoXacNhan' => '#d97706',
    'DangChuanBi' => '#7a2e4d',
    'DangGiao' => '#2563eb',
    'HoanThanh' => '#007a55',
    'DaHuy' => '#c70036',
];
$maxProdRev = 1.0;
foreach ($topProducts as $tpRow) {
    $maxProdRev = max($maxProdRev, (float)$tpRow['TongDoanhThu']);
}
?>
<div class="admin-chart-grid" style="margin-bottom:16px;">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Biểu đồ cơ cấu đơn hàng</h2>
            <span class="cell-sub tabular-nums"><?php echo h($fromDate); ?> &rarr; <?php echo h($toDate); ?></span>
        </div>
        <?php if ($summary['total_orders'] === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Không có đơn hàng trong giai đoạn đã chọn.</p></div>
        <?php else: ?>
            <div class="admin-donut-wrap">
                <svg class="admin-donut-svg" viewBox="0 0 120 120" width="136" height="136" role="img" aria-label="Biểu đồ cơ cấu đơn hàng">
                    <circle cx="60" cy="60" r="44" fill="none" stroke="#f0f0f3" stroke-width="18"></circle>
                    <?php
                    $circ = 2 * M_PI * 44;
                    $offset = 0.0;
                    foreach ($ordersByStatus as $st):
                        $cnt = (int)$st['SoDon'];
                        $dash = ($cnt / $summary['total_orders']) * $circ;
                        $color = $rptColors[(string)$st['TrangThaiDon']] ?? '#7a2e4d';
                    ?>
                        <circle
                            cx="60" cy="60" r="44" fill="none"
                            stroke="<?php echo h($color); ?>" stroke-width="18"
                            stroke-dasharray="<?php echo number_format($dash, 2, '.', ''); ?> <?php echo number_format($circ, 2, '.', ''); ?>"
                            stroke-dashoffset="<?php echo number_format(-$offset, 2, '.', ''); ?>"
                            transform="rotate(-90 60 60)"
                        ></circle>
                    <?php
                        $offset += $dash;
                    endforeach;
                    ?>
                    <text x="60" y="57" text-anchor="middle" font-size="18" font-weight="700" fill="#2c2c2c"><?php echo (int)$summary['total_orders']; ?></text>
                    <text x="60" y="72" text-anchor="middle" font-size="10" fill="#707070">Đơn hàng</text>
                </svg>
                <ul class="admin-chart-legend">
                    <?php foreach ($ordersByStatus as $st): ?>
                        <?php
                        $stCode = (string)$st['TrangThaiDon'];
                        $stMeta = getOrderStatusMeta($stCode);
                        $cnt = (int)$st['SoDon'];
                        $pct = round(($cnt / $summary['total_orders']) * 100);
                        $color = $rptColors[$stCode] ?? '#7a2e4d';
                        ?>
                        <li>
                            <span class="legend-dot" style="background:<?php echo h($color); ?>;"></span>
                            <span class="legend-label"><?php echo h($stMeta['label']); ?></span>
                            <strong class="legend-val tabular-nums"><?php echo $cnt; ?> (<?php echo $pct; ?>%)</strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Biểu đồ doanh thu Top sản phẩm</h2>
        </div>
        <?php if (count($topProducts) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có dữ liệu doanh thu sản phẩm trong kỳ.</p></div>
        <?php else: ?>
            <div class="admin-bar-list">
                <?php foreach (array_slice($topProducts, 0, 5) as $tp): ?>
                    <?php
                    $rev = (float)$tp['TongDoanhThu'];
                    $wPct = max(6, (int)round(($rev / $maxProdRev) * 100));
                    ?>
                    <div class="admin-bar-item">
                        <div class="admin-bar-head">
                            <span><?php echo h($tp['TenSanPham']); ?></span>
                            <strong class="tabular-nums"><?php echo h(formatMoney($rev)); ?></strong>
                        </div>
                        <div class="admin-bar-track">
                            <div class="admin-bar-fill" style="width:<?php echo $wPct; ?>%;background:#7a2e4d;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="admin-split-grid">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Đơn hàng theo trạng thái</h2>
        </div>
        <?php if (count($ordersByStatus) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Không có đơn hàng trong giai đoạn này.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Trạng thái</th>
                            <th class="text-right">Số đơn</th>
                            <th class="text-right">Tổng giá trị</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ordersByStatus as $st): ?>
                            <?php $meta = getOrderStatusMeta((string)$st['TrangThaiDon']); ?>
                            <tr>
                                <td><span class="admin-badge <?php echo h($meta['class']); ?>"><?php echo h($meta['label']); ?></span></td>
                                <td class="text-right tabular-nums"><?php echo (int)$st['SoDon']; ?></td>
                                <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($st['TongGiaTri'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <h2 class="admin-card-title">Top sản phẩm bán chạy</h2>
        </div>
        <?php if (count($topProducts) === 0): ?>
            <div class="admin-empty-inline"><p class="admin-muted">Chưa có dữ liệu bán hàng trong giai đoạn này.</p></div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-right">Số lượng</th>
                            <th class="text-right">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topProducts as $tp): ?>
                            <tr>
                                <td>
                                    <div class="cell-primary"><?php echo h($tp['TenSanPham']); ?></div>
                                    <div class="cell-sub"><?php echo h($tp['TenLoaiSanPham']); ?></div>
                                </td>
                                <td class="text-right tabular-nums"><?php echo (int)$tp['TongSoLuong']; ?></td>
                                <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($tp['TongDoanhThu'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="admin-card" style="margin-top:16px;">
    <div class="admin-card-head">
        <h2 class="admin-card-title">Biến động nhập kho &amp; hao hụt hoa tươi</h2>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Hoa nguyên liệu</th>
                    <th class="text-right">Nhập trong kỳ</th>
                    <th class="text-right">Hao hụt trong kỳ</th>
                    <th class="text-right">Tồn kho hiện tại</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($flowerFlow as $fl): ?>
                    <tr>
                        <td class="cell-primary"><?php echo h($fl['TenHoa']); ?></td>
                        <td class="text-right tabular-nums">+<?php echo (int)$fl['TongNhap']; ?> bông</td>
                        <td class="text-right tabular-nums">-<?php echo (int)$fl['TongHaoHut']; ?> bông</td>
                        <td class="text-right tabular-nums font-medium"><?php echo (int)$fl['SoLuongTon']; ?> bông</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

