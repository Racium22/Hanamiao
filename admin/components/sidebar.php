<?php
declare(strict_types=1);

/**
 * FILE: admin/components/sidebar.php
 * Thanh điều hướng bên trái Admin đọc động từ bảng Menu (ViTri = 'admin')
 * và hiển thị Enable / Disable theo quyền RBAC từ CSDL.
 */

$adminIconMap = [
    'dashboard' => 'layout-dashboard',
    'orders' => 'shopping-bag',
    'notifications' => 'bell',
    'reports' => 'bar-chart-3',
    'product_types' => 'folder-tree',
    'products' => 'gift',
    'product_detail' => 'sliders-horizontal',
    'product_bom' => 'layers',
    'product_prices' => 'tag',
    'flower_types' => 'sprout',
    'flowers' => 'flower-2',
    'suppliers' => 'truck',
    'imports' => 'package-plus',
    'wastage' => 'alert-triangle',
    'users' => 'users',
    'permissions' => 'shield-check',
    'menus' => 'list-tree',
    'profile' => 'user',
];

// Đệ quy hiển thị cây menu quản trị theo phân cấp ID_Cha (kèm mảng $seen chống vòng lặp)
$renderAdminMenuItems = static function (
    array $allMenus,
    int $parentId,
    string $currentPage,
    ?PDO $pdo,
    int $unreadNotiCount,
    array $iconMap,
    array $seen = []
) use (&$renderAdminMenuItems): void {
    $children = layMenuCon($allMenus, $parentId);
    if (count($children) === 0) {
        return;
    }

    echo '<ul class="admin-nav-list">';
    foreach ($children as $item) {
        $id = (int)$item['ID'];
        if (isset($seen[$id])) {
            continue;
        }
        $nextSeen = $seen;
        $nextSeen[$id] = true;

        $label = (string)$item['TenMenu'];
        $url = trim((string)($item['url'] ?? ''));
        $pageKey = extractPageKeyFromMenuUrl($url);
        $icon = $iconMap[$pageKey] ?? 'circle-dot';
        $allowed = canOpenMenuNode($allMenus, $item, $pdo);
        $isActive = ($pageKey !== '' && $currentPage === $pageKey);

        echo '<li>';
        if ($url === '') {
            $cls = 'admin-nav-sublabel' . ($allowed ? '' : ' is-disabled');
            echo '<span class="' . $cls . '"' . ($allowed ? '' : ' aria-disabled="true"') . '>' . h($label) . '</span>';
        } elseif ($allowed && isSafeInternalUrl($url)) {
            $activeCls = $isActive ? ' active' : '';
            echo '<a class="admin-nav-link' . $activeCls . '" href="' . h($url) . '">';
            echo '<i data-lucide="' . h($icon) . '" class="admin-nav-icon" aria-hidden="true"></i>';
            echo '<span class="admin-nav-text">' . h($label) . '</span>';
            if ($pageKey === 'notifications' && $unreadNotiCount > 0) {
                echo '<span class="admin-nav-count tabular-nums">' . $unreadNotiCount . '</span>';
            }
            echo '</a>';
        } else {
            // Mục không có quyền hiển thị span mờ, không bấm được
            echo '<span class="admin-nav-link is-disabled" aria-disabled="true" title="Tài khoản chưa được cấp quyền truy cập mục này">';
            echo '<i data-lucide="' . h($icon) . '" class="admin-nav-icon" aria-hidden="true"></i>';
            echo '<span class="admin-nav-text">' . h($label) . '</span>';
            echo '</span>';
        }

        // Hỗ trợ menu con cấp 3+ nếu Admin tạo thêm nhánh con
        $subChildren = layMenuCon($allMenus, $id);
        if (count($subChildren) > 0) {
            echo '<div class="admin-nav-nested">';
            $renderAdminMenuItems($allMenus, $id, $currentPage, $pdo, $unreadNotiCount, $iconMap, $nextSeen);
            echo '</div>';
        }

        echo '</li>';
    }
    echo '</ul>';
};

$rootAdminGroups = layMenuCon($adminMenus ?? [], 0);
?>
<div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Menu quản trị">
    <nav class="admin-nav">
        <?php foreach ($rootAdminGroups as $group): ?>
            <?php
            $gid = (int)$group['ID'];
            $groupAllowed = canOpenMenuNode($adminMenus, $group, $pdo);
            $groupUrl = trim((string)($group['url'] ?? ''));
            ?>
            <div class="admin-nav-group">
                <?php if ($groupUrl === ''): ?>
                    <p class="admin-nav-heading<?php echo $groupAllowed ? '' : ' is-disabled'; ?>"<?php echo $groupAllowed ? '' : ' aria-disabled="true"'; ?>>
                        <?php echo h($group['TenMenu']); ?>
                    </p>
                    <?php $renderAdminMenuItems($adminMenus, $gid, $page, $pdo, (int)($unreadNotiCount ?? 0), $adminIconMap, [$gid => true]); ?>
                <?php else: ?>
                    <?php
                    $gKey = extractPageKeyFromMenuUrl($groupUrl);
                    $gIcon = $adminIconMap[$gKey] ?? 'circle-dot';
                    ?>
                    <ul class="admin-nav-list">
                        <li>
                            <?php if ($groupAllowed && isSafeInternalUrl($groupUrl)): ?>
                                <a class="admin-nav-link<?php echo $page === $gKey ? ' active' : ''; ?>" href="<?php echo h($groupUrl); ?>">
                                    <i data-lucide="<?php echo h($gIcon); ?>" class="admin-nav-icon" aria-hidden="true"></i>
                                    <span class="admin-nav-text"><?php echo h($group['TenMenu']); ?></span>
                                </a>
                            <?php else: ?>
                                <span class="admin-nav-link is-disabled" aria-disabled="true" title="Tài khoản chưa được cấp quyền truy cập mục này">
                                    <i data-lucide="<?php echo h($gIcon); ?>" class="admin-nav-icon" aria-hidden="true"></i>
                                    <span class="admin-nav-text"><?php echo h($group['TenMenu']); ?></span>
                                </span>
                            <?php endif; ?>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-footer">
        <form action="logout.php" method="post">
            <?php echo csrfInput(); ?>
            <button type="submit" class="admin-btn admin-btn-danger admin-btn-block">
                <i data-lucide="log-out" class="admin-btn-icon" aria-hidden="true"></i>
                <span>Đăng xuất</span>
            </button>
        </form>
    </div>
</aside>
<script>
// Giữ nguyên vị trí cuộn của menu trái khi chuyển trang
(function () {
    var sidebar = document.getElementById('adminSidebar');
    if (!sidebar) return;
    var key = 'hanamiao_admin_sidebar_scroll';
    try {
        var saved = parseInt(sessionStorage.getItem(key) || '0', 10);
        if (saved > 0) sidebar.scrollTop = saved;
    } catch (e) {}
    window.addEventListener('pagehide', function () {
        try { sessionStorage.setItem(key, String(sidebar.scrollTop)); } catch (e) {}
    });
})();
</script>
