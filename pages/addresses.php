<?php
declare(strict_types=1);

/**
 * FILE: pages/addresses.php
 * Sổ địa chỉ người dùng theo nghiệp vụ Shopee: thêm/sửa/xóa, nhiều mẫu địa chỉ, 1 địa chỉ mặc định duy nhất.
 */

$currentUser = getCurrentUser();
$idNd = (int)($currentUser['ID_ND'] ?? 0);
$addresses = [];
$editAddress = null;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

if ($pdo instanceof PDO && $idNd > 0) {
    try {
        $addresses = getUserAddresses($pdo, $idNd);
        if ($editId > 0) {
            foreach ($addresses as $addr) {
                if ((int)$addr['ID_DC'] === $editId) {
                    $editAddress = $addr;
                    break;
                }
            }
        }
    } catch (PDOException $exception) {
        error_log('[Hanamiao Addresses] ' . $exception->getMessage());
        $dbError = 'Không thể tải sổ địa chỉ lúc này.';
    }
}
?>

<section class="content-section">
    <div class="section-header">
        <div>
            <h1 class="page-title">Sổ địa chỉ của tôi</h1>
            <p class="section-subtitle">Lưu nhiều mẫu địa chỉ &amp; số điện thoại để tự động điền địa chỉ mặc định khi đặt hoa.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn btn-outline" href="index.php?page=profile">Thông tin cá nhân</a>
            <a class="btn btn-outline" href="index.php?page=my_orders">Đơn hàng của tôi</a>
        </div>
    </div>

    <div class="checkout-grid">
        <section class="panel">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                <h2 class="section-title" style="margin:0;">
                    <?php echo $editAddress ? 'Cập nhật địa chỉ' : 'Thêm địa chỉ mới'; ?>
                </h2>
                <?php if ($editAddress): ?>
                    <a class="link-inline" href="index.php?page=addresses">+ Thêm mới</a>
                <?php endif; ?>
            </div>

            <form action="actions/address_save.php" method="post" class="checkout-form">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id_dc" value="<?php echo (int)($editAddress['ID_DC'] ?? 0); ?>">

                <div class="form-field">
                    <label for="addr_ten" class="field-label">Họ tên liên hệ <span class="required-mark">*</span></label>
                    <input
                        id="addr_ten"
                        name="ten_nguoi_lien_he"
                        type="text"
                        class="input-control"
                        maxlength="120"
                        value="<?php echo h($editAddress['TenNguoiLienHe'] ?? ($currentUser['TenND'] ?? '')); ?>"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="addr_sdt" class="field-label">Số điện thoại <span class="required-mark">*</span></label>
                    <input
                        id="addr_sdt"
                        name="sdt"
                        type="tel"
                        class="input-control tabular-nums"
                        placeholder="Ví dụ: 0987654321"
                        maxlength="20"
                        value="<?php echo h($editAddress['SDT'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="addr_ct" class="field-label">Địa chỉ chi tiết <span class="required-mark">*</span></label>
                    <input
                        id="addr_ct"
                        name="dia_chi_chi_tiet"
                        type="text"
                        class="input-control"
                        placeholder="Số nhà, đường, phường/xã, tỉnh/thành phố"
                        maxlength="255"
                        value="<?php echo h($editAddress['DiaChiChiTiet'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="addr_loai" class="field-label">Loại địa chỉ</label>
                    <?php $selLoai = (string)($editAddress['LoaiDiaChi'] ?? 'NhaRieng'); ?>
                    <select id="addr_loai" name="loai_dia_chi" class="input-control">
                        <option value="NhaRieng"<?php echo $selLoai === 'NhaRieng' ? ' selected' : ''; ?>>Nhà riêng</option>
                        <option value="VanPhong"<?php echo $selLoai === 'VanPhong' ? ' selected' : ''; ?>>Văn phòng</option>
                    </select>
                </div>

                <div class="form-field">
                    <label class="checkbox-inline">
                        <input
                            type="checkbox"
                            name="mac_dinh"
                            value="1"
                            <?php echo ((int)($editAddress['MacDinh'] ?? 0) === 1 || count($addresses) === 0) ? 'checked' : ''; ?>
                        >
                        <span>Đặt làm địa chỉ mặc định</span>
                    </label>
                </div>

                <div class="form-actions">
                    <?php if ($editAddress): ?>
                        <a class="btn btn-outline" href="index.php?page=addresses">Hủy</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">
                        <?php echo $editAddress ? 'Lưu thay đổi' : 'Thêm địa chỉ'; ?>
                    </button>
                </div>
            </form>
        </section>

        <section class="panel">
            <h2 class="section-title" style="margin-bottom:14px;">Danh sách địa chỉ đã lưu (<?php echo count($addresses); ?>)</h2>

            <?php if (count($addresses) === 0): ?>
                <div class="empty-state" style="padding:24px 12px;">
                    <p class="text-muted">Bạn chưa lưu địa chỉ nào. Hãy thêm địa chỉ đầu tiên ở biểu mẫu bên trái.</p>
                </div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <?php foreach ($addresses as $addr): ?>
                        <?php
                        $idDc = (int)$addr['ID_DC'];
                        $isDef = (int)$addr['MacDinh'] === 1;
                        $loaiLabel = $addr['LoaiDiaChi'] === 'VanPhong' ? 'Văn phòng' : 'Nhà riêng';
                        ?>
                        <article style="padding:14px;border:1px solid <?php echo $isDef ? 'var(--primary)' : 'var(--border)'; ?>;border-radius:var(--radius-md);background:var(--surface);">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                                <div>
                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <strong><?php echo h($addr['TenNguoiLienHe']); ?></strong>
                                        <span class="text-muted tabular-nums">&middot; <?php echo h($addr['SDT']); ?></span>
                                        <span class="badge badge-neutral"><?php echo h($loaiLabel); ?></span>
                                        <?php if ($isDef): ?>
                                            <span class="badge badge-success">Mặc định</span>
                                        <?php endif; ?>
                                    </div>
                                    <p style="margin:6px 0 0;color:var(--foreground);"><?php echo h($addr['DiaChiChiTiet']); ?></p>
                                </div>

                                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                    <a class="btn btn-outline" style="padding:4px 10px;font-size:13px;" href="index.php?page=addresses&amp;edit=<?php echo $idDc; ?>">Sửa</a>
                                    <?php if (!$isDef): ?>
                                        <form action="actions/address_save.php" method="post" style="display:inline;margin:0;">
                                            <?php echo csrfInput(); ?>
                                            <input type="hidden" name="action" value="set_default">
                                            <input type="hidden" name="id_dc" value="<?php echo $idDc; ?>">
                                            <button type="submit" class="btn btn-outline" style="padding:4px 10px;font-size:13px;">Đặt mặc định</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!$isDef || count($addresses) === 1): ?>
                                        <form action="actions/address_save.php" method="post" style="display:inline;margin:0;" data-confirm="Bạn có chắc muốn xóa địa chỉ này?">
                                            <?php echo csrfInput(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_dc" value="<?php echo $idDc; ?>">
                                            <button type="submit" class="btn btn-danger" style="padding:4px 10px;font-size:13px;">Xóa</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</section>

