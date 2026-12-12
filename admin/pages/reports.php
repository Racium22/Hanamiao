<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/reports.php
 * Báo cáo & Thống kê doanh thu, đơn hàng, nhập kho và hao hụt hoa tươi.
 * Bảo vệ bằng quyền RBAC `order.report` (đáp ứng yêu cầu TX07).
 */

requirePermission('order.report', $pdo, 'index.php?page=dashboard');

$fromDate = trim((string)($_GET['tu_ngay'] ?? date('Y-m-01', strtotime('-1 month'))));
$toDate = trim((string)($_GET['den_ngay'] ?? date('Y-m-d')));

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
            <label for="tu_ngay" class="admin-label">Từ ngày</label>
            <input id="tu_ngay" name="tu_ngay" type="date" class="admin-input" value="<?php echo h($fromDate); ?>">
        </div>
        <div class="admin-field" style="margin:0;">
            <label for="den_ngay" class="admin-label">Đến ngày</label>
            <input id="den_ngay" name="den_ngay" type="date" class="admin-input" value="<?php echo h($toDate); ?>">
        </div>
        <button type="submit" class="admin-btn admin-btn-primary">Lọc thống kê</button>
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

