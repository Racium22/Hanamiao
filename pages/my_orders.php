<?php
declare(strict_types=1);

/**
 * FILE: pages/my_orders.php
 * Trang "Đơn hàng của tôi" phía khách hàng (theo dõi theo tab trạng thái, sửa thông tin & hủy đơn theo quy tắc ngày đặt).
 */

$currentUser = getCurrentUser();
$idKh = (int)($currentUser['ID_ND'] ?? 0);

$statusTabs = [
    'all' => 'Tất cả',
    'ChoXacNhan' => 'Chờ xác nhận',
    'DangChuanBi' => 'Đã xác nhận',
    'DangGiao' => 'Đang giao',
    'HoanThanh' => 'Hoàn thành',
    'DaHuy' => 'Đã hủy',
];

$activeTab = trim((string)($_GET['status'] ?? 'all'));
if (!isset($statusTabs[$activeTab])) {
    $activeTab = 'all';
}

$editOrderId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$orders = [];
$countsByStatus = ['all' => 0];
$itemsByOrder = [];
$userAddresses = [];

if ($pdo instanceof PDO && $idKh > 0) {
    try {
        $userAddresses = getUserAddresses($pdo, $idKh);

        $cntStmt = $pdo->prepare(
            'SELECT TrangThaiDon, COUNT(*) AS SoLuong
             FROM DonHang
             WHERE ID_KhachHang = ?
             GROUP BY TrangThaiDon'
        );
        $cntStmt->execute([$idKh]);
        foreach ($cntStmt->fetchAll() as $cr) {
            $countsByStatus[(string)$cr['TrangThaiDon']] = (int)$cr['SoLuong'];
            $countsByStatus['all'] += (int)$cr['SoLuong'];
        }

        if ($activeTab === 'all') {
            $ordStmt = $pdo->prepare(
                'SELECT ID_DH, ID_ND, ID_KhachHang, NgayLapDon, NgayDuyet, TenKhach, SDTKhach,
                        DiaChiGiao, NgayGiao, TrangThaiDon, TenNguoiNhan, SDTNguoiNhan, GhiChu, TongTien
                 FROM DonHang
                 WHERE ID_KhachHang = ?
                 ORDER BY NgayLapDon DESC, ID_DH DESC'
            );
            $ordStmt->execute([$idKh]);
        } else {
            $ordStmt = $pdo->prepare(
                'SELECT ID_DH, ID_ND, ID_KhachHang, NgayLapDon, NgayDuyet, TenKhach, SDTKhach,
                        DiaChiGiao, NgayGiao, TrangThaiDon, TenNguoiNhan, SDTNguoiNhan, GhiChu, TongTien
                 FROM DonHang
                 WHERE ID_KhachHang = ? AND TrangThaiDon = ?
                 ORDER BY NgayLapDon DESC, ID_DH DESC'
            );
            $ordStmt->execute([$idKh, $activeTab]);
        }
        $orders = $ordStmt->fetchAll();

        if (count($orders) > 0) {
            $orderIds = array_map(static fn(array $o): int => (int)$o['ID_DH'], $orders);
            $ph = implode(',', array_fill(0, count($orderIds), '?'));
            $dtStmt = $pdo->prepare(
                "SELECT ct.ID_DH, ct.ID_SP, ct.SoLuong, ct.DonGia, ct.ThanhTien, sp.TenSanPham
                 FROM ChiTietDonHang ct
                 INNER JOIN SanPham sp ON sp.ID_SP = ct.ID_SP
                 WHERE ct.ID_DH IN ({$ph})
                 ORDER BY ct.ID_CTDH ASC"
            );
            $dtStmt->execute($orderIds);
            foreach ($dtStmt->fetchAll() as $line) {
                $itemsByOrder[(int)$line['ID_DH']][] = $line;
            }
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao My Orders] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách đơn hàng của bạn.';
    }
}
?>

<section class="content-section">
    <div class="section-header">
        <div>
            <h1 class="page-title">Đơn hàng của tôi</h1>
            <p class="section-subtitle">Theo dõi trạng thái đơn hoa, chỉnh sửa thông tin nhận hàng hoặc hủy đơn theo chính sách tiệm hoa.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn btn-outline" href="index.php?page=profile">Thông tin cá nhân</a>
            <a class="btn btn-outline" href="index.php?page=addresses">Sổ địa chỉ</a>
        </div>
    </div>

    <div class="panel" style="padding:12px 14px;margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;">
        <?php foreach ($statusTabs as $tabKey => $tabLabel): ?>
            <?php $tabCount = (int)($countsByStatus[$tabKey] ?? 0); ?>
            <a
                class="btn <?php echo $activeTab === $tabKey ? 'btn-primary' : 'btn-outline'; ?>"
                style="padding:6px 12px;font-size:13px;"
                href="index.php?page=my_orders<?php echo $tabKey === 'all' ? '' : '&amp;status=' . h($tabKey); ?>"
            >
                <?php echo h($tabLabel); ?>
                <span class="tabular-nums" style="opacity:0.85;">(<?php echo $tabCount; ?>)</span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (count($orders) === 0): ?>
        <div class="panel empty-state">
            <h2 class="empty-title">Chưa có đơn hàng nào ở mục này</h2>
            <p class="text-muted">Các đơn hàng bạn đặt khi đã đăng nhập sẽ được lưu và theo dõi tại đây.</p>
            <a class="btn btn-primary" href="index.php?page=products">Chọn mua hoa ngay</a>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:16px;">
            <?php foreach ($orders as $order): ?>
                <?php
                $idDh = (int)$order['ID_DH'];
                $orderCode = '#DH' . str_pad((string)$idDh, 4, '0', STR_PAD_LEFT);
                $statusMeta = getOrderStatusMeta((string)$order['TrangThaiDon']);
                $statusLabel = $order['TrangThaiDon'] === 'DangChuanBi' ? 'Đã xác nhận / Đang chuẩn bị' : $statusMeta['label'];
                $perm = canCustomerModifyOrder($order);
                $isEditingThis = ($editOrderId === $idDh && $perm['can_edit']);
                $lines = $itemsByOrder[$idDh] ?? [];
                ?>
                <section class="panel order-result-card">
                    <div class="order-result-head">
                        <div>
                            <h2 class="section-title tabular-nums">Đơn hàng <?php echo h($orderCode); ?></h2>
                            <p class="text-xs text-muted tabular-nums">
                                Ngày đặt: <?php echo h(formatDate((string)$order['NgayLapDon'])); ?>
                                <?php if (!empty($order['NgayDuyet'])): ?>
                                    &middot; Duyệt lúc: <?php echo h(formatDate((string)$order['NgayDuyet'])); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="badge <?php echo h($statusMeta['class']); ?>"><?php echo h($statusLabel); ?></span>
                    </div>

                    <?php if ($isEditingThis): ?>
                        <form action="actions/customer_order_action.php" method="post" class="checkout-form" style="margin-top:12px;padding:14px;border:1px solid var(--border);border-radius:var(--radius-md);background:var(--background);">
                            <?php echo csrfInput(); ?>
                            <input type="hidden" name="action" value="update_info">
                            <input type="hidden" name="id_dh" value="<?php echo $idDh; ?>">
                            <input type="hidden" name="return_status" value="<?php echo h($activeTab); ?>">

                            <h3 class="order-meta-title" style="margin-bottom:10px;">Chỉnh sửa thông tin đơn hàng <?php echo h($orderCode); ?></h3>

                            <?php if (count($userAddresses) > 0): ?>
                                <div class="form-field">
                                    <label class="field-label" for="addr_pick_<?php echo $idDh; ?>">Điền nhanh từ Sổ địa chỉ</label>
                                    <select id="addr_pick_<?php echo $idDh; ?>" class="input-control" data-order-addr-picker="<?php echo $idDh; ?>">
                                        <option value="">-- Giữ nguyên hoặc chọn địa chỉ khác --</option>
                                        <?php foreach ($userAddresses as $ua): ?>
                                            <option
                                                value="<?php echo (int)$ua['ID_DC']; ?>"
                                                data-name="<?php echo h($ua['TenNguoiLienHe']); ?>"
                                                data-phone="<?php echo h($ua['SDT']); ?>"
                                                data-address="<?php echo h($ua['DiaChiChiTiet']); ?>"
                                            >
                                                <?php echo h($ua['TenNguoiLienHe'] . ' · ' . $ua['SDT'] . ' · ' . $ua['DiaChiChiTiet']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div class="form-row-2">
                                <div class="form-field">
                                    <label class="field-label">Họ tên người đặt <span class="required-mark">*</span></label>
                                    <input name="ten_khach" type="text" class="input-control" maxlength="120" value="<?php echo h($order['TenKhach']); ?>" required>
                                </div>
                                <div class="form-field">
                                    <label class="field-label">SĐT người đặt <span class="required-mark">*</span></label>
                                    <input name="sdt_khach" type="tel" class="input-control tabular-nums" value="<?php echo h($order['SDTKhach']); ?>" required>
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-field">
                                    <label class="field-label">Họ tên người nhận <span class="required-mark">*</span></label>
                                    <input id="rec_name_<?php echo $idDh; ?>" name="ten_nguoi_nhan" type="text" class="input-control" maxlength="120" value="<?php echo h($order['TenNguoiNhan']); ?>" required>
                                </div>
                                <div class="form-field">
                                    <label class="field-label">SĐT người nhận <span class="required-mark">*</span></label>
                                    <input id="rec_phone_<?php echo $idDh; ?>" name="sdt_nguoi_nhan" type="tel" class="input-control tabular-nums" value="<?php echo h($order['SDTNguoiNhan']); ?>" required>
                                </div>
                            </div>

                            <div class="form-field">
                                <label class="field-label">Địa chỉ giao hoa <span class="required-mark">*</span></label>
                                <input id="rec_addr_<?php echo $idDh; ?>" name="dia_chi_giao" type="text" class="input-control" maxlength="255" value="<?php echo h($order['DiaChiGiao']); ?>" required>
                            </div>

                            <div class="form-row-2">
                                <div class="form-field">
                                    <label class="field-label">Thời gian giao dự kiến <span class="required-mark">*</span></label>
                                    <input name="ngay_giao" type="datetime-local" class="input-control tabular-nums" value="<?php echo h(date('Y-m-d\TH:i', strtotime((string)$order['NgayGiao']))); ?>" required>
                                </div>
                                <div class="form-field">
                                    <label class="field-label">Lời chúc / Ghi chú</label>
                                    <input name="ghi_chu" type="text" class="input-control" maxlength="255" value="<?php echo h($order['GhiChu'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="form-actions">
                                <a class="btn btn-outline" href="index.php?page=my_orders<?php echo $activeTab === 'all' ? '' : '&amp;status=' . h($activeTab); ?>">Hủy bỏ</a>
                                <button type="submit" class="btn btn-primary">Lưu thông tin đơn</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="order-meta-grid">
                            <div class="order-meta-box">
                                <h3 class="order-meta-title">Người đặt</h3>
                                <p class="order-meta-line"><strong><?php echo h($order['TenKhach']); ?></strong></p>
                                <p class="order-meta-line tabular-nums text-muted"><?php echo h($order['SDTKhach']); ?></p>
                            </div>
                            <div class="order-meta-box">
                                <h3 class="order-meta-title">Người nhận &amp; Giao hàng</h3>
                                <p class="order-meta-line">
                                    <strong><?php echo h($order['TenNguoiNhan']); ?></strong>
                                    <span class="text-muted tabular-nums">&middot; <?php echo h($order['SDTNguoiNhan']); ?></span>
                                </p>
                                <p class="order-meta-line"><?php echo h($order['DiaChiGiao']); ?></p>
                                <p class="order-meta-line text-xs text-muted tabular-nums">
                                    Giao dự kiến: <?php echo h(formatDate((string)$order['NgayGiao'])); ?>
                                </p>
                                <?php if (!empty($order['GhiChu'])): ?>
                                    <p class="order-meta-line text-xs text-muted">Ghi chú: <?php echo h($order['GhiChu']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="table-wrap" style="margin-top:12px;">
                        <table class="store-table">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th class="text-right">SL</th>
                                    <th class="text-right">Đơn giá</th>
                                    <th class="text-right">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lines as $ln): ?>
                                    <tr>
                                        <td class="font-medium"><?php echo h($ln['TenSanPham']); ?></td>
                                        <td class="text-right tabular-nums"><?php echo (int)$ln['SoLuong']; ?></td>
                                        <td class="text-right tabular-nums"><?php echo h(formatMoney($ln['DonGia'])); ?></td>
                                        <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($ln['ThanhTien'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-right">Tổng cộng</th>
                                    <th class="text-right tabular-nums order-grand-total"><?php echo h(formatMoney($order['TongTien'])); ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:14px;flex-wrap:wrap;padding-top:12px;border-top:1px solid var(--border);">
                        <span class="text-xs text-muted"><?php echo h($perm['reason']); ?></span>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <?php if ($perm['can_edit'] && !$isEditingThis): ?>
                                <a class="btn btn-outline" href="index.php?page=my_orders<?php echo $activeTab === 'all' ? '' : '&amp;status=' . h($activeTab); ?>&amp;edit=<?php echo $idDh; ?>">
                                    Sửa thông tin
                                </a>
                            <?php endif; ?>
                            <?php if ($perm['can_cancel']): ?>
                                <form action="actions/customer_order_action.php" method="post" style="display:inline;margin:0;" data-confirm="Bạn có chắc chắn muốn hủy đơn hàng <?php echo h($orderCode); ?>?">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="id_dh" value="<?php echo $idDh; ?>">
                                    <input type="hidden" name="return_status" value="<?php echo h($activeTab); ?>">
                                    <button type="submit" class="btn btn-danger">Hủy đặt hàng</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <script>
            (function () {
                document.querySelectorAll('[data-order-addr-picker]').forEach(function (sel) {
                    sel.addEventListener('change', function () {
                        var id = sel.getAttribute('data-order-addr-picker');
                        var opt = sel.options[sel.selectedIndex];
                        if (!opt || !opt.value) return;
                        var fName = document.getElementById('rec_name_' + id);
                        var fPhone = document.getElementById('rec_phone_' + id);
                        var fAddr = document.getElementById('rec_addr_' + id);
                        if (fName) fName.value = opt.getAttribute('data-name') || '';
                        if (fPhone) fPhone.value = opt.getAttribute('data-phone') || '';
                        if (fAddr) fAddr.value = opt.getAttribute('data-address') || '';
                    });
                });
            })();
        </script>
    <?php endif; ?>
</section>

