<?php
declare(strict_types=1);

/**
 * FILE: pages/profile.php
 * Trang thông tin cá nhân được bảo vệ bởi Session (Lab 10 / TX06).
 */

$currentUser = getCurrentUser();
$profileRow = null;

if ($pdo instanceof PDO && $currentUser !== null) {
    try {
        $stmt = $pdo->prepare(
            'SELECT nd.ID_ND, nd.TenND, nd.TenDangNhap, nd.Email, nd.MaVaiTro, nd.NgayTao, vt.TenVaiTro
             FROM NguoiDung nd
             INNER JOIN VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
             WHERE nd.ID_ND = ?
             LIMIT 1'
        );
        $stmt->execute([(int)$currentUser['ID_ND']]);
        $profileRow = $stmt->fetch() ?: null;
    } catch (PDOException $exception) {
        error_log('[Hanamiao Storefront Profile] ' . $exception->getMessage());
    }
}
?>

<section class="panel" style="max-width:680px;margin:0 auto;">
    <div class="section-head">
        <div>
            <h1 class="page-title">Thông tin cá nhân</h1>
            <p class="text-muted">Quản lý thông tin tài khoản và bảo mật phiên đăng nhập của bạn.</p>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <a class="btn btn-outline" href="index.php?page=addresses">Sổ địa chỉ</a>
            <a class="btn btn-outline" href="index.php?page=my_orders">Đơn hàng của tôi</a>
            <span class="badge badge-primary"><?php echo h($profileRow['TenVaiTro'] ?? ($currentUser['TenVaiTro'] ?? 'Thành viên')); ?></span>
        </div>
    </div>

    <?php if ($profileRow === null): ?>
        <p class="text-muted">Không tải được thông tin tài khoản.</p>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:20px;padding:14px;border:1px solid var(--border);border-radius:var(--radius-md);background:var(--background);">
            <div>
                <div class="text-muted" style="font-size:12px;">Tên đăng nhập</div>
                <strong><?php echo h($profileRow['TenDangNhap']); ?></strong>
            </div>
            <div>
                <div class="text-muted" style="font-size:12px;">Vai trò</div>
                <strong><?php echo h($profileRow['TenVaiTro']); ?></strong>
            </div>
            <div>
                <div class="text-muted" style="font-size:12px;">Ngày tạo tài khoản</div>
                <strong class="tabular-nums"><?php echo h(formatDate((string)$profileRow['NgayTao'])); ?></strong>
            </div>
        </div>

        <form action="actions/profile_save.php" method="post" class="checkout-form">
            <?php echo csrfInput(); ?>

            <div class="form-group">
                <label for="pf_ten_nd" class="form-label">Họ và tên <span class="required-mark">*</span></label>
                <input id="pf_ten_nd" name="ten_nd" type="text" class="input-control" maxlength="120" value="<?php echo h($profileRow['TenND']); ?>" required>
            </div>

            <div class="form-group">
                <label for="pf_email" class="form-label">Email <span class="required-mark">*</span></label>
                <input id="pf_email" name="email" type="email" class="input-control" maxlength="150" value="<?php echo h($profileRow['Email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="pf_mat_khau_cu" class="form-label">Mật khẩu hiện tại (chỉ nhập khi muốn đổi mật khẩu)</label>
                <input id="pf_mat_khau_cu" name="mat_khau_cu" type="password" class="input-control" autocomplete="current-password">
            </div>

            <div class="form-group">
                <label for="pf_mat_khau_moi" class="form-label">Mật khẩu mới (để trống nếu giữ nguyên)</label>
                <input id="pf_mat_khau_moi" name="mat_khau_moi" type="password" class="input-control" minlength="6" autocomplete="new-password">
            </div>

            <div class="form-group">
                <label for="pf_confirm" class="form-label">Nhập lại mật khẩu mới</label>
                <input id="pf_confirm" name="confirm_password" type="password" class="input-control" minlength="6" autocomplete="new-password">
            </div>

            <div style="display:flex;gap:10px;justify-content:space-between;align-items:center;margin-top:16px;flex-wrap:wrap;">
                <a class="btn btn-outline" href="index.php?page=home">Về trang chủ</a>
                <button type="submit" class="btn btn-primary">Lưu thông tin</button>
            </div>
        </form>
    <?php endif; ?>
</section>

