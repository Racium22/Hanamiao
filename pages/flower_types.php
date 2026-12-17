<?php
declare(strict_types=1);

/**
 * FILE: pages/flower_types.php
 * Trang "Hoa theo loại" với bộ lọc sidebar:
 * - Sắp xếp theo giá (Mặc định, Giá thấp đến cao, Giá cao đến thấp)
 * - Loại hoa (LoaiHoa, không tính hoa phụ & lá trang trí), lọc dựa theo thành phần bó (ThanhPhanBo),
 *   cho phép chọn nhiều loại hoa cùng lúc theo logic OR và ưu tiên bó có đủ các loại hoa lên đầu.
 */

$rawLhIds = $_GET['lh_ids'] ?? [];
if (!is_array($rawLhIds)) {
    $rawLhIds = [$rawLhIds];
}
$selectedLhIds = array_values(array_unique(array_filter(
    array_map('intval', $rawLhIds),
    static fn (int $v): bool => $v > 0
)));

$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? trim($_GET['sort']) : 'default';
$allowedSorts = ['default', 'price_asc', 'price_desc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'default';
}

$currentPage = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$perPage = 9;

$flowerTypeOptions = [];
$paged = [
    'items' => [],
    'total' => 0,
    'page' => 1,
    'per_page' => $perPage,
    'total_pages' => 1,
];

if ($pdo instanceof PDO) {
    try {
        $flowerTypeOptions = getFlowerTypeFilterOptions($pdo);
        // Chỉ giữ các ID_LH hợp lệ (không tính hoa phụ)
        $validLhIds = array_map(static fn (array $r): int => (int)$r['ID_LH'], $flowerTypeOptions);
        $selectedLhIds = array_values(array_intersect($selectedLhIds, $validLhIds));

        $paged = searchProductsPaginated($pdo, [
            'lh_ids' => $selectedLhIds,
            'sort' => $sort,
        ], $currentPage, $perPage);
    } catch (PDOException $exception) {
        error_log('[Hanamiao Flower Types] ' . $exception->getMessage());
        $dbError = 'Không thể tải danh sách hoa theo loại lúc này.';
    }
}

$products = $paged['items'];
$totalProducts = (int)$paged['total'];
$currentPage = (int)$paged['page'];
$totalPages = (int)$paged['total_pages'];

$sortOptions = [
    'default'    => 'Mặc định',
    'price_asc'  => 'Giá thấp đến cao',
    'price_desc' => 'Giá cao đến thấp',
];

$flowerTypeNameMap = [];
foreach ($flowerTypeOptions as $opt) {
    $flowerTypeNameMap[(int)$opt['ID_LH']] = (string)$opt['TenLH'];
}

$hasActiveFilters = (count($selectedLhIds) > 0 || $sort !== 'default');
$selectedFlowerTotal = count($selectedLhIds);

$buildFilterUrl = static function (array $overrides = []) use ($selectedLhIds, $sort): string {
    $state = [
        'lh_ids' => $overrides['lh_ids'] ?? $selectedLhIds,
        'sort'   => array_key_exists('sort', $overrides) ? $overrides['sort'] : $sort,
        'p'      => $overrides['p'] ?? 1,
    ];
    $qParams = ['page' => 'flower_types'];
    if (count($state['lh_ids']) > 0) {
        $qParams['lh_ids'] = array_values($state['lh_ids']);
    }
    if ($state['sort'] !== '' && $state['sort'] !== 'default') {
        $qParams['sort'] = $state['sort'];
    }
    if ((int)$state['p'] > 1) {
        $qParams['p'] = (int)$state['p'];
    }
    return 'index.php?' . http_build_query($qParams);
};

$cardRedirect = 'flower_types';
?>

<section class="content-section">
    <div class="section-header">
        <div>
            <h1 class="page-title">Hoa theo loại</h1>
            <p class="section-subtitle tabular-nums">
                Tìm thấy <strong><?php echo $totalProducts; ?></strong> mẫu hoa đang mở bán
                <?php if ($selectedFlowerTotal >= 2): ?>
                    &middot; Ưu tiên các bó có đủ <?php echo $selectedFlowerTotal; ?> loại hoa đã chọn lên đầu
                <?php endif; ?>
                <?php if ($totalPages > 1): ?>
                    &middot; Trang <?php echo $currentPage; ?> / <?php echo $totalPages; ?>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($hasActiveFilters): ?>
            <a class="link-inline" href="index.php?page=flower_types">Xóa tất cả bộ lọc</a>
        <?php endif; ?>
    </div>

    <div class="catalog-layout">
        <aside class="catalog-sidebar" aria-label="Bộ lọc hoa theo loại">
            <form id="flower-filter-form" class="filter-sidebar-card" action="index.php" method="get" data-auto-filter-form>
                <input type="hidden" name="page" value="flower_types">

                <div class="filter-sidebar-head">
                    <h2 class="filter-sidebar-title">Bộ lọc</h2>
                </div>

                <!-- Nhóm 1: Sắp xếp theo giá -->
                <div class="filter-accordion is-open" data-filter-accordion>
                    <button type="button" class="filter-accordion-toggle" data-accordion-trigger aria-expanded="true">
                        <span>Sắp xếp theo giá</span>
                        <svg class="filter-accordion-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="18 15 12 9 6 15"></polyline>
                        </svg>
                    </button>
                    <div class="filter-accordion-body" data-accordion-body>
                        <?php foreach ($sortOptions as $sortKey => $sortLabel): ?>
                            <label class="filter-option-row">
                                <input
                                    type="radio"
                                    name="sort"
                                    value="<?php echo h($sortKey); ?>"
                                    class="filter-radio-input"
                                    <?php echo $sort === $sortKey ? 'checked' : ''; ?>
                                >
                                <span class="filter-radio-mark" aria-hidden="true"></span>
                                <span class="filter-option-label"><?php echo h($sortLabel); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Nhóm 2: Loại hoa (LoaiHoa, dựa theo thành phần bó, không tính hoa phụ) -->
                <div class="filter-accordion is-open" data-filter-accordion>
                    <button type="button" class="filter-accordion-toggle" data-accordion-trigger aria-expanded="true">
                        <span>Loại hoa</span>
                        <svg class="filter-accordion-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="18 15 12 9 6 15"></polyline>
                        </svg>
                    </button>
                    <div class="filter-accordion-body" data-accordion-body>
                        <?php if (count($flowerTypeOptions) === 0): ?>
                            <p class="text-muted" style="margin:4px 0;font-size:13px;">Chưa có dữ liệu loại hoa.</p>
                        <?php else: ?>
                            <?php foreach ($flowerTypeOptions as $flowerType): ?>
                                <?php
                                $idLh = (int)$flowerType['ID_LH'];
                                $isChecked = in_array($idLh, $selectedLhIds, true);
                                $countSp = (int)$flowerType['SoSanPham'];
                                $thumbUrl = getImageUrl($flowerType['HinhAnh']);
                                ?>
                                <label class="filter-option-row filter-flower-row<?php echo $isChecked ? ' is-selected' : ''; ?>">
                                    <input
                                        type="checkbox"
                                        name="lh_ids[]"
                                        value="<?php echo $idLh; ?>"
                                        class="filter-check-input"
                                        <?php echo $isChecked ? 'checked' : ''; ?>
                                    >
                                    <span class="filter-flower-swatch" aria-hidden="true">
                                        <img src="<?php echo h($thumbUrl); ?>" alt="" loading="lazy">
                                        <span class="filter-flower-check-badge">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                        </span>
                                    </span>
                                    <span class="filter-option-label"><?php echo h($flowerType['TenLH']); ?></span>
                                    <span class="filter-option-count tabular-nums"><?php echo $countSp; ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="filter-sidebar-actions">
                    <a class="btn btn-primary btn-block" href="index.php?page=flower_types">Xóa bộ lọc</a>
                </div>
            </form>
        </aside>

        <div class="catalog-main">
            <?php if (count($selectedLhIds) > 0): ?>
                <div class="active-filter-chips" aria-label="Loại hoa đang lọc">
                    <?php foreach ($selectedLhIds as $lhid): ?>
                        <?php
                        $remaining = array_values(array_filter(
                            $selectedLhIds,
                            static fn (int $v): bool => $v !== $lhid
                        ));
                        $chipName = $flowerTypeNameMap[$lhid] ?? ('Loại hoa #' . $lhid);
                        ?>
                        <a class="filter-chip" href="<?php echo h($buildFilterUrl(['lh_ids' => $remaining, 'p' => 1])); ?>" title="Bỏ chọn <?php echo h($chipName); ?>">
                            <span><?php echo h($chipName); ?></span>
                            <span class="filter-chip-x" aria-hidden="true">&times;</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (count($products) === 0): ?>
                <div class="panel empty-state">
                    <h2 class="empty-title">Không tìm thấy mẫu hoa phù hợp</h2>
                    <p class="text-muted">Thử chọn thêm hoặc bỏ bớt loại hoa để xem thêm các mẫu hoa tươi khác.</p>
                    <a class="btn btn-outline" href="index.php?page=flower_types">Xem tất cả hoa theo loại</a>
                </div>
            <?php else: ?>
                <div class="product-grid product-grid-3">
                    <?php foreach ($products as $product): ?>
                        <?php require __DIR__ . '/../components/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination-bar" aria-label="Phân trang hoa theo loại">
                        <?php if ($currentPage > 1): ?>
                            <a class="page-link" href="<?php echo h($buildFilterUrl(['p' => $currentPage - 1])); ?>">&lsaquo; Trước</a>
                        <?php else: ?>
                            <span class="page-link is-disabled">&lsaquo; Trước</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a
                                class="page-link tabular-nums<?php echo $i === $currentPage ? ' is-active' : ''; ?>"
                                href="<?php echo h($buildFilterUrl(['p' => $i])); ?>"
                                <?php echo $i === $currentPage ? 'aria-current="page"' : ''; ?>
                            ><?php echo $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <a class="page-link" href="<?php echo h($buildFilterUrl(['p' => $currentPage + 1])); ?>">Sau &rsaquo;</a>
                        <?php else: ?>
                            <span class="page-link is-disabled">Sau &rsaquo;</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
