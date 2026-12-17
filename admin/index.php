<?php
declare(strict_types=1);

/**
 * FILE: admin/index.php
 * Bộ định tuyến trung tâm khu vực Quản trị Hanamiao:
 * - Độc lập giao diện, bảo vệ đăng nhập
 * - Kiểm tra quyền động RBAC 5 bảng từ CSDL (VaiTroQuyen), trả HTTP 403 nếu trái quyền
 * - Đọc menu Sidebar động từ bảng Menu (Enable/Disable theo vai trò)
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/permission.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/menu_functions.php';
require_once __DIR__ . '/../functions/menu_access.php';
require_once __DIR__ . '/../functions/business_functions.php';

requireAdminLogin('login.php');

$currentAdmin = getCurrentAdmin();

// Đánh dấu đã đọc khi mở thông báo từ panel chuông trên Header
if (isset($_GET['read_noti']) && is_string($_GET['read_noti'])) {
    $notiKey = trim($_GET['read_noti']);
    if ($notiKey !== '' && preg_match('/^[a-z0-9_]+$/i', $notiKey)) {
        if (!isset($_SESSION['admin_read_notis']) || !is_array($_SESSION['admin_read_notis'])) {
            $_SESSION['admin_read_notis'] = [];
        }
        if (!in_array($notiKey, $_SESSION['admin_read_notis'], true)) {
            $_SESSION['admin_read_notis'][] = $notiKey;
        }
    }
}

// Whitelist các trang quản trị kèm mã quyền RBAC tương ứng (thay cho mảng vai trò tĩnh)
$adminPages = [
    'dashboard' => ['file' => 'pages/dashboard.php', 'title' => 'Tổng quan', 'permission' => 'dashboard.view'],
    'profile' => ['file' => 'pages/profile.php', 'title' => 'Thông tin cá nhân', 'permission' => null],
    'notifications' => ['file' => 'pages/notifications.php', 'title' => 'Trung tâm thông báo', 'permission' => 'notification.view'],
    'orders' => ['file' => 'pages/orders.php', 'title' => 'Quản lý đơn hàng', 'permission' => 'order.view'],
    'reports' => ['file' => 'pages/reports.php', 'title' => 'Báo cáo & Thống kê', 'permission' => 'order.report'],
    'product_types' => ['file' => 'pages/product_types.php', 'title' => 'Loại sản phẩm', 'permission' => 'product.view'],
    'products' => ['file' => 'pages/products.php', 'title' => 'Sản phẩm hoa', 'permission' => 'product.view'],
    'product_detail' => ['file' => 'pages/product_detail.php', 'title' => 'Chi tiết sản phẩm', 'permission' => 'product.view'],
    'tags' => ['file' => 'pages/tags.php', 'title' => 'Thẻ dịp lễ', 'permission' => 'product.view'],
    'product_bom' => ['file' => 'pages/product_bom.php', 'title' => 'Thành phần bó hoa', 'permission' => 'bom.manage'],
    'product_prices' => ['file' => 'pages/product_prices.php', 'title' => 'Lịch sử giá bán', 'permission' => 'price.manage'],
    'flower_types' => ['file' => 'pages/flower_types.php', 'title' => 'Loại hoa nguyên liệu', 'permission' => 'flower.view'],
    'flowers' => ['file' => 'pages/flowers.php', 'title' => 'Kho hoa tươi', 'permission' => 'flower.view'],
    'suppliers' => ['file' => 'pages/suppliers.php', 'title' => 'Nhà cung cấp', 'permission' => 'supplier.manage'],
    'imports' => ['file' => 'pages/imports.php', 'title' => 'Phiếu nhập kho', 'permission' => 'import.manage'],
    'wastage' => ['file' => 'pages/wastage.php', 'title' => 'Ghi nhận hao hụt', 'permission' => 'wastage.manage'],
    'menus' => ['file' => 'pages/menus.php', 'title' => 'Quản lý menu đa cấp', 'permission' => 'menu.manage'],
    'users' => ['file' => 'pages/users.php', 'title' => 'Quản lý người dùng', 'permission' => 'user.manage'],
    'permissions' => ['file' => 'pages/permissions.php', 'title' => 'Phân quyền vai trò', 'permission' => 'permission.manage'],
];

$pdo = null;
$dbError = '';
$adminNotifications = [];
$unreadNotiCount = 0;
$adminMenus = [];

$readNotiKeys = isset($_SESSION['admin_read_notis']) && is_array($_SESSION['admin_read_notis'])
    ? $_SESSION['admin_read_notis']
    : [];

try {
    $pdo = getConnection();
    // Nạp quyền của vai trò hiện tại trực tiếp từ CSDL (VaiTroQuyen) ở mỗi request
    loadRolePermissions($pdo);
    $adminMenus = getAllMenus($pdo, 'admin', true);

    if (hasPermission('notification.view', $pdo)) {
        $adminNotifications = getAdminNotifications($pdo, $readNotiKeys);
        foreach ($adminNotifications as $n) {
            if (!$n['is_read']) {
                $unreadNotiCount++;
            }
        }
    }
} catch (PDOException $exception) {
    error_log('[Hanamiao Admin DB] ' . $exception->getMessage());
    $dbError = 'Không thể kết nối cơ sở dữ liệu hanamiao_db.';
}

$page = $_GET['page'] ?? 'dashboard';
$requiredPermission = null;

if (!is_string($page) || !isset($adminPages[$page])) {
    http_response_code(404);
    $page = 'not_found';
} else {
    $requiredPermission = $adminPages[$page]['permission'];

    // Kiểm tra quyền chi tiết theo tham số thao tác con (?edit=...) TRƯỚC khi xuất HTML để trả đúng HTTP 403
    $editParam = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
    if ($editParam > 0) {
        if ($page === 'products' || $page === 'product_types' || $page === 'tags') {
            $requiredPermission = 'product.update';
        } elseif ($page === 'flowers' || $page === 'flower_types') {
            $requiredPermission = 'flower.update';
        }
    }

    if ($requiredPermission !== null && !hasPermission((string)$requiredPermission, $pdo)) {
        http_response_code(403);
        $page = 'forbidden';
    }
}

$pageTitle = $page === 'not_found'
    ? 'Không tìm thấy trang'
    : ($page === 'forbidden' ? 'Không có quyền truy cập' : $adminPages[$page]['title']);

$flash = getFlash();

require __DIR__ . '/components/header.php';
?>
<div class="admin-workspace">
    <?php require __DIR__ . '/components/sidebar.php'; ?>

    <main class="admin-main" id="adminMain">
        <?php if ($flash !== null): ?>
            <div
                id="adminSwalFlash"
                data-swal-type="<?php echo h($flash['type']); ?>"
                data-swal-msg="<?php echo h($flash['message']); ?>"
                hidden
            ></div>
            <noscript>
                <div class="admin-alert admin-alert-<?php echo h($flash['type']); ?>">
                    <?php echo h($flash['message']); ?>
                </div>
            </noscript>
        <?php endif; ?>

        <?php if ($dbError !== ''): ?>
            <div class="admin-alert admin-alert-error" role="alert">
                <?php echo h($dbError); ?>
            </div>
        <?php endif; ?>

        <?php if ($page === 'not_found'): ?>
            <section class="admin-card admin-empty">
                <h1 class="admin-page-title">404 — Không tìm thấy chức năng</h1>
                <p class="admin-muted">Đường dẫn quản trị không tồn tại trong hệ thống.</p>
                <a class="admin-btn admin-btn-outline" href="index.php?page=dashboard">Về tổng quan</a>
            </section>
        <?php elseif ($page === 'forbidden'): ?>
            <section class="admin-card admin-empty">
                <h1 class="admin-page-title">403 — Không có quyền truy cập</h1>
                <p class="admin-muted">
                    Tài khoản vai trò <strong><?php echo h($currentAdmin['TenVaiTro'] ?? getCurrentRoleCode()); ?></strong>
                    chưa được cấp quyền <code><?php echo h((string)$requiredPermission); ?></code> để mở màn hình này.
                </p>
                <a class="admin-btn admin-btn-outline" href="index.php?page=dashboard">Về tổng quan</a>
            </section>
        <?php else: ?>
            <?php
            $targetFile = __DIR__ . '/' . $adminPages[$page]['file'];
            if (is_file($targetFile)) {
                require $targetFile;
            } else {
                ?>
                <section class="admin-card admin-empty">
                    <h1 class="admin-page-title"><?php echo h($pageTitle); ?></h1>
                    <p class="admin-muted">Phân hệ này đang được cập nhật.</p>
                    <a class="admin-btn admin-btn-outline" href="index.php?page=dashboard">Quay lại tổng quan</a>
                </section>
                <?php
            }
            ?>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/components/footer.php'; ?>
