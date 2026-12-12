<?php
declare(strict_types=1);

/**
 * FILE: pages/register.php
 * Trang đăng ký tài khoản khách hàng thành viên (Storefront).
 */

$oldReg = $_SESSION['old_register'] ?? [];
unset($_SESSION['old_register']);
?>

<section class="panel" style="max-width:560px;margin:0 auto;">
    <div class="section-head">
        <div>
            <h1 class="page-title">Đăng ký tài khoản thành viên</h1>
            <p class="text-muted">Tạo tài khoản khách hàng Hanamiao để quản lý thông tin cá nhân nhanh chóng.</p>
        </div>
    </div>

    <form action="actions/register_action.php" method="post" class="checkout-form" novalidate>
        <?php echo csrfInput(); ?>

        <div class="form-group">
            <label for="reg_ten_nd" class="form-label">Họ và tên <span class="required-mark">*</span></label>
            <input id="reg_ten_nd" name="ten_nd" type="text" class="input-control" maxlength="120" value="<?php echo h($oldReg['ten_nd'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="reg_ten_dang_nhap" class="form-label">Tên đăng nhập <span class="required-mark">*</span></label>
            <input id="reg_ten_dang_nhap" name="ten_dang_nhap" type="text" class="input-control" maxlength="60" value="<?php echo h($oldReg['ten_dang_nhap'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="reg_email" class="form-label">Email <span class="required-mark">*</span></label>
            <input id="reg_email" name="email" type="email" class="input-control" maxlength="150" value="<?php echo h($oldReg['email'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="reg_mat_khau" class="form-label">Mật khẩu (tối thiểu 6 ký tự) <span class="required-mark">*</span></label>
            <input id="reg_mat_khau" name="mat_khau" type="password" class="input-control" minlength="6" required>
        </div>

        <div class="form-group">
            <label for="reg_confirm" class="form-label">Nhập lại mật khẩu <span class="required-mark">*</span></label>
            <input id="reg_confirm" name="confirm_password" type="password" class="input-control" minlength="6" required>
        </div>

        <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;margin-top:16px;flex-wrap:wrap;">
            <a class="btn btn-outline" href="index.php?page=login">Đã có tài khoản? Đăng nhập</a>
            <button type="submit" class="btn btn-primary">Đăng ký</button>
        </div>
    </form>
</section>

