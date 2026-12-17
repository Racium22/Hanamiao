<?php
declare(strict_types=1);
/**
 * FILE: components/header.php
 * Header Storefront phong cách FlowerCorner giữ nguyên bảng màu Hanamiao:
 * - Top bar liên hệ & tài khoản
 * - Main bar: Logo Hanamiao, Tìm kiếm, Chuông thông báo khách hàng, Giỏ hàng
 * - Thanh Menu ngang đa cấp dropdown đọc động từ bảng Menu (MySQL)
 */
$cartCount = getCartCount();
$rootMenus = layMenuCon($menus, 0);
$searchKeyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$loggedInUser = getCurrentUser();

$customerNoti = ['items' => [], 'count' => 0];
if ($pdo instanceof PDO && $loggedInUser !== null) {
    try {
        $customerNoti = getCustomerNotifications($pdo, (int)$loggedInUser['ID_ND']);
    } catch (PDOException $e) {
        $customerNoti = ['items' => [], 'count' => 0];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle ?? 'Tiệm hoa Hanamiao'); ?></title>
    <link rel="stylesheet" href="css/fonts.css">
    <link rel="stylesheet" href="css/tokens.css">
    <link rel="stylesheet" href="css/style.css?v=19">
</head>
<body>
<div class="site-shell">
    <header class="site-header">
        <div class="header-utility">
            <div class="site-container header-utility-inner">
                <div class="utility-left">
                    <span>Hotline: <strong class="tabular-nums">0909 123 456</strong></span>
                    <span class="utility-sep" aria-hidden="true">|</span>
                    <span>Phường Hiệp Hoà, Quảng Ninh</span>
                </div>
                <div class="utility-right">
                    <a href="index.php?page=order_lookup">Tra cứu đơn hàng</a>
                    <?php if ($loggedInUser !== null): ?>
                        <?php if (isAdminLoggedIn()): ?>
                            <span class="utility-sep" aria-hidden="true">|</span>
                            <a href="admin/index.php">Quản trị</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="utility-sep" aria-hidden="true">|</span>
                        <a href="index.php?page=login">Đăng nhập</a>
                        <span class="utility-sep" aria-hidden="true">|</span>
                        <a href="index.php?page=register">Đăng ký</a>
                        <span class="utility-sep" aria-hidden="true">|</span>
                        <a href="admin/index.php">Quản trị</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="header-top">
            <div class="site-container header-top-inner">
                <a class="brand" href="index.php?page=home">
                    <span class="brand-mark" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4.5 11.5L6 4.5l4.2 3.2a6.8 6.8 0 0 1 3.6 0L18 4.5l1.5 7a6.5 6.5 0 0 1-15 0Z"/>
                            <circle cx="12" cy="12.8" r="1.4" fill="currentColor" stroke="none"/>
                            <circle cx="12" cy="10.2" r="1.2" fill="currentColor" stroke="none"/>
                            <circle cx="12" cy="15.4" r="1.2" fill="currentColor" stroke="none"/>
                            <circle cx="9.4" cy="12.8" r="1.2" fill="currentColor" stroke="none"/>
                            <circle cx="14.6" cy="12.8" r="1.2" fill="currentColor" stroke="none"/>
                        </svg>
                    </span>
                    <span class="brand-text">
                        <strong>Hanamiao</strong>
                        <small>Tiệm hoa tươi mỗi ngày</small>
                    </span>
                </a>

                <form class="header-search" action="index.php" method="get" role="search">
                    <input type="hidden" name="page" value="products">
                    <label class="sr-only" for="header-search-input">Tìm kiếm bó hoa</label>
                    <input
                        id="header-search-input"
                        type="search"
                        name="q"
                        class="input-control"
                        placeholder="Tìm bó hoa, giỏ hoa, dịp tặng..."
                        value="<?php echo h($searchKeyword); ?>"
                    >
                    <button type="submit" class="btn btn-primary btn-search-submit">Tìm kiếm</button>
                </form>

                <div class="header-actions">
                    <?php if ($loggedInUser !== null): ?>
                        <div class="noti-wrapper" data-noti-wrapper>
                            <button
                                type="button"
                                class="btn btn-outline btn-icon-pill"
                                data-noti-toggle
                                aria-label="Thông báo"
                                aria-expanded="false"
                                title="Thông báo của bạn"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path>
                                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>
                                </svg>
                                <?php if ($customerNoti['count'] > 0): ?>
                                    <span class="count-pill count-pill-alert tabular-nums"><?php echo (int)$customerNoti['count']; ?></span>
                                <?php endif; ?>
                            </button>
                            <div class="noti-dropdown" data-noti-menu hidden>
                                <div class="noti-dropdown-head">
                                    <strong>Thông báo của bạn</strong>
                                    <a href="index.php?page=my_orders">Xem đơn mua</a>
                                </div>
                                <?php if (count($customerNoti['items']) === 0): ?>
                                    <div class="noti-empty">Hiện chưa có thông báo mới.</div>
                                <?php else: ?>
                                    <ul class="noti-list">
                                        <?php foreach ($customerNoti['items'] as $nItem): ?>
                                            <li class="noti-item noti-item-<?php echo h($nItem['type']); ?>">
                                                <a href="<?php echo h($nItem['url']); ?>">
                                                    <div class="noti-item-title"><?php echo h($nItem['title']); ?></div>
                                                    <div class="noti-item-msg"><?php echo h($nItem['message']); ?></div>
                                                    <div class="noti-item-time tabular-nums"><?php echo h($nItem['time']); ?></div>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <a class="btn btn-outline btn-cart-icon" href="index.php?page=cart" data-header-cart aria-label="Giỏ hàng" title="Giỏ hàng">
                        <svg class="cart-svg-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="8" cy="21" r="1"></circle>
                            <circle cx="19" cy="21" r="1"></circle>
                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                        </svg>
                        <span class="cart-btn-label">Giỏ hàng</span>
                        <span class="count-pill tabular-nums" data-header-cart-count><?php echo $cartCount; ?></span>
                    </a>

                    <?php if ($loggedInUser !== null): ?>
                        <div class="user-menu-wrapper" tabindex="0">
                            <span class="btn btn-ghost btn-user-chip user-menu-trigger" aria-haspopup="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                <span><?php echo h($loggedInUser['TenND']); ?></span>
                                <span class="nav-caret" aria-hidden="true">&#9662;</span>
                            </span>
                            <div class="user-dropdown" role="menu">
                                <a class="user-dropdown-link<?php echo $page === 'profile' ? ' is-active' : ''; ?>" href="index.php?page=profile" role="menuitem">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <span>Thông tin cá nhân</span>
                                </a>
                                <a class="user-dropdown-link<?php echo $page === 'addresses' ? ' is-active' : ''; ?>" href="index.php?page=addresses" role="menuitem">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <span>Sổ địa chỉ</span>
                                </a>
                                <a class="user-dropdown-link<?php echo $page === 'my_orders' ? ' is-active' : ''; ?>" href="index.php?page=my_orders" role="menuitem">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 16h6"></path>
                                        <path d="M19 13v6"></path>
                                        <path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14"></path>
                                        <path d="m7.5 4.27 9 5.15"></path>
                                        <polyline points="3.29 7 12 12 20.71 7"></polyline>
                                        <line x1="12" x2="12" y1="22" y2="12"></line>
                                    </svg>
                                    <span>Đơn hàng của tôi</span>
                                </a>
                                <?php if (isAdminLoggedIn()): ?>
                                    <a class="user-dropdown-link" href="admin/index.php" role="menuitem">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect width="7" height="9" x="3" y="3" rx="1"></rect>
                                            <rect width="7" height="5" x="14" y="3" rx="1"></rect>
                                            <rect width="7" height="9" x="14" y="12" rx="1"></rect>
                                            <rect width="7" height="5" x="3" y="16" rx="1"></rect>
                                        </svg>
                                        <span>Trang quản trị</span>
                                    </a>
                                <?php endif; ?>
                                <div class="user-dropdown-divider" role="separator"></div>
                                <form action="actions/logout_action.php" method="post" class="user-dropdown-logout-form">
                                    <?php echo csrfInput(); ?>
                                    <button type="submit" class="user-dropdown-link user-dropdown-danger" role="menuitem">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                            <polyline points="16 17 21 12 16 7"></polyline>
                                            <line x1="21" x2="9" y1="12" y2="12"></line>
                                        </svg>
                                        <span>Đăng xuất</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <nav class="site-navbar" aria-label="Điều hướng chính">
            <div class="site-container">
                <ul class="nav-list">
                    <?php if (count($rootMenus) === 0): ?>
                        <li class="nav-item"><a class="nav-link active" href="index.php?page=home">Trang chủ</a></li>
                        <li class="nav-item"><a class="nav-link" href="index.php?page=products">Sản phẩm hoa</a></li>
                    <?php else: ?>
                        <?php foreach ($rootMenus as $item): ?>
                            <?php
                            $idMenu = (int)($item['ID'] ?? 0);
                            $subMenus = $idMenu > 0 ? layMenuCon($menus, $idMenu) : [];
                            $hasChildren = count($subMenus) > 0;
                            $url = trim((string)($item['url'] ?? ''));
                            $isSafe = isSafeInternalUrl($url);
                            $currentLsp = isset($_GET['lsp']) ? (int)$_GET['lsp'] : 0;
                            $currentTag = isset($_GET['tag']) && is_string($_GET['tag']) ? trim($_GET['tag']) : '';
                            $currentSort = isset($_GET['sort']) && is_string($_GET['sort']) ? trim($_GET['sort']) : '';
                            $currentLh = isset($_GET['lh']) ? (int)$_GET['lh'] : 0;
                            $currentHoa = isset($_GET['hoa']) ? (int)$_GET['hoa'] : 0;
                            $isActive = false;
                            if ($isSafe) {
                                $parsed = [];
                                $qStr = (string)(parse_url($url, PHP_URL_QUERY) ?? '');
                                parse_str($qStr, $parsed);
                                $menuPage = (string)($parsed['page'] ?? '');
                                $menuLsp = isset($parsed['lsp']) ? (int)$parsed['lsp'] : 0;
                                $menuTag = isset($parsed['tag']) && is_string($parsed['tag']) ? trim($parsed['tag']) : '';
                                $menuSort = isset($parsed['sort']) && is_string($parsed['sort']) ? trim($parsed['sort']) : '';
                                if ($menuPage === $page) {
                                    if ($menuPage === 'products') {
                                        if ($menuTag !== '') {
                                            $isActive = ($menuTag === $currentTag);
                                        } elseif ($menuSort !== '') {
                                            $isActive = ($menuSort === $currentSort);
                                        } elseif ($menuLsp > 0) {
                                            $isActive = ($menuLsp === $currentLsp);
                                        } else {
                                            $isActive = ($currentTag === '' && $currentSort !== 'newest' && $currentLh === 0 && $currentHoa === 0);
                                        }
                                    } else {
                                        $isActive = true;
                                    }
                                }
                            }
                            ?>
                            <li class="nav-item<?php echo $hasChildren ? ' has-dropdown' : ''; ?>">
                                <?php if ($isSafe): ?>
                                    <a class="nav-link<?php echo $isActive ? ' active' : ''; ?>" href="<?php echo h($url); ?>">
                                        <span><?php echo h($item['TenMenu']); ?></span>
                                        <?php if ($hasChildren): ?>
                                            <span class="nav-caret" aria-hidden="true">&#9662;</span>
                                        <?php endif; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="nav-link nav-link-static">
                                        <span><?php echo h($item['TenMenu']); ?></span>
                                        <?php if ($hasChildren): ?>
                                            <span class="nav-caret" aria-hidden="true">&#9662;</span>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($hasChildren): ?>
                                    <ul class="nav-dropdown">
                                        <?php foreach ($subMenus as $sub): ?>
                                            <?php
                                            $subUrl = trim((string)($sub['url'] ?? ''));
                                            $subSafe = isSafeInternalUrl($subUrl);
                                            ?>
                                            <li>
                                                <?php if ($subSafe): ?>
                                                    <a class="nav-dropdown-link" href="<?php echo h($subUrl); ?>">
                                                        <?php echo h($sub['TenMenu']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="nav-dropdown-link is-static"><?php echo h($sub['TenMenu']); ?></span>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>
