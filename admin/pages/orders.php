<?php
declare(strict_types=1);

/**
 * FILE: admin/pages/orders.php
 * Quản lý Đơn hàng (DonHang + ChiTietDonHang): lọc trạng thái, tìm kiếm, xem chi tiết & định mức hoa cần dùng.
 */

$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '';
$keyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$isCreate = isset($_GET['create']) && $_GET['create'] === '1';

// Kiểm tra quyền lập/cập nhật đơn hàng trước khi mở biểu mẫu tạo đơn mới
$canOrderUpdate = hasPermission('order.update', $pdo);

if ($isCreate && !$canOrderUpdate) {
    renderForbiddenAndExit('Tài khoản của bạn không có quyền "order.update" để lập đơn hàng.', 'index.php?page=orders');
}

$allowedStatuses = ['', 'ChoXacNhan', 'DangChuanBi', 'DangGiao', 'HoanThanh', 'DaHuy'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$orders = [];
$statusCounts = [
    '' => 0,
    'ChoXacNhan' => 0,
    'DangChuanBi' => 0,
    'DangGiao' => 0,
    'HoanThanh' => 0,
    'DaHuy' => 0,
];
$viewOrder = null;
$viewItems = [];
$viewRequiredFlowers = [];
$sellableProducts = [];
$orderOld = [];
if ($isCreate && isset($_SESSION['admin_order_old']) && is_array($_SESSION['admin_order_old'])) {
    $orderOld = $_SESSION['admin_order_old'];
    unset($_SESSION['admin_order_old']);
}

if ($pdo instanceof PDO) {
    try {
        $countRows = $pdo->query('SELECT TrangThaiDon, COUNT(*) AS cnt FROM DonHang GROUP BY TrangThaiDon')->fetchAll();
        foreach ($countRows as $r) {
            $st = (string)$r['TrangThaiDon'];
            $cnt = (int)$r['cnt'];
            $statusCounts[''] += $cnt;
            if (isset($statusCounts[$st])) {
                $statusCounts[$st] = $cnt;
            }
        }

        $where = [];
        $params = [];
        if ($statusFilter !== '') {
            $where[] = 'dh.TrangThaiDon = ?';
            $params[] = $statusFilter;
        }
        if ($keyword !== '') {
            $digits = preg_replace('/\D+/', '', $keyword);
            $like = '%' . $keyword . '%';
            if ($digits !== '') {
                $where[] = '(dh.ID_DH = ? OR dh.TenKhach LIKE ? OR dh.SDTKhach LIKE ? OR dh.TenNguoiNhan LIKE ?)';
                $params[] = (int)$digits;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            } else {
                $where[] = '(dh.TenKhach LIKE ? OR dh.SDTKhach LIKE ? OR dh.TenNguoiNhan LIKE ?)';
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
        }

        $whereSql = count($where) > 0 ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "SELECT dh.ID_DH, dh.NgayLapDon, dh.TenKhach, dh.SDTKhach, dh.TenNguoiNhan,
                       dh.NgayGiao, dh.TrangThaiDon, dh.TongTien, nd.TenND AS NguoiXuLy
                FROM DonHang dh
                LEFT JOIN NguoiDung nd ON nd.ID_ND = dh.ID_ND
                {$whereSql}
                ORDER BY dh.NgayLapDon DESC, dh.ID_DH DESC
                LIMIT 100";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        if ($viewId > 0) {
            $oStmt = $pdo->prepare(
                'SELECT dh.*, nd.TenND AS NguoiXuLy
                 FROM DonHang dh
                 LEFT JOIN NguoiDung nd ON nd.ID_ND = dh.ID_ND
                 WHERE dh.ID_DH = ?'
            );
            $oStmt->execute([$viewId]);
            $viewOrder = $oStmt->fetch() ?: null;

            if ($viewOrder !== null) {
                $iStmt = $pdo->prepare(
                    'SELECT ct.ID_CTDH, ct.ID_SP, ct.SoLuong, ct.DonGia, ct.ThanhTien,
                            sp.TenSanPham, sp.HinhAnh
                     FROM ChiTietDonHang ct
                     INNER JOIN SanPham sp ON sp.ID_SP = ct.ID_SP
                     WHERE ct.ID_DH = ?
                     ORDER BY ct.ID_CTDH ASC'
                );
                $iStmt->execute([$viewId]);
                $viewItems = $iStmt->fetchAll();

                // Tổng hợp định mức hoa nguyên liệu cần dùng (BOM) cho toàn bộ đơn hàng
                $bStmt = $pdo->prepare(
                    'SELECT h.ID_H, h.TenHoa, h.SoLuongTon, h.TrangThai,
                            SUM(ct.SoLuong * t.SoBong) AS TongBongCan
                     FROM ChiTietDonHang ct
                     INNER JOIN ThanhPhanBo t ON t.ID_SP = ct.ID_SP AND t.TrangThai = 1
                     INNER JOIN Hoa h ON h.ID_H = t.ID_H
                     WHERE ct.ID_DH = ?
                     GROUP BY h.ID_H, h.TenHoa, h.SoLuongTon, h.TrangThai
                     ORDER BY h.TenHoa ASC'
                );
                $bStmt->execute([$viewId]);
                $viewRequiredFlowers = $bStmt->fetchAll();
            }
        }

        // Tải danh sách sản phẩm đang bán kèm giá hiệu lực hiện hành cho form lập đơn
        if ($isCreate) {
            $sellableProducts = $pdo->query(
                'SELECT sp.ID_SP, sp.TenSanPham, sp.HinhAnh,
                        (
                            SELECT g.GiaBan
                            FROM LichSuGia g
                            WHERE g.ID_SP = sp.ID_SP
                              AND g.NgayBatDau <= NOW()
                              AND (g.NgayKetThuc IS NULL OR g.NgayKetThuc > NOW())
                            ORDER BY (g.NgayKetThuc IS NULL) DESC, g.NgayBatDau DESC, g.ID_GB DESC
                            LIMIT 1
                        ) AS GiaBanHienTai
                 FROM SanPham sp
                 WHERE sp.TrangThai = 1
                 HAVING GiaBanHienTai IS NOT NULL AND GiaBanHienTai > 0
                 ORDER BY sp.TenSanPham ASC'
            )->fetchAll();
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Admin Orders] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách đơn hàng.';
    }
}

$statusTabs = [
    '' => 'Tất cả',
    'ChoXacNhan' => 'Chờ xác nhận',
    'DangChuanBi' => 'Đang chuẩn bị',
    'DangGiao' => 'Đang giao',
    'HoanThanh' => 'Hoàn thành',
    'DaHuy' => 'Đã hủy',
];
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-page-title">Quản lý đơn hàng</h1>
        <p class="admin-page-subtitle">Duyệt đơn sẽ tự động kiểm tra và trừ tồn kho hoa theo thành phần bó; hủy đơn đang chuẩn bị sẽ tự hoàn kho.</p>
    </div>
    <div class="admin-page-actions">
        <?php if ($isCreate): ?>
            <a class="admin-btn admin-btn-outline" href="index.php?page=orders">Quay lại danh sách</a>
        <?php else: ?>
            <?php if ($viewOrder !== null): ?>
                <a class="admin-btn admin-btn-outline" href="index.php?page=orders<?php echo $statusFilter !== '' ? '&amp;status=' . h($statusFilter) : ''; ?>">Đóng chi tiết</a>
            <?php endif; ?>
            <?php if ($canOrderUpdate): ?>
                <a class="admin-btn admin-btn-outline" href="index.php?page=orders&amp;create=1">Lập đơn hàng</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($isCreate): ?>
    <section class="admin-card admin-section-gap">
        <div class="admin-card-head">
            <div>
                <h2 class="admin-card-title">Lập đơn hàng mới</h2>
                <p class="cell-sub">Nhân viên tạo đơn cho khách đặt trực tiếp tại cửa hàng hoặc qua điện thoại / tin nhắn.</p>
            </div>
        </div>

        <?php if (count($sellableProducts) === 0): ?>
            <div class="admin-empty-inline">
                <p class="admin-muted">Chưa có sản phẩm nào đang bán và có giá hiện hành để lập đơn.</p>
            </div>
        <?php else: ?>
            <form action="actions/order_create.php" method="post" class="admin-form" id="adminOrderCreateForm">
                <?php echo csrfInput(); ?>

                <div class="admin-order-meta-grid">
                    <div class="admin-order-meta-box">
                        <p class="admin-nav-heading">Thông tin người đặt</p>
                        <div class="admin-field">
                            <label for="ten_khach" class="admin-label">Tên người đặt <span class="required-mark">*</span></label>
                            <input id="ten_khach" name="ten_khach" type="text" class="admin-input" maxlength="120" value="<?php echo h($orderOld['ten_khach'] ?? ''); ?>" required>
                        </div>
                        <div class="admin-field">
                            <label for="sdt_khach" class="admin-label">SĐT người đặt <span class="required-mark">*</span></label>
                            <input id="sdt_khach" name="sdt_khach" type="tel" class="admin-input tabular-nums" maxlength="15" placeholder="09xxxxxxxx" value="<?php echo h($orderOld['sdt_khach'] ?? ''); ?>" required>
                        </div>
                        <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
                            <input type="checkbox" id="copyBuyerToReceiver">
                            <span>Người nhận giống thông tin người đặt</span>
                        </label>
                    </div>

                    <div class="admin-order-meta-box">
                        <p class="admin-nav-heading">Thông tin nhận &amp; giao hoa</p>
                        <div class="admin-form-row">
                            <div class="admin-field">
                                <label for="ten_nguoi_nhan" class="admin-label">Tên người nhận <span class="required-mark">*</span></label>
                                <input id="ten_nguoi_nhan" name="ten_nguoi_nhan" type="text" class="admin-input" maxlength="120" value="<?php echo h($orderOld['ten_nguoi_nhan'] ?? ''); ?>" required>
                            </div>
                            <div class="admin-field">
                                <label for="sdt_nguoi_nhan" class="admin-label">SĐT người nhận <span class="required-mark">*</span></label>
                                <input id="sdt_nguoi_nhan" name="sdt_nguoi_nhan" type="tel" class="admin-input tabular-nums" maxlength="15" placeholder="09xxxxxxxx" value="<?php echo h($orderOld['sdt_nguoi_nhan'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="admin-field">
                            <label for="dia_chi_giao" class="admin-label">Địa chỉ giao hoa <span class="required-mark">*</span></label>
                            <input id="dia_chi_giao" name="dia_chi_giao" type="text" class="admin-input" maxlength="255" value="<?php echo h($orderOld['dia_chi_giao'] ?? ''); ?>" required>
                        </div>
                        <div class="admin-form-row">
                            <div class="admin-field">
                                <label for="ngay_giao" class="admin-label">Thời gian giao <span class="required-mark">*</span></label>
                                <input id="ngay_giao" name="ngay_giao" type="datetime-local" class="admin-input tabular-nums" min="<?php echo h(date('Y-m-d\TH:i')); ?>" value="<?php echo h($orderOld['ngay_giao'] ?? date('Y-m-d\TH:i', time() + 3600)); ?>" required>
                            </div>
                            <div class="admin-field">
                                <label for="ghi_chu" class="admin-label">Ghi chú / Lời chúc</label>
                                <input id="ghi_chu" name="ghi_chu" type="text" class="admin-input" maxlength="255" value="<?php echo h($orderOld['ghi_chu'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="admin-card-head" style="margin-top:8px;">
                    <h3 class="admin-card-title">Sản phẩm trong đơn</h3>
                    <button type="button" class="admin-btn admin-btn-outline admin-btn-sm" id="addOrderItemRow">+ Thêm sản phẩm</button>
                </div>

                <?php
                $sellableProductsPayload = array_map(static function (array $sp): array {
                    return [
                        'id' => (int)$sp['ID_SP'],
                        'name' => (string)$sp['TenSanPham'],
                        'price' => (float)$sp['GiaBanHienTai'],
                        'img' => getImageUrl($sp['HinhAnh'] ?? null, '../'),
                    ];
                }, $sellableProducts);
                ?>
                <div class="admin-table-wrap admin-table-wrap-visible">
                    <table class="admin-table" id="orderCreateItemsTable">
                        <thead>
                            <tr>
                                <th>Sản phẩm hoa</th>
                                <th class="text-center" style="width:116px;">Số lượng</th>
                                <th class="text-right" style="width:136px;">Đơn giá</th>
                                <th class="text-right" style="width:146px;">Thành tiền</th>
                                <th class="text-center" style="width:68px;">Xóa</th>
                            </tr>
                        </thead>
                        <tbody id="orderCreateItemsBody">
                            <tr class="order-item-row">
                                <td>
                                    <div class="admin-order-product-picker">
                                        <img class="admin-thumb-xs js-order-product-thumb" src="" alt="" hidden>
                                        <div class="admin-product-search-wrap js-order-search-box">
                                            <input type="hidden" name="product_ids[]" class="js-order-product-id" value="" data-price="0">
                                            <div class="admin-product-search-field">
                                                <input
                                                    type="text"
                                                    class="admin-input js-order-product-search"
                                                    placeholder="Nhập tên sản phẩm hoa..."
                                                    autocomplete="off"
                                                    required
                                                >
                                                <button type="button" class="admin-product-search-clear js-order-product-clear" title="Xóa để chọn sản phẩm khác" aria-label="Xóa để chọn sản phẩm khác">&times;</button>
                                            </div>
                                            <div class="admin-product-suggest js-order-suggest-list" role="listbox" aria-label="Đề xuất sản phẩm" hidden></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <input type="number" name="quantities[]" min="1" value="1" class="admin-input tabular-nums js-order-qty" required>
                                </td>
                                <td class="text-right tabular-nums js-order-unit-price">0 đ</td>
                                <td class="text-right tabular-nums font-medium js-order-line-total">0 đ</td>
                                <td class="text-center">
                                    <button type="button" class="admin-btn admin-btn-danger admin-btn-sm js-remove-order-row" title="Xóa dòng">&times;</button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-right">Tổng tiền tạm tính</th>
                                <th class="text-right tabular-nums" id="orderCreateGrandTotal">0 đ</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="admin-form-actions" style="margin-top:16px;">
                    <a class="admin-btn admin-btn-outline" href="index.php?page=orders">Hủy</a>
                    <button type="submit" class="admin-btn admin-btn-primary">Lưu &amp; Lập đơn hàng</button>
                </div>
            </form>

            <script>
            // Xử lý form lập đơn: đồng bộ người nhận, tìm chọn sản phẩm, thêm/xóa dòng và tính tổng tiền
            (function () {
                var buyerName = document.getElementById('ten_khach');
                var buyerPhone = document.getElementById('sdt_khach');
                var recName = document.getElementById('ten_nguoi_nhan');
                var recPhone = document.getElementById('sdt_nguoi_nhan');
                var copyCb = document.getElementById('copyBuyerToReceiver');

                function syncReceiver() {
                    if (copyCb && copyCb.checked) {
                        recName.value = buyerName.value;
                        recPhone.value = buyerPhone.value;
                    }
                }
                if (copyCb) {
                    copyCb.addEventListener('change', syncReceiver);
                    buyerName.addEventListener('input', syncReceiver);
                    buyerPhone.addEventListener('input', syncReceiver);
                }

                var productsData = <?php echo json_encode($sellableProductsPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
                var oldItemsData = <?php echo json_encode(is_array($orderOld['items'] ?? null) ? array_values($orderOld['items']) : [], JSON_UNESCAPED_UNICODE); ?>;
                var form = document.getElementById('adminOrderCreateForm');
                var tbody = document.getElementById('orderCreateItemsBody');
                var addBtn = document.getElementById('addOrderItemRow');
                var grandTotalEl = document.getElementById('orderCreateGrandTotal');
                if (!tbody || !addBtn) return;

                var rowTemplate = tbody.querySelector('.order-item-row').cloneNode(true);

                function formatVnd(amount) {
                    return Math.round(amount).toLocaleString('vi-VN') + ' đ';
                }

                function normalizeVi(str) {
                    return (str || '')
                        .toLowerCase()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .replace(/đ/g, 'd');
                }

                function closeAllSuggestLists(exceptList) {
                    tbody.querySelectorAll('.js-order-suggest-list').forEach(function (listEl) {
                        if (listEl !== exceptList) {
                            listEl.hidden = true;
                        }
                    });
                }

                function recalcTotals() {
                    var total = 0;
                    var rows = tbody.querySelectorAll('.order-item-row');
                    rows.forEach(function (row) {
                        var idInput = row.querySelector('.js-order-product-id');
                        var qtyInput = row.querySelector('.js-order-qty');
                        var unitEl = row.querySelector('.js-order-unit-price');
                        var lineEl = row.querySelector('.js-order-line-total');

                        var price = idInput ? (parseFloat(idInput.getAttribute('data-price') || '0') || 0) : 0;
                        var qty = Math.max(0, parseInt(qtyInput.value || '0', 10) || 0);
                        var line = price * qty;
                        total += line;

                        unitEl.textContent = formatVnd(price);
                        lineEl.textContent = formatVnd(line);
                    });
                    if (grandTotalEl) {
                        grandTotalEl.textContent = formatVnd(total);
                    }
                }

                function selectProductForRow(row, product) {
                    var idInput = row.querySelector('.js-order-product-id');
                    var searchInput = row.querySelector('.js-order-product-search');
                    var thumbEl = row.querySelector('.js-order-product-thumb');
                    var listEl = row.querySelector('.js-order-suggest-list');

                    idInput.value = String(product.id);
                    idInput.setAttribute('data-price', String(product.price));
                    searchInput.value = product.name;
                    searchInput.setCustomValidity('');
                    if (thumbEl) {
                        thumbEl.src = product.img;
                        thumbEl.alt = product.name;
                        thumbEl.hidden = false;
                    }
                    if (listEl) {
                        listEl.hidden = true;
                    }
                    recalcTotals();
                }

                function clearProductForRow(row) {
                    var idInput = row.querySelector('.js-order-product-id');
                    var searchInput = row.querySelector('.js-order-product-search');
                    var thumbEl = row.querySelector('.js-order-product-thumb');

                    idInput.value = '';
                    idInput.setAttribute('data-price', '0');
                    searchInput.value = '';
                    searchInput.setCustomValidity('');
                    if (thumbEl) {
                        thumbEl.src = '';
                        thumbEl.alt = '';
                        thumbEl.hidden = true;
                    }
                    recalcTotals();
                }

                function renderSuggestions(row, query) {
                    var listEl = row.querySelector('.js-order-suggest-list');
                    var idInput = row.querySelector('.js-order-product-id');
                    if (!listEl) return;

                    var selectedId = parseInt(idInput.value || '0', 10) || 0;
                    var q = normalizeVi((query || '').trim());
                    var matched = productsData.filter(function (p) {
                        if (q === '') return true;
                        var hay = normalizeVi(p.name + ' ' + p.id);
                        return hay.indexOf(q) !== -1;
                    });

                    listEl.innerHTML = '';
                    if (matched.length === 0) {
                        var emptyDiv = document.createElement('div');
                        emptyDiv.className = 'admin-product-suggest-empty';
                        emptyDiv.textContent = 'Không tìm thấy sản phẩm phù hợp.';
                        listEl.appendChild(emptyDiv);
                    } else {
                        matched.forEach(function (p) {
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'admin-product-suggest-item' + (p.id === selectedId ? ' is-selected' : '');
                            btn.setAttribute('role', 'option');
                            btn.setAttribute('data-product-id', String(p.id));

                            var img = document.createElement('img');
                            img.className = 'admin-thumb-xs';
                            img.src = p.img;
                            img.alt = p.name;

                            var nameSpan = document.createElement('span');
                            nameSpan.className = 'admin-product-suggest-name';
                            nameSpan.textContent = p.name;

                            var priceSpan = document.createElement('span');
                            priceSpan.className = 'admin-product-suggest-price tabular-nums';
                            priceSpan.textContent = formatVnd(p.price);

                            btn.appendChild(img);
                            btn.appendChild(nameSpan);
                            btn.appendChild(priceSpan);

                            btn.addEventListener('click', function () {
                                selectProductForRow(row, p);
                            });
                            listEl.appendChild(btn);
                        });
                    }

                    closeAllSuggestLists(listEl);
                    listEl.hidden = false;
                }

                function bindRowEvents(row) {
                    var searchInput = row.querySelector('.js-order-product-search');
                    var clearBtn = row.querySelector('.js-order-product-clear');
                    var idInput = row.querySelector('.js-order-product-id');
                    var thumbEl = row.querySelector('.js-order-product-thumb');
                    var listEl = row.querySelector('.js-order-suggest-list');

                    if (searchInput) {
                        searchInput.addEventListener('focus', function () {
                            if (idInput.value !== '') {
                                searchInput.select();
                                renderSuggestions(row, '');
                            } else {
                                renderSuggestions(row, searchInput.value);
                            }
                        });

                        searchInput.addEventListener('input', function () {
                            idInput.value = '';
                            idInput.setAttribute('data-price', '0');
                            searchInput.setCustomValidity('');
                            if (thumbEl) {
                                thumbEl.hidden = true;
                            }
                            recalcTotals();
                            renderSuggestions(row, searchInput.value);
                        });

                        searchInput.addEventListener('keydown', function (e) {
                            if (e.key === 'Enter') {
                                var firstBtn = listEl ? listEl.querySelector('.admin-product-suggest-item') : null;
                                if (firstBtn && !listEl.hidden) {
                                    e.preventDefault();
                                    firstBtn.click();
                                }
                            } else if (e.key === 'Escape') {
                                if (listEl) listEl.hidden = true;
                                searchInput.blur();
                            }
                        });
                    }

                    if (clearBtn) {
                        clearBtn.addEventListener('click', function () {
                            clearProductForRow(row);
                            if (searchInput) {
                                searchInput.focus();
                                renderSuggestions(row, '');
                            }
                        });
                    }
                }

                tbody.querySelectorAll('.order-item-row').forEach(bindRowEvents);

                tbody.addEventListener('change', function (e) {
                    if (e.target.classList.contains('js-order-qty')) {
                        recalcTotals();
                    }
                });
                tbody.addEventListener('input', function (e) {
                    if (e.target.classList.contains('js-order-qty')) {
                        recalcTotals();
                    }
                });
                tbody.addEventListener('click', function (e) {
                    if (e.target.classList.contains('js-remove-order-row')) {
                        var rows = tbody.querySelectorAll('.order-item-row');
                        if (rows.length > 1) {
                            e.target.closest('.order-item-row').remove();
                            recalcTotals();
                        }
                    }
                });

                document.addEventListener('click', function (e) {
                    if (!e.target.closest('.js-order-search-box')) {
                        closeAllSuggestLists(null);
                    }
                });

                addBtn.addEventListener('click', function () {
                    var newRow = rowTemplate.cloneNode(true);
                    clearProductForRow(newRow);
                    newRow.querySelector('.js-order-qty').value = '1';
                    newRow.querySelector('.js-order-unit-price').textContent = '0 đ';
                    newRow.querySelector('.js-order-line-total').textContent = '0 đ';
                    tbody.appendChild(newRow);
                    bindRowEvents(newRow);
                    recalcTotals();
                    var newSearch = newRow.querySelector('.js-order-product-search');
                    if (newSearch) newSearch.focus();
                });

                if (form) {
                    form.addEventListener('submit', function (e) {
                        var rows = tbody.querySelectorAll('.order-item-row');
                        for (var i = 0; i < rows.length; i++) {
                            var idInput = rows[i].querySelector('.js-order-product-id');
                            var searchInput = rows[i].querySelector('.js-order-product-search');
                            if (!idInput || parseInt(idInput.value || '0', 10) <= 0) {
                                e.preventDefault();
                                if (searchInput) {
                                    searchInput.setCustomValidity('Vui lòng chọn một sản phẩm từ danh sách đề xuất.');
                                    searchInput.reportValidity();
                                    searchInput.focus();
                                    renderSuggestions(rows[i], searchInput.value);
                                }
                                return;
                            }
                        }
                    });
                }

                // Khôi phục lại danh sách sản phẩm đã chọn nếu biểu mẫu vừa bị trả về do lỗi validation
                if (Array.isArray(oldItemsData) && oldItemsData.length > 0) {
                    var productById = {};
                    productsData.forEach(function (p) {
                        productById[p.id] = p;
                    });
                    var validOldItems = oldItemsData.filter(function (item) {
                        return item && productById[parseInt(item.id_sp || '0', 10)];
                    });
                    if (validOldItems.length > 0) {
                        tbody.innerHTML = '';
                        validOldItems.forEach(function (item) {
                            var row = rowTemplate.cloneNode(true);
                            tbody.appendChild(row);
                            bindRowEvents(row);
                            var qtyInput = row.querySelector('.js-order-qty');
                            if (qtyInput) {
                                qtyInput.value = String(Math.max(1, parseInt(item.qty || '1', 10) || 1));
                            }
                            selectProductForRow(row, productById[parseInt(item.id_sp, 10)]);
                        });
                    }
                }

                recalcTotals();
            })();
            </script>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($viewOrder !== null): ?>
    <?php
    $stCode = (string)$viewOrder['TrangThaiDon'];
    $stMeta = getOrderStatusMeta($stCode);
    $orderCode = '#DH' . str_pad((string)$viewOrder['ID_DH'], 4, '0', STR_PAD_LEFT);
    ?>
    <section class="admin-card admin-section-gap">
        <div class="admin-card-head">
            <div>
                <h2 class="admin-card-title tabular-nums">Chi tiết đơn hàng <?php echo h($orderCode); ?></h2>
                <p class="cell-sub tabular-nums">
                    Lập lúc: <?php echo h(formatDate((string)$viewOrder['NgayLapDon'])); ?>
                    &middot; NV lập / duyệt đơn: <strong><?php echo h($viewOrder['NguoiXuLy'] ?? 'Chưa duyệt'); ?></strong>
                </p>
            </div>
            <span class="admin-badge <?php echo h($stMeta['class']); ?>"><?php echo h($stMeta['label']); ?></span>
        </div>

        <div class="admin-order-meta-grid">
            <div class="admin-order-meta-box">
                <p class="admin-nav-heading">Người đặt hàng</p>
                <div class="cell-primary"><?php echo h($viewOrder['TenKhach']); ?></div>
                <div class="cell-sub tabular-nums"><?php echo h($viewOrder['SDTKhach']); ?></div>
            </div>
            <div class="admin-order-meta-box">
                <p class="admin-nav-heading">Người nhận &amp; Giao hoa</p>
                <div class="cell-primary"><?php echo h($viewOrder['TenNguoiNhan']); ?> &middot; <span class="tabular-nums"><?php echo h($viewOrder['SDTNguoiNhan']); ?></span></div>
                <div class="cell-sub"><?php echo h($viewOrder['DiaChiGiao']); ?></div>
                <div class="cell-sub tabular-nums">Giao dự kiến: <strong><?php echo h(formatDate((string)$viewOrder['NgayGiao'])); ?></strong></div>
                <?php if (!empty($viewOrder['GhiChu'])): ?>
                    <div class="cell-sub">Ghi chú / Thiệp: <?php echo h($viewOrder['GhiChu']); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-table-wrap admin-section-gap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th class="text-right">Số lượng</th>
                        <th class="text-right">Đơn giá</th>
                        <th class="text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($viewItems as $line): ?>
                        <tr>
                            <td>
                                <div class="admin-item-cell">
                                    <img class="admin-thumb-sm" src="<?php echo h(getImageUrl($line['HinhAnh'], '../')); ?>" alt="<?php echo h($line['TenSanPham']); ?>">
                                    <span class="cell-primary"><?php echo h($line['TenSanPham']); ?></span>
                                </div>
                            </td>
                            <td class="text-right tabular-nums"><?php echo (int)$line['SoLuong']; ?></td>
                            <td class="text-right tabular-nums"><?php echo h(formatMoney($line['DonGia'])); ?></td>
                            <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($line['ThanhTien'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-right">Tổng tiền đơn hàng</th>
                        <th class="text-right tabular-nums"><?php echo h(formatMoney($viewOrder['TongTien'])); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php if (count($viewRequiredFlowers) > 0): ?>
            <?php
            $missingFlowers = [];
            if ($stCode === 'ChoXacNhan') {
                foreach ($viewRequiredFlowers as $rfCheck) {
                    $needCheck = (int)$rfCheck['TongBongCan'];
                    $tonCheck = (int)$rfCheck['TrangThai'] === 1 ? (int)$rfCheck['SoLuongTon'] : 0;
                    if ($tonCheck < $needCheck) {
                        $missingFlowers[] = $rfCheck['TenHoa'] . ' (thiếu ' . ($needCheck - $tonCheck) . ' bông)';
                    }
                }
            }
            ?>
            <?php if (count($missingFlowers) > 0): ?>
                <div class="admin-alert admin-alert-warning admin-section-gap" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                    <span><strong>Đơn đặt trước — cần nhập thêm hoa trước khi duyệt:</strong> <?php echo h(implode(', ', $missingFlowers)); ?>.</span>
                    <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=imports">Tạo phiếu nhập kho</a>
                </div>
            <?php endif; ?>
            <div class="admin-info-note admin-section-gap">
                <strong>Định mức nguyên liệu hoa cho đơn này:</strong>
                <ul class="admin-bom-inline-list">
                    <?php foreach ($viewRequiredFlowers as $rf): ?>
                        <?php
                        $need = (int)$rf['TongBongCan'];
                        $ton = (int)$rf['SoLuongTon'];
                        $enough = ((int)$rf['TrangThai'] === 1 && $ton >= $need);
                        ?>
                        <li>
                            <span><?php echo h($rf['TenHoa']); ?>: cần <strong class="tabular-nums"><?php echo $need; ?> bông</strong></span>
                            <span class="admin-badge <?php echo ($stCode !== 'ChoXacNhan' || $enough) ? 'badge-neutral' : 'badge-error'; ?> tabular-nums">
                                Tồn hiện tại: <?php echo $ton; ?> bông
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="admin-form-footer-bar">
            <span class="cell-sub">
                <?php if ($stCode === 'ChoXacNhan'): ?>
                    Xác nhận chuẩn bị sẽ trừ trực tiếp số bông theo định mức vào kho hoa tươi.
                <?php elseif ($stCode === 'DangChuanBi'): ?>
                    Đã trừ kho hoa. Nếu hủy đơn ở bước này, hệ thống sẽ hoàn trả toàn bộ số bông vào kho.
                <?php elseif ($stCode === 'DangGiao'): ?>
                    Đơn hàng đang trên đường giao đến người nhận.
                <?php else: ?>
                    Đơn hàng đã ở trạng thái kết thúc, không thể thay đổi thêm.
                <?php endif; ?>
            </span>

            <div class="admin-row-actions">
                <?php if ($stCode === 'ChoXacNhan'): ?>
                    <form action="actions/order_status_save.php" method="post" data-confirm="Hủy đơn hàng <?php echo h($orderCode); ?>?">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="id_dh" value="<?php echo (int)$viewOrder['ID_DH']; ?>">
                        <input type="hidden" name="next_status" value="DaHuy">
                        <button type="submit" class="admin-btn admin-btn-danger">Hủy đơn</button>
                    </form>
                    <form action="actions/order_status_save.php" method="post">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="id_dh" value="<?php echo (int)$viewOrder['ID_DH']; ?>">
                        <input type="hidden" name="next_status" value="DangChuanBi">
                        <button type="submit" class="admin-btn admin-btn-primary">Xác nhận &amp; Trừ kho</button>
                    </form>
                <?php elseif ($stCode === 'DangChuanBi'): ?>
                    <form action="actions/order_status_save.php" method="post" data-confirm="Hủy đơn đang chuẩn bị và hoàn trả hoa về kho?">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="id_dh" value="<?php echo (int)$viewOrder['ID_DH']; ?>">
                        <input type="hidden" name="next_status" value="DaHuy">
                        <button type="submit" class="admin-btn admin-btn-danger">Hủy đơn &amp; Hoàn kho</button>
                    </form>
                    <form action="actions/order_status_save.php" method="post">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="id_dh" value="<?php echo (int)$viewOrder['ID_DH']; ?>">
                        <input type="hidden" name="next_status" value="DangGiao">
                        <button type="submit" class="admin-btn admin-btn-primary">Chuyển sang Đang giao</button>
                    </form>
                <?php elseif ($stCode === 'DangGiao'): ?>
                    <form action="actions/order_status_save.php" method="post">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="id_dh" value="<?php echo (int)$viewOrder['ID_DH']; ?>">
                        <input type="hidden" name="next_status" value="HoanThanh">
                        <button type="submit" class="admin-btn admin-btn-primary">Đánh dấu Hoàn thành</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="admin-card">
    <div class="admin-toolbar">
        <div class="admin-tab-bar" role="tablist" aria-label="Lọc theo trạng thái đơn hàng">
            <?php foreach ($statusTabs as $key => $label): ?>
                <?php
                $href = 'index.php?page=orders' . ($key !== '' ? '&status=' . urlencode($key) : '') . ($keyword !== '' ? '&q=' . urlencode($keyword) : '');
                $isActive = ($statusFilter === $key);
                ?>
                <a class="admin-tab<?php echo $isActive ? ' active' : ''; ?>" href="<?php echo h($href); ?>">
                    <span><?php echo h($label); ?></span>
                    <span class="admin-tab-count tabular-nums"><?php echo $statusCounts[$key] ?? 0; ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <form class="admin-search-inline" action="index.php" method="get">
            <input type="hidden" name="page" value="orders">
            <?php if ($statusFilter !== ''): ?>
                <input type="hidden" name="status" value="<?php echo h($statusFilter); ?>">
            <?php endif; ?>
            <input
                type="search"
                name="q"
                class="admin-input"
                placeholder="Tìm mã đơn, tên khách, SĐT..."
                value="<?php echo h($keyword); ?>"
            >
            <button type="submit" class="admin-btn admin-btn-outline">Tìm</button>
        </form>
    </div>

    <?php if (count($orders) === 0): ?>
        <div class="admin-empty-inline">
            <p class="admin-muted">Không có đơn hàng nào khớp bộ lọc hiện tại.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách đặt</th>
                        <th>Người nhận &amp; Ngày giao</th>
                        <th>Trạng thái</th>
                        <th class="text-right">Tổng tiền</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <?php
                        $oid = (int)$o['ID_DH'];
                        $meta = getOrderStatusMeta((string)$o['TrangThaiDon']);
                        ?>
                        <tr>
                            <td>
                                <div class="cell-primary tabular-nums">#DH<?php echo str_pad((string)$oid, 4, '0', STR_PAD_LEFT); ?></div>
                                <div class="cell-sub tabular-nums"><?php echo h(formatDate((string)$o['NgayLapDon'], 'd/m/Y H:i')); ?></div>
                            </td>
                            <td>
                                <div class="cell-primary"><?php echo h($o['TenKhach']); ?></div>
                                <div class="cell-sub tabular-nums"><?php echo h($o['SDTKhach']); ?></div>
                            </td>
                            <td>
                                <div class="cell-primary"><?php echo h($o['TenNguoiNhan']); ?></div>
                                <div class="cell-sub tabular-nums">Giao: <?php echo h(formatDate((string)$o['NgayGiao'], 'd/m/Y H:i')); ?></div>
                            </td>
                            <td>
                                <span class="admin-badge <?php echo h($meta['class']); ?>">
                                    <?php echo h($meta['label']); ?>
                                </span>
                                <?php if (!empty($o['NguoiXuLy'])): ?>
                                    <div class="cell-sub">NV: <?php echo h($o['NguoiXuLy']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-right tabular-nums font-medium"><?php echo h(formatMoney($o['TongTien'])); ?></td>
                            <td class="text-right">
                                <a class="admin-btn admin-btn-outline admin-btn-sm" href="index.php?page=orders&amp;view=<?php echo $oid; ?><?php echo $statusFilter !== '' ? '&amp;status=' . h($statusFilter) : ''; ?>">
                                    Chi tiết
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

