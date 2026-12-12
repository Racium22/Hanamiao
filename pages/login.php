<?php
declare(strict_types=1);

/**
 * FILE: pages/login.php
 * Trang đăng nhập thành viên phía Storefront (Lab 10 / TX06).
 */

$oldLogin = $_SESSION['old_login'] ?? [];
unset($_SESSION['old_login']);
$usernameVal = (string)($oldLogin['username'] ?? '');
?>

<section class="panel" style="max-width:520px;margin:0 auto;">
    <div class="section-head">
        <div>
            <h1 class="page-title">Đăng nhập tài khoản</h1>
            <p class="text-muted">Đăng nhập để xem thông tin cá nhân và theo dõi các đơn hoa của bạn.</p>
        </div>
    </div>

    <form action="actions/login_action.php" method="post" class="checkout-form" novalidate>
        <?php echo csrfInput(); ?>

        <div class="form-group">
            <label for="login_username" class="form-label">Tên đăng nhập hoặc Email <span class="required-mark">*</span></label>
            <input
                id="login_username"
                name="username"
                type="text"
                class="input-control"
                placeholder="Nhập tên đăng nhập hoặc email"
                value="<?php echo h($usernameVal); ?>"
                autocomplete="username"
                required
            >
        </div>

        <div class="form-group">
            <label for="login_password" class="form-label">Mật khẩu <span class="required-mark">*</span></label>
            <input
                id="login_password"
                name="password"
                type="password"
                class="input-control"
                placeholder="Nhập mật khẩu"
                autocomplete="current-password"
                required
            >
        </div>

        <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;margin-top:16px;flex-wrap:wrap;">
            <a class="btn btn-outline" href="index.php?page=register">Chưa có tài khoản? Đăng ký</a>
            <button type="submit" class="btn btn-primary">Đăng nhập</button>
        </div>
    </form>
</section>

