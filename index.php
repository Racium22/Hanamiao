<?php
declare(strict_types=1);

/**
 * FILE: index.php
 * Nhiệm vụ: Bộ định tuyến trung tâm (Front-Controller) của khu vực Storefront Hanamiao.
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/permission.php';
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/functions/menu_functions.php';
require_once __DIR__ . '/functions/business_functions.php';

initSession();

// Whitelist các trang hợp lệ phía Storefront (chống LFI / Path Traversal)
$pages = [
    'home' => 'pages/home.php',
    'products' => 'pages/products.php',
    'product_detail' => 'pages/product_detail.php',
    'cart' => 'pages/cart.php',
    'checkout' => 'pages/checkout.php',
    'order_lookup' => 'pages/order_lookup.php',
    'login' => 'pages/login.php',
    'register' => 'pages/register.php',
    'profile' => 'pages/profile.php',
    'addresses' => 'pages/addresses.php',
    'my_orders' => 'pages/my_orders.php',
];

$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !isset($pages[$page])) {
    http_response_code(404);
    $page = 'not_found';
}

// Bảo vệ các trang cá nhân trước khi xuất HTML (Lab 10 / TX06 / Phase 6)
if (in_array($page, ['profile', 'addresses', 'my_orders'], true) && !isLoggedIn()) {
    setFlash('error', 'Vui lòng đăng nhập để sử dụng chức năng này.');
    header('Location: index.php?page=login');
    exit;
}
if (($page === 'login' || $page === 'register') && isLoggedIn()) {
    header('Location: index.php?page=profile');
    exit;
}

$pageTitles = [
    'home' => 'Trang chủ',
    'products' => 'Sản phẩm hoa',
    'product_detail' => 'Chi tiết sản phẩm',
    'cart' => 'Giỏ hàng',
    'checkout' => 'Đặt hàng',
    'order_lookup' => 'Tra cứu đơn hàng',
    'login' => 'Đăng nhập',
    'register' => 'Đăng ký tài khoản',
    'profile' => 'Thông tin cá nhân',
    'addresses' => 'Sổ địa chỉ',
    'my_orders' => 'Đơn hàng của tôi',
    'not_found' => 'Không tìm thấy trang',
];
$pageTitle = ($pageTitles[$page] ?? 'Trang chủ') . ' — Tiệm hoa Hanamiao';

$pdo = null;
$dbError = '';
$menus = [];
$productTypes = [];

try {
    $pdo = getConnection();
    $menus = getAllMenus($pdo, 'storefront', true);
    $productTypes = getActiveProductTypes($pdo);
} catch (PDOException $exception) {
    error_log('[Hanamiao Storefront DB] ' . $exception->getMessage());
    $dbError = 'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra MySQL và cấu hình trong config/database.php.';
}

$currentQuery = $_SERVER['QUERY_STRING'] ?? '';
$currentQuery = $currentQuery !== '' ? '?' . $currentQuery : '?page=home';
$flash = getFlash();

require __DIR__ . '/components/header.php';
?>

<div class="site-container">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?php echo h($flash['type']); ?>" role="status">
            <?php echo h($flash['message']); ?>
        </div>
    <?php endif; ?>

    <?php if ($dbError !== ''): ?>
        <div class="alert alert-error" role="alert">
            <?php echo h($dbError); ?>
        </div>
    <?php endif; ?>

    <?php
    $showMissingAddressNotice = false;
    if ($pdo instanceof PDO && isLoggedIn() && !in_array($page, ['addresses', 'login', 'register'], true)) {
        try {
            $uNow = getCurrentUser();
            if ($uNow !== null && !hasUserAddress($pdo, (int)$uNow['ID_ND'])) {
                $showMissingAddressNotice = true;
            }
        } catch (PDOException $e) {
            // Bỏ qua nếu chưa có bảng
        }
    }
    ?>
    <?php if ($showMissingAddressNotice): ?>
        <div class="alert alert-warning" role="status" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;">
            <span>Tài khoản của bạn chưa cập nhật <strong>số điện thoại và địa chỉ giao hàng</strong>. Hãy bổ sung để tự động điền khi đặt hoa.</span>
            <a class="btn btn-outline" style="padding:4px 12px;font-size:13px;background:#fff;" href="index.php?page=addresses">Cập nhật ngay</a>
        </div>
    <?php endif; ?>

    <?php $showRightSidebar = in_array($page, ['home', 'products'], true); ?>
    <div class="store-layout<?php echo $showRightSidebar ? '' : ' store-layout-wide'; ?>">
        <aside class="sidebar-left" aria-label="Danh mục cửa hàng">
            <?php require __DIR__ . '/components/left.php'; ?>
        </aside>

        <main class="main-content">
            <?php if ($page === 'not_found'): ?>
                <section class="panel empty-state">
                    <h1 class="page-title">404 — Không tìm thấy trang</h1>
                    <p class="text-muted">Đường dẫn bạn truy cập không tồn tại hoặc đã thay đổi.</p>
                    <a class="btn btn-primary" href="index.php?page=home">Về trang chủ</a>
                </section>
            <?php else: ?>
                <?php
                $targetFile = __DIR__ . '/' . $pages[$page];
                if (is_file($targetFile)) {
                    require $targetFile;
                } else {
                    ?>
                    <section class="panel empty-state">
                        <h1 class="page-title"><?php echo h($pageTitles[$page] ?? 'Đang phát triển'); ?></h1>
                        <p class="text-muted">Màn hình này đang được cập nhật.</p>
                        <a class="btn btn-outline" href="index.php?page=home">Quay lại trang chủ</a>
                    </section>
                    <?php
                }
                ?>
            <?php endif; ?>
        </main>

        <?php if ($showRightSidebar): ?>
            <aside class="sidebar-right" aria-label="Thông tin hỗ trợ">
                <?php require __DIR__ . '/components/right.php'; ?>
            </aside>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/components/footer.php'; ?>

