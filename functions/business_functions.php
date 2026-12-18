<?php
declare(strict_types=1);

/**
 * FILE: functions/business_functions.php
 * Nhiệm vụ: Các truy vấn nghiệp vụ dùng chung (LichSuGia hiện hành, sức chứa theo ThanhPhanBo, giỏ hàng, đơn hàng).
 */

/**
 * Lấy giá bán đang có hiệu lực tại thời điểm hiện tại của 1 sản phẩm từ bảng LichSuGia.
 */
function getCurrentPrice(PDO $pdo, int $idSP): ?float
{
    $sql = "SELECT GiaBan
            FROM LichSuGia
            WHERE ID_SP = ?
              AND NgayBatDau <= NOW()
              AND (NgayKetThuc IS NULL OR NgayKetThuc > NOW())
            ORDER BY (NgayKetThuc IS NULL) DESC, NgayBatDau DESC, ID_GB DESC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idSP]);
    $row = $stmt->fetch();
    return $row ? (float)$row['GiaBan'] : null;
}

/**
 * Tính số lượng bó tối đa có thể kết từ tồn kho hiện tại dựa theo công thức ThanhPhanBo: MIN(FLOOR(SoLuongTon / SoBong)).
 */
function getMaxAvailableQty(PDO $pdo, int $idSP): int
{
    $sql = "SELECT COUNT(*) AS total_parts,
                   MIN(
                       CASE
                           WHEN h.TrangThai = 1 AND t.SoBong > 0 THEN FLOOR(h.SoLuongTon / t.SoBong)
                           ELSE 0
                       END
                   ) AS max_qty
            FROM ThanhPhanBo t
            INNER JOIN Hoa h ON h.ID_H = t.ID_H
            WHERE t.ID_SP = ? AND t.TrangThai = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idSP]);
    $row = $stmt->fetch();

    if (!$row || (int)$row['total_parts'] === 0) {
        return 0;
    }

    return max(0, (int)($row['max_qty'] ?? 0));
}

/**
 * Lấy danh sách sản phẩm đang hoạt động kèm giá bán hiện hành và sức chứa tồn kho (dùng cho trang chủ / danh mục).
 */
function getActiveProductsWithMeta(PDO $pdo, int $limit = 6, ?int $idLSP = null): array
{
    return searchProductsWithMeta($pdo, [
        'lsp' => $idLSP ?? 0,
        'limit' => $limit,
    ]);
}

/**
 * Xây dựng động mệnh đề WHERE, HAVING và mảng tham số PDO cho bộ lọc sản phẩm (danh mục, loại hoa, giống hoa, tag, từ khóa, khoảng giá).
 */
function buildProductFilterConditions(array $filters = []): array
{
    $params = [];
    $where = ['sp.TrangThai = 1', 'lsp.TrangThai = 1'];

    $idLSP = (int)($filters['lsp'] ?? 0);
    if ($idLSP > 0) {
        $where[] = 'sp.ID_LSP = ?';
        $params[] = $idLSP;
    }

    $idLH = (int)($filters['lh'] ?? 0);
    if ($idLH > 0) {
        $where[] = 'EXISTS (
            SELECT 1
            FROM ThanhPhanBo tpb
            INNER JOIN Hoa h ON h.ID_H = tpb.ID_H
            WHERE tpb.ID_SP = sp.ID_SP
              AND tpb.TrangThai = 1
              AND h.TrangThai = 1
              AND h.ID_LH = ?
        )';
        $params[] = $idLH;
    }

    $idHoa = (int)($filters['hoa'] ?? 0);
    if ($idHoa > 0) {
        $where[] = 'EXISTS (
            SELECT 1
            FROM ThanhPhanBo tpb
            INNER JOIN Hoa h ON h.ID_H = tpb.ID_H
            WHERE tpb.ID_SP = sp.ID_SP
              AND tpb.TrangThai = 1
              AND h.TrangThai = 1
              AND tpb.ID_H = ?
        )';
        $params[] = $idHoa;
    }

    // Lọc nhiều loại hoa (LoaiHoa) cùng lúc dựa theo thành phần bó: sản phẩm chứa ÍT NHẤT MỘT loại hoa đã chọn
    $lhIds = array_values(array_unique(array_filter(
        array_map('intval', (array)($filters['lh_ids'] ?? [])),
        static fn (int $v): bool => $v > 0
    )));
    if (count($lhIds) > 0) {
        $placeholders = implode(',', array_fill(0, count($lhIds), '?'));
        $where[] = "EXISTS (
            SELECT 1
            FROM ThanhPhanBo tpb
            INNER JOIN Hoa h ON h.ID_H = tpb.ID_H
            WHERE tpb.ID_SP = sp.ID_SP
              AND tpb.TrangThai = 1
              AND h.TrangThai = 1
              AND h.ID_LH IN ({$placeholders})
        )";
        foreach ($lhIds as $lhId) {
            $params[] = $lhId;
        }
    }

    // Lọc nhiều giống hoa cụ thể (Hoa) cùng lúc: sản phẩm chứa ÍT NHẤT MỘT trong các hoa đã chọn
    $hoaIds = array_values(array_unique(array_filter(
        array_map('intval', (array)($filters['hoa_ids'] ?? [])),
        static fn (int $v): bool => $v > 0
    )));
    if (count($hoaIds) > 0) {
        $placeholders = implode(',', array_fill(0, count($hoaIds), '?'));
        $where[] = "EXISTS (
            SELECT 1
            FROM ThanhPhanBo tpb
            INNER JOIN Hoa h ON h.ID_H = tpb.ID_H
            WHERE tpb.ID_SP = sp.ID_SP
              AND tpb.TrangThai = 1
              AND h.TrangThai = 1
              AND tpb.ID_H IN ({$placeholders})
        )";
        foreach ($hoaIds as $hoaId) {
            $params[] = $hoaId;
        }
    }

    $tagSlug = trim((string)($filters['tag'] ?? ''));
    if ($tagSlug !== '') {
        $where[] = 'EXISTS (
            SELECT 1
            FROM SanPham_TagName spt
            INNER JOIN TagName tn ON tn.ID_Tag = spt.ID_Tag
            WHERE spt.ID_SP = sp.ID_SP
              AND tn.TrangThai = 1
              AND tn.Slug = ?
        )';
        $params[] = $tagSlug;
    }

    $keyword = trim((string)($filters['q'] ?? ''));
    if ($keyword !== '') {
        $where[] = '(sp.TenSanPham LIKE ? OR sp.MoTa LIKE ?)';
        $like = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $excludeId = (int)($filters['exclude_id'] ?? 0);
    if ($excludeId > 0) {
        $where[] = 'sp.ID_SP <> ?';
        $params[] = $excludeId;
    }

    $having = [];
    $priceRange = (string)($filters['price'] ?? '');
    if ($priceRange === 'under400') {
        $having[] = 'GiaBanHienTai IS NOT NULL AND GiaBanHienTai < 400000';
    } elseif ($priceRange === '400to600') {
        $having[] = 'GiaBanHienTai IS NOT NULL AND GiaBanHienTai BETWEEN 400000 AND 600000';
    } elseif ($priceRange === 'over600') {
        $having[] = 'GiaBanHienTai IS NOT NULL AND GiaBanHienTai > 600000';
    } elseif ($priceRange === '600to800') {
        $having[] = 'GiaBanHienTai IS NOT NULL AND GiaBanHienTai > 600000 AND GiaBanHienTai <= 800000';
    } elseif ($priceRange === 'over800') {
        $having[] = 'GiaBanHienTai IS NOT NULL AND GiaBanHienTai > 800000';
    }

    return [
        'whereSql' => implode(' AND ', $where),
        'params' => $params,
        'havingSql' => count($having) > 0 ? ('HAVING ' . implode(' AND ', $having)) : '',
    ];
}

/**
 * Danh sách Loại hoa chính (không tính hoa phụ & lá trang trí)
 * kèm ảnh đại diện và số sản phẩm đang bán có chứa loại hoa đó trong thành phần bó.
 */
function getFlowerTypeFilterOptions(PDO $pdo): array
{
    $sql = "SELECT lh.ID_LH, lh.TenLH,
                   (
                       SELECT h2.HinhAnh
                       FROM Hoa h2
                       WHERE h2.ID_LH = lh.ID_LH
                         AND h2.TrangThai = 1
                         AND h2.HinhAnh IS NOT NULL
                         AND h2.HinhAnh <> ''
                       ORDER BY h2.ID_H ASC
                       LIMIT 1
                   ) AS HinhAnh,
                   COUNT(DISTINCT sp.ID_SP) AS SoSanPham
            FROM LoaiHoa lh
            LEFT JOIN Hoa h ON h.ID_LH = lh.ID_LH AND h.TrangThai = 1
            LEFT JOIN ThanhPhanBo tpb ON tpb.ID_H = h.ID_H AND tpb.TrangThai = 1
            LEFT JOIN SanPham sp ON sp.ID_SP = tpb.ID_SP AND sp.TrangThai = 1
            WHERE lh.TrangThai = 1
              AND lh.TenLH NOT LIKE '%Hoa Phụ%'
              AND lh.TenLH NOT LIKE '%Lá Trang Trí%'
            GROUP BY lh.ID_LH, lh.TenLH
            ORDER BY lh.ID_LH ASC";
    return $pdo->query($sql)->fetchAll();
}

/**
 * Danh sách hoa đang hoạt động kèm số sản phẩm đang bán có chứa hoa đó (dùng cho bộ lọc).
 */
function getFlowerFilterOptions(PDO $pdo): array
{
    $sql = 'SELECT h.ID_H, h.TenHoa, h.ID_LH, h.HinhAnh, lh.TenLH,
                   COUNT(DISTINCT sp.ID_SP) AS SoSanPham
            FROM Hoa h
            INNER JOIN LoaiHoa lh ON lh.ID_LH = h.ID_LH AND lh.TrangThai = 1
            LEFT JOIN ThanhPhanBo tpb ON tpb.ID_H = h.ID_H AND tpb.TrangThai = 1
            LEFT JOIN SanPham sp ON sp.ID_SP = tpb.ID_SP AND sp.TrangThai = 1
            WHERE h.TrangThai = 1
            GROUP BY h.ID_H, h.TenHoa, h.ID_LH, h.HinhAnh, lh.TenLH
            ORDER BY h.ID_LH ASC, h.TenHoa ASC';
    return $pdo->query($sql)->fetchAll();
}

/**
 * Lấy tên hiển thị của bộ lọc Hoa hoặc Loại hoa (ưu tiên tên Hoa cụ thể nếu có) để in tiêu đề trang sản phẩm.
 */
function getFlowerFilterTitle(PDO $pdo, int $idLH, int $idHoa): string
{
    if ($idHoa > 0) {
        $stmt = $pdo->prepare('SELECT TenHoa FROM Hoa WHERE ID_H = ? AND TrangThai = 1 LIMIT 1');
        $stmt->execute([$idHoa]);
        $name = $stmt->fetchColumn();
        if (is_string($name) && $name !== '') {
            return $name;
        }
    }
    if ($idLH > 0) {
        $stmt = $pdo->prepare('SELECT TenLH FROM LoaiHoa WHERE ID_LH = ? AND TrangThai = 1 LIMIT 1');
        $stmt->execute([$idLH]);
        $name = $stmt->fetchColumn();
        if (is_string($name) && $name !== '') {
            return $name;
        }
    }
    return '';
}

/**
 * Lấy tên hiển thị của Thẻ dịp lễ (TagName) theo Slug để in tiêu đề trang lọc theo tag.
 */
function getTagFilterTitle(PDO $pdo, string $tagSlug): string
{
    $tagSlug = trim($tagSlug);
    if ($tagSlug === '') {
        return '';
    }
    $stmt = $pdo->prepare('SELECT TenTag FROM TagName WHERE Slug = ? AND TrangThai = 1 LIMIT 1');
    $stmt->execute([$tagSlug]);
    $name = $stmt->fetchColumn();
    return (is_string($name) && $name !== '') ? $name : '';
}

/**
 * Lấy danh sách các thẻ dịp lễ (TagName) đang hoạt động gắn với một sản phẩm cụ thể.
 */
function getProductTags(PDO $pdo, int $idSP): array
{
    if ($idSP <= 0) {
        return [];
    }
    $stmt = $pdo->prepare(
        'SELECT tn.ID_Tag, tn.TenTag, tn.Slug, tn.MauSac
         FROM SanPham_TagName spt
         INNER JOIN TagName tn ON tn.ID_Tag = spt.ID_Tag
         WHERE spt.ID_SP = ? AND tn.TrangThai = 1
         ORDER BY tn.ID_Tag ASC'
    );
    $stmt->execute([$idSP]);
    return $stmt->fetchAll();
}

/**
 * Truy vấn danh sách sản phẩm theo bộ lọc, tự động tính kèm Giá bán hiện tại, Số lượng khả dụng và mức độ khớp hoa.
 */
function searchProductsWithMeta(PDO $pdo, array $filters = []): array
{
    $built = buildProductFilterConditions($filters);
    $whereSql = $built['whereSql'];
    $params = $built['params'];
    $havingSql = $built['havingSql'];

    $lhIds = array_values(array_unique(array_filter(
        array_map('intval', (array)($filters['lh_ids'] ?? [])),
        static fn (int $v): bool => $v > 0
    )));
    $hoaIds = array_values(array_unique(array_filter(
        array_map('intval', (array)($filters['hoa_ids'] ?? [])),
        static fn (int $v): bool => $v > 0
    )));

    $selectParams = [];
    $matchedSelectSql = '0 AS MatchedFlowerCount';
    $matchOrderPrefix = '';
    if (count($lhIds) > 0) {
        $placeholders = implode(',', array_fill(0, count($lhIds), '?'));
        $matchedSelectSql = "(
            SELECT COUNT(DISTINCT h_m.ID_LH)
            FROM ThanhPhanBo tpb_m
            INNER JOIN Hoa h_m ON h_m.ID_H = tpb_m.ID_H
            WHERE tpb_m.ID_SP = sp.ID_SP
              AND tpb_m.TrangThai = 1
              AND h_m.TrangThai = 1
              AND h_m.ID_LH IN ({$placeholders})
        ) AS MatchedFlowerCount";
        $selectParams = $lhIds;
        $matchOrderPrefix = 'MatchedFlowerCount DESC, ';
    } elseif (count($hoaIds) > 0) {
        $placeholders = implode(',', array_fill(0, count($hoaIds), '?'));
        $matchedSelectSql = "(
            SELECT COUNT(DISTINCT tpb_m.ID_H)
            FROM ThanhPhanBo tpb_m
            INNER JOIN Hoa h_m ON h_m.ID_H = tpb_m.ID_H
            WHERE tpb_m.ID_SP = sp.ID_SP
              AND tpb_m.TrangThai = 1
              AND h_m.TrangThai = 1
              AND tpb_m.ID_H IN ({$placeholders})
        ) AS MatchedFlowerCount";
        $selectParams = $hoaIds;
        $matchOrderPrefix = 'MatchedFlowerCount DESC, ';
    }

    $sort = (string)($filters['sort'] ?? 'default');
    $orderSql = match ($sort) {
        'price_asc' => "ORDER BY {$matchOrderPrefix}(GiaBanHienTai IS NULL) ASC, GiaBanHienTai ASC, sp.ID_SP ASC",
        'price_desc' => "ORDER BY {$matchOrderPrefix}(GiaBanHienTai IS NULL) ASC, GiaBanHienTai DESC, sp.ID_SP ASC",
        'newest' => "ORDER BY {$matchOrderPrefix}sp.ID_SP DESC",
        default => "ORDER BY {$matchOrderPrefix}sp.ID_SP ASC",
    };

    $limit = array_key_exists('limit', $filters) ? (int)$filters['limit'] : 48;
    $limitSql = '';
    if ($limit > 0) {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, (int)($filters['offset'] ?? 0));
        $limitSql = "LIMIT {$limit} OFFSET {$offset}";
    }

    $sql = "SELECT
                sp.ID_SP,
                sp.TenSanPham,
                sp.ID_LSP,
                sp.HinhAnh,
                sp.MoTa,
                lsp.TenLoaiSanPham,
                {$matchedSelectSql},
                (
                    SELECT g.GiaBan
                    FROM LichSuGia g
                    WHERE g.ID_SP = sp.ID_SP
                      AND g.NgayBatDau <= NOW()
                      AND (g.NgayKetThuc IS NULL OR g.NgayKetThuc > NOW())
                    ORDER BY (g.NgayKetThuc IS NULL) DESC, g.NgayBatDau DESC, g.ID_GB DESC
                    LIMIT 1
                ) AS GiaBanHienTai,
                COALESCE(
                    (
                        SELECT MIN(
                            CASE
                                WHEN h.TrangThai = 1 AND t.SoBong > 0 THEN FLOOR(h.SoLuongTon / t.SoBong)
                                ELSE 0
                            END
                        )
                        FROM ThanhPhanBo t
                        INNER JOIN Hoa h ON h.ID_H = t.ID_H
                        WHERE t.ID_SP = sp.ID_SP AND t.TrangThai = 1
                    ),
                    0
                ) AS SoLuongKhaDung
            FROM SanPham sp
            INNER JOIN LoaiSanPham lsp ON lsp.ID_LSP = sp.ID_LSP
            WHERE {$whereSql}
            {$havingSql}
            {$orderSql}
            {$limitSql}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($selectParams, $params));
    return $stmt->fetchAll();
}

/**
 * Tìm kiếm sản phẩm có phân trang (đếm tổng số bản ghi khớp điều kiện rồi gọi searchProductsWithMeta theo LIMIT/OFFSET).
 */
function searchProductsPaginated(PDO $pdo, array $filters = [], int $pageNum = 1, int $perPage = 8): array
{
    $perPage = max(1, min(48, $perPage));
    $pageNum = max(1, $pageNum);

    $built = buildProductFilterConditions($filters);
    $whereSql = $built['whereSql'];
    $params = $built['params'];
    $havingSql = $built['havingSql'];

    $countSql = "SELECT COUNT(*) FROM (
                    SELECT sp.ID_SP,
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
                    INNER JOIN LoaiSanPham lsp ON lsp.ID_LSP = sp.ID_LSP
                    WHERE {$whereSql}
                    {$havingSql}
                 ) AS sub";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($pageNum > $totalPages) {
        $pageNum = $totalPages;
    }

    $filters['limit'] = $perPage;
    $filters['offset'] = ($pageNum - 1) * $perPage;
    $items = searchProductsWithMeta($pdo, $filters);

    return [
        'items' => $items,
        'total' => $total,
        'page' => $pageNum,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
    ];
}

/**
 * Lấy thông tin chi tiết 1 sản phẩm đang mở bán theo ID_SP kèm giá hiệu lực và số lượng khả dụng.
 */
function getProductDetailById(PDO $pdo, int $idSP): ?array
{
    if ($idSP <= 0) {
        return null;
    }

    $sql = "SELECT
                sp.ID_SP,
                sp.TenSanPham,
                sp.ID_LSP,
                sp.HinhAnh,
                sp.MoTa,
                sp.TrangThai,
                lsp.TenLoaiSanPham,
                (
                    SELECT g.GiaBan
                    FROM LichSuGia g
                    WHERE g.ID_SP = sp.ID_SP
                      AND g.NgayBatDau <= NOW()
                      AND (g.NgayKetThuc IS NULL OR g.NgayKetThuc > NOW())
                    ORDER BY (g.NgayKetThuc IS NULL) DESC, g.NgayBatDau DESC, g.ID_GB DESC
                    LIMIT 1
                ) AS GiaBanHienTai,
                COALESCE(
                    (
                        SELECT MIN(
                            CASE
                                WHEN h.TrangThai = 1 AND t.SoBong > 0 THEN FLOOR(h.SoLuongTon / t.SoBong)
                                ELSE 0
                            END
                        )
                        FROM ThanhPhanBo t
                        INNER JOIN Hoa h ON h.ID_H = t.ID_H
                        WHERE t.ID_SP = sp.ID_SP AND t.TrangThai = 1
                    ),
                    0
                ) AS SoLuongKhaDung
            FROM SanPham sp
            INNER JOIN LoaiSanPham lsp ON lsp.ID_LSP = sp.ID_LSP
            WHERE sp.ID_SP = ? AND sp.TrangThai = 1 AND lsp.TrangThai = 1
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idSP]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Lấy bảng thành phần bó hoa (BOM) của 1 sản phẩm: gồm các loại hoa nguyên liệu, số bông cần dùng và tồn kho hiện tại.
 */
function getProductBom(PDO $pdo, int $idSP): array
{
    $sql = "SELECT
                t.ID_TPB,
                t.ID_H,
                t.SoBong,
                h.TenHoa,
                h.SoLuongTon,
                h.HinhAnh,
                h.TrangThai,
                lh.TenLH
            FROM ThanhPhanBo t
            INNER JOIN Hoa h ON h.ID_H = t.ID_H
            INNER JOIN LoaiHoa lh ON lh.ID_LH = h.ID_LH
            WHERE t.ID_SP = ? AND t.TrangThai = 1
            ORDER BY t.ID_TPB ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idSP]);
    return $stmt->fetchAll();
}

/**
 * Tính toán chi tiết giỏ hàng từ Session: nạp giá hiệu lực từ server, kiểm tra trạng thái sản phẩm và tổng nhu cầu hoa dùng chung trong kho.
 */
function getCartDetailedItems(PDO $pdo, array $cart): array
{
    $cleanCart = [];
    foreach ($cart as $id => $qty) {
        $intId = (int)$id;
        $intQty = (int)$qty;
        if ($intId > 0 && $intQty > 0) {
            $cleanCart[$intId] = $intQty;
        }
    }

    if (count($cleanCart) === 0) {
        return [
            'items' => [],
            'total' => 0.0,
            'has_issue' => false,
            'needs_preorder' => false,
            'shared_stock_issues' => [],
            'shared_stock_notices' => [],
        ];
    }

    $ids = array_keys($cleanCart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT
                sp.ID_SP,
                sp.TenSanPham,
                sp.HinhAnh,
                sp.TrangThai,
                lsp.TenLoaiSanPham,
                (
                    SELECT g.GiaBan
                    FROM LichSuGia g
                    WHERE g.ID_SP = sp.ID_SP
                      AND g.NgayBatDau <= NOW()
                      AND (g.NgayKetThuc IS NULL OR g.NgayKetThuc > NOW())
                    ORDER BY (g.NgayKetThuc IS NULL) DESC, g.NgayBatDau DESC, g.ID_GB DESC
                    LIMIT 1
                ) AS GiaBanHienTai,
                COALESCE(
                    (
                        SELECT MIN(
                            CASE
                                WHEN h.TrangThai = 1 AND t.SoBong > 0 THEN FLOOR(h.SoLuongTon / t.SoBong)
                                ELSE 0
                            END
                        )
                        FROM ThanhPhanBo t
                        INNER JOIN Hoa h ON h.ID_H = t.ID_H
                        WHERE t.ID_SP = sp.ID_SP AND t.TrangThai = 1
                    ),
                    0
                ) AS SoLuongKhaDung
            FROM SanPham sp
            INNER JOIN LoaiSanPham lsp ON lsp.ID_LSP = sp.ID_LSP
            WHERE sp.ID_SP IN ({$placeholders})";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();

    $byId = [];
    foreach ($rows as $row) {
        $byId[(int)$row['ID_SP']] = $row;
    }

    $items = [];
    $total = 0.0;
    $hasIssue = false;
    $needsPreorder = false;

    foreach ($cleanCart as $idSP => $qty) {
        if (!isset($byId[$idSP])) {
            $hasIssue = true;
            continue;
        }
        $product = $byId[$idSP];
        $price = $product['GiaBanHienTai'] !== null ? (float)$product['GiaBanHienTai'] : null;
        $maxQty = (int)$product['SoLuongKhaDung'];
        $isActive = (int)$product['TrangThai'] === 1;

        $issue = '';
        $stockNote = '';
        if (!$isActive) {
            $issue = 'Sản phẩm đã ngừng kinh doanh.';
        } elseif ($price === null) {
            $issue = 'Sản phẩm chưa có giá bán hiện hành.';
        } elseif ($maxQty <= 0 || $qty > $maxQty) {
            $needsPreorder = true;
            $stockNote = 'Nhận đặt trước — giao từ ngày mai trở đi.';
        }

        if ($issue !== '') {
            $hasIssue = true;
        }

        $subtotal = $price !== null ? ($price * $qty) : 0.0;
        $total += $subtotal;

        $items[] = [
            'ID_SP' => $idSP,
            'TenSanPham' => (string)$product['TenSanPham'],
            'TenLoaiSanPham' => (string)$product['TenLoaiSanPham'],
            'HinhAnh' => $product['HinhAnh'],
            'GiaBan' => $price,
            'SoLuong' => $qty,
            'SoLuongKhaDung' => $maxQty,
            'ThanhTien' => $subtotal,
            'Issue' => $issue,
            'StockNote' => $stockNote,
        ];
    }

    // Kiểm tra tồn kho dùng chung (shared raw material) cho trường hợp giao trong ngày hôm nay
    $sharedStockNotices = [];
    if (count($cleanCart) > 0) {
        $bomSql = "SELECT t.ID_SP, t.ID_H, t.SoBong, h.TenHoa, h.SoLuongTon, h.TrangThai
                   FROM ThanhPhanBo t
                   INNER JOIN Hoa h ON h.ID_H = t.ID_H
                   WHERE t.ID_SP IN ({$placeholders}) AND t.TrangThai = 1";
        $bomStmt = $pdo->prepare($bomSql);
        $bomStmt->execute($ids);
        $bomRows = $bomStmt->fetchAll();

        $flowerDemand = [];
        foreach ($bomRows as $br) {
            $spId = (int)$br['ID_SP'];
            $qtyInCart = $cleanCart[$spId] ?? 0;
            if ($qtyInCart <= 0) {
                continue;
            }
            $idH = (int)$br['ID_H'];
            if (!isset($flowerDemand[$idH])) {
                $flowerDemand[$idH] = [
                    'TenHoa' => (string)$br['TenHoa'],
                    'SoLuongTon' => (int)$br['TrangThai'] === 1 ? (int)$br['SoLuongTon'] : 0,
                    'TongCan' => 0,
                ];
            }
            $flowerDemand[$idH]['TongCan'] += $qtyInCart * (int)$br['SoBong'];
        }

        foreach ($flowerDemand as $fd) {
            if ($fd['TongCan'] > $fd['SoLuongTon']) {
                $needsPreorder = true;
                $sharedStockNotices[] = 'Nguồn hoa "' . $fd['TenHoa'] . '" trong ngày hiện không đủ cho tổng đơn hàng.';
            }
        }
    }

    return [
        'items' => $items,
        'total' => $total,
        'has_issue' => $hasIssue,
        'needs_preorder' => $needsPreorder,
        'shared_stock_issues' => $sharedStockNotices,
        'shared_stock_notices' => $sharedStockNotices,
    ];
}

/**
 * Tra cứu thông tin đơn hàng và danh sách sản phẩm chi tiết bằng cặp khóa Mã đơn (ID_DH) + Số điện thoại người đặt.
 */
function lookupOrder(PDO $pdo, int $idDH, string $sdtKhach): ?array
{
    if ($idDH <= 0 || trim($sdtKhach) === '') {
        return null;
    }

    $sql = "SELECT ID_DH, ID_ND, NgayLapDon, TenKhach, SDTKhach, DiaChiGiao,
                   NgayGiao, TrangThaiDon, TenNguoiNhan, SDTNguoiNhan, GhiChu, TongTien
            FROM DonHang
            WHERE ID_DH = ? AND SDTKhach = ?
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idDH, trim($sdtKhach)]);
    $order = $stmt->fetch();

    if (!$order) {
        return null;
    }

    $detailSql = "SELECT ct.ID_CTDH, ct.ID_SP, ct.SoLuong, ct.DonGia, ct.ThanhTien,
                         sp.TenSanPham, sp.HinhAnh
                  FROM ChiTietDonHang ct
                  INNER JOIN SanPham sp ON sp.ID_SP = ct.ID_SP
                  WHERE ct.ID_DH = ?
                  ORDER BY ct.ID_CTDH ASC";
    $detailStmt = $pdo->prepare($detailSql);
    $detailStmt->execute([$idDH]);
    $order['items'] = $detailStmt->fetchAll();

    return $order;
}

/**
 * Lấy danh sách mục menu từ bảng Menu (hỗ trợ lọc theo vị trí storefront/admin và trạng thái hoạt động).
 */
function getAllMenus(PDO $pdo, ?string $viTri = null, bool $onlyActive = false): array
{
    $where = [];
    $params = [];

    if ($viTri !== null && $viTri !== '') {
        $where[] = 'ViTri = ?';
        $params[] = $viTri;
    }
    if ($onlyActive) {
        $where[] = 'TrangThai = 1';
    }

    $whereSql = count($where) > 0 ? ('WHERE ' . implode(' AND ', $where)) : '';
    $sql = "SELECT ID, ID_Cha, TenMenu, MoTa, url, MaQuyen, ViTri, ThuTu, TrangThai
            FROM Menu
            {$whereSql}
            ORDER BY ThuTu ASC, ID ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Lấy danh sách các loại sản phẩm (LoaiSanPham) đang kích hoạt để hiển thị bộ lọc và menu danh mục.
 */
function getActiveProductTypes(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT ID_LSP, TenLoaiSanPham FROM LoaiSanPham WHERE TrangThai = 1 ORDER BY ID_LSP ASC");
    return $stmt->fetchAll();
}


/**
 * Tổng hợp danh sách thông báo vận hành thực tế cho khu vực Admin từ 15 bảng CSDL hiện có.
 * Khi nghiệp vụ gốc được xử lý xong (duyệt đơn, nhập thêm hoa, bổ sung giá/BOM),
 * thông báo tương ứng tự động biến mất khỏi danh sách.
 */
function getAdminNotifications(PDO $pdo, array $readKeys = []): array
{
    $readLookup = array_flip($readKeys);
    $notifications = [];

    // 1. Đơn hàng mới chờ xác nhận
    $pendingOrders = $pdo->query(
        "SELECT ID_DH, TenKhach, TongTien, NgayLapDon
         FROM DonHang
         WHERE TrangThaiDon = 'ChoXacNhan'
         ORDER BY NgayLapDon DESC, ID_DH DESC
         LIMIT 20"
    )->fetchAll();

    foreach ($pendingOrders as $o) {
        $id = (int)$o['ID_DH'];
        $code = '#DH' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
        $key = 'order_pending_' . $id;
        $notifications[] = [
            'key' => $key,
            'category' => 'orders',
            'category_label' => 'Đơn hàng',
            'severity' => 'warning',
            'icon' => 'shopping-bag',
            'title' => 'Đơn hàng mới ' . $code . ' chờ xác nhận',
            'message' => 'Khách đặt: ' . $o['TenKhach'] . ' · Tổng tiền: ' . formatMoney($o['TongTien']) . '.',
            'time' => formatDate((string)$o['NgayLapDon'], 'd/m/Y H:i'),
            'url' => 'index.php?page=orders&view=' . $id,
            'action_label' => 'Duyệt đơn',
            'is_read' => isset($readLookup[$key]),
            'priority' => 1,
        ];
    }

    // 2. Đơn hàng sắp đến hạn (trong 24 giờ tới) hoặc quá giờ giao nhưng chưa hoàn thành
    $urgentOrders = $pdo->query(
        "SELECT ID_DH, TenNguoiNhan, NgayGiao, TrangThaiDon,
                (NgayGiao < NOW()) AS IsOverdue
         FROM DonHang
         WHERE TrangThaiDon IN ('ChoXacNhan', 'DangChuanBi', 'DangGiao')
           AND NgayGiao <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
         ORDER BY NgayGiao ASC
         LIMIT 15"
    )->fetchAll();

    foreach ($urgentOrders as $o) {
        $id = (int)$o['ID_DH'];
        $code = '#DH' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
        $isOverdue = (int)$o['IsOverdue'] === 1;
        $key = 'order_deadline_' . $id . '_' . ($isOverdue ? 'late' : 'soon');
        $notifications[] = [
            'key' => $key,
            'category' => 'orders',
            'category_label' => 'Đơn hàng',
            'severity' => $isOverdue ? 'error' : 'warning',
            'icon' => 'clock',
            'title' => $isOverdue
                ? ('Đơn ' . $code . ' đã quá giờ giao dự kiến')
                : ('Đơn ' . $code . ' sắp đến giờ giao'),
            'message' => 'Người nhận: ' . $o['TenNguoiNhan'] . ' · Hẹn giao: ' . formatDate((string)$o['NgayGiao'], 'd/m/Y H:i') . '.',
            'time' => formatDate((string)$o['NgayGiao'], 'd/m/Y H:i'),
            'url' => 'index.php?page=orders&view=' . $id,
            'action_label' => 'Xem đơn',
            'is_read' => isset($readLookup[$key]),
            'priority' => $isOverdue ? 0 : 2,
        ];
    }

    // 3. Hoa nguyên liệu hết hàng hoặc tồn thấp (<= 20 bông)
    $lowFlowers = $pdo->query(
        "SELECT h.ID_H, h.TenHoa, h.SoLuongTon, lh.TenLH
         FROM Hoa h
         INNER JOIN LoaiHoa lh ON lh.ID_LH = h.ID_LH
         WHERE h.TrangThai = 1 AND h.SoLuongTon <= 20
         ORDER BY h.SoLuongTon ASC, h.ID_H ASC
         LIMIT 20"
    )->fetchAll();

    foreach ($lowFlowers as $f) {
        $idH = (int)$f['ID_H'];
        $ton = (int)$f['SoLuongTon'];
        $isOos = ($ton === 0);
        $key = 'flower_stock_' . $idH . '_' . ($isOos ? 'oos' : 'low');
        $notifications[] = [
            'key' => $key,
            'category' => 'inventory',
            'category_label' => 'Kho hoa',
            'severity' => $isOos ? 'error' : 'warning',
            'icon' => 'flower-2',
            'title' => $isOos
                ? ($f['TenHoa'] . ' đã hết hàng trong kho')
                : ($f['TenHoa'] . ' sắp hết (còn ' . $ton . ' bông)'),
            'message' => 'Nhóm: ' . $f['TenLH'] . '. Cần lập phiếu nhập kho để tránh gián đoạn kết bó.',
            'time' => 'Tồn kho hiện tại',
            'url' => 'index.php?page=imports',
            'action_label' => 'Nhập kho',
            'is_read' => isset($readLookup[$key]),
            'priority' => $isOos ? 1 : 3,
        ];
    }

    // 4. Sản phẩm đang bán nhưng chưa có giá hiệu lực hoặc chưa có thành phần bó
    $incompleteProducts = $pdo->query(
        "SELECT sp.ID_SP, sp.TenSanPham,
                (
                    SELECT COUNT(*) FROM LichSuGia g
                    WHERE g.ID_SP = sp.ID_SP
                      AND g.NgayBatDau <= NOW()
                      AND (g.NgayKetThuc IS NULL OR g.NgayKetThuc > NOW())
                ) AS HasPrice,
                (SELECT COUNT(*) FROM ThanhPhanBo t WHERE t.ID_SP = sp.ID_SP) AS HasBom
         FROM SanPham sp
         WHERE sp.TrangThai = 1
         HAVING HasPrice = 0 OR HasBom = 0
         ORDER BY sp.ID_SP DESC
         LIMIT 15"
    )->fetchAll();

    foreach ($incompleteProducts as $p) {
        $idSp = (int)$p['ID_SP'];
        if ((int)$p['HasPrice'] === 0) {
            $key = 'product_noprice_' . $idSp;
            $notifications[] = [
                'key' => $key,
                'category' => 'products',
                'category_label' => 'Sản phẩm',
                'severity' => 'warning',
                'icon' => 'tag',
                'title' => 'Sản phẩm "' . $p['TenSanPham'] . '" chưa có giá bán',
                'message' => 'Khách chưa thể đặt mua cho đến khi thiết lập mức giá hiệu lực.',
                'time' => 'Cần cấu hình',
                'url' => 'index.php?page=product_prices&sp=' . $idSp,
                'action_label' => 'Đặt giá',
                'is_read' => isset($readLookup[$key]),
                'priority' => 4,
            ];
        }
        if ((int)$p['HasBom'] === 0) {
            $key = 'product_nobom_' . $idSp;
            $notifications[] = [
                'key' => $key,
                'category' => 'products',
                'category_label' => 'Sản phẩm',
                'severity' => 'warning',
                'icon' => 'layers',
                'title' => 'Sản phẩm "' . $p['TenSanPham'] . '" chưa có thành phần bó',
                'message' => 'Cần khai báo định mức số bông để tính khả dụng và trừ kho tự động.',
                'time' => 'Cần cấu hình',
                'url' => 'index.php?page=product_bom&sp=' . $idSp,
                'action_label' => 'Cấu hình bó',
                'is_read' => isset($readLookup[$key]),
                'priority' => 4,
            ];
        }
    }

    // Ưu tiên thông báo chưa đọc & mức độ khẩn cấp lên trước
    usort($notifications, static function (array $a, array $b): int {
        if ($a['is_read'] !== $b['is_read']) {
            return $a['is_read'] ? 1 : -1;
        }
        return $a['priority'] <=> $b['priority'];
    });

    return $notifications;
}

/**
 * Sổ địa chỉ người dùng (Phase 6 - chuẩn Shopee: nhiều địa chỉ, 1 mặc định).
 */
function getUserAddresses(PDO $pdo, int $idNd): array
{
    if ($idNd <= 0) {
        return [];
    }
    $stmt = $pdo->prepare(
        'SELECT ID_DC, ID_ND, TenNguoiLienHe, SDT, DiaChiChiTiet, LoaiDiaChi, MacDinh, NgayTao
         FROM DiaChiNguoiDung
         WHERE ID_ND = ?
         ORDER BY MacDinh DESC, ID_DC DESC'
    );
    $stmt->execute([$idNd]);
    return $stmt->fetchAll();
}

/**
 * Lấy địa chỉ giao hàng mặc định (hoặc địa chỉ đầu tiên) của một tài khoản khách hàng.
 */
function getUserDefaultAddress(PDO $pdo, int $idNd): ?array
{
    if ($idNd <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT ID_DC, ID_ND, TenNguoiLienHe, SDT, DiaChiChiTiet, LoaiDiaChi, MacDinh, NgayTao
         FROM DiaChiNguoiDung
         WHERE ID_ND = ?
         ORDER BY MacDinh DESC, ID_DC ASC
         LIMIT 1'
    );
    $stmt->execute([$idNd]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Kiểm tra tài khoản khách hàng đã lưu ít nhất 1 địa chỉ trong sổ địa chỉ hay chưa.
 */
function hasUserAddress(PDO $pdo, int $idNd): bool
{
    if ($idNd <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM DiaChiNguoiDung WHERE ID_ND = ?');
    $stmt->execute([$idNd]);
    return (int)$stmt->fetchColumn() > 0;
}

/**
 * Quy tắc nghiệp vụ cho phép Khách hàng sửa thông tin / hủy đơn hàng (Phase 6):
 * - ChoXacNhan (chưa duyệt): luôn được phép sửa thông tin và hủy đơn.
 * - DangChuanBi (đã duyệt): chỉ được phép sửa/hủy trong CÙNG NGÀY ĐẶT (DATE(NgayLapDon) = hôm nay).
 *   Nếu đã sang ngày mới kể từ lúc đặt thì khóa hoàn toàn sửa & hủy.
 * - DangGiao / HoanThanh / DaHuy: không được phép sửa hoặc hủy.
 */
function canCustomerModifyOrder(array $order): array
{
    $status = (string)($order['TrangThaiDon'] ?? '');
    $orderDateRaw = (string)($order['NgayLapDon'] ?? '');
    $orderDay = $orderDateRaw !== '' ? date('Y-m-d', strtotime($orderDateRaw)) : '';
    $today = date('Y-m-d');

    if ($status === 'ChoXacNhan') {
        return [
            'can_edit' => true,
            'can_cancel' => true,
            'reason' => 'Đơn hàng đang chờ xác nhận, bạn có thể sửa thông tin hoặc hủy đơn.',
        ];
    }

    if ($status === 'DangChuanBi') {
        if ($orderDay !== '' && $orderDay === $today) {
            return [
                'can_edit' => true,
                'can_cancel' => true,
                'reason' => 'Đơn hàng đã được xác nhận trong hôm nay, bạn vẫn có thể chỉnh sửa hoặc hủy trong ngày đặt.',
            ];
        }
        return [
            'can_edit' => false,
            'can_cancel' => false,
            'reason' => 'Đơn hàng đã được xác nhận và đã sang ngày mới kể từ lúc đặt, không thể sửa thông tin hay hủy đơn. Vui lòng liên hệ hotline 0909 123 456 nếu cần hỗ trợ.',
        ];
    }

    return [
        'can_edit' => false,
        'can_cancel' => false,
        'reason' => 'Đơn hàng ở trạng thái hiện tại không hỗ trợ chỉnh sửa hoặc hủy.',
    ];
}

/**
 * Lấy danh sách thông báo phía Khách hàng đã đăng nhập:
 * - Nhắc cập nhật SĐT & Địa chỉ mặc định nếu chưa có.
 * - Cập nhật trạng thái các đơn hàng gần đây của tài khoản.
 */
function getCustomerNotifications(PDO $pdo, int $idNd): array
{
    if ($idNd <= 0) {
        return ['items' => [], 'count' => 0];
    }

    $items = [];
    $unreadCount = 0;

    if (!hasUserAddress($pdo, $idNd)) {
        $unreadCount++;
        $items[] = [
            'type' => 'warning',
            'title' => 'Chưa có địa chỉ giao hàng',
            'message' => 'Hãy bổ sung SĐT và địa chỉ mặc định để tự động điền khi đặt hoa.',
            'time' => 'Cần cập nhật',
            'url' => 'index.php?page=addresses',
        ];
    }

    $stmt = $pdo->prepare(
        'SELECT ID_DH, NgayLapDon, NgayGiao, TrangThaiDon, TongTien
         FROM DonHang
         WHERE ID_KhachHang = ?
         ORDER BY NgayLapDon DESC, ID_DH DESC
         LIMIT 6'
    );
    $stmt->execute([$idNd]);
    $orders = $stmt->fetchAll();

    $statusDesc = [
        'ChoXacNhan' => 'đang chờ cửa hàng xác nhận.',
        'DangChuanBi' => 'đã được xác nhận và đang chuẩn bị hoa.',
        'DangGiao' => 'đang được giao đến người nhận.',
        'HoanThanh' => 'đã giao hoàn thành. Cảm ơn bạn!',
        'DaHuy' => 'đã được hủy.',
    ];

    foreach ($orders as $ord) {
        $st = (string)$ord['TrangThaiDon'];
        $code = '#DH' . str_pad((string)$ord['ID_DH'], 4, '0', STR_PAD_LEFT);
        if (in_array($st, ['ChoXacNhan', 'DangChuanBi', 'DangGiao'], true)) {
            $unreadCount++;
        }
        $items[] = [
            'type' => $st === 'DaHuy' ? 'error' : ($st === 'HoanThanh' ? 'success' : 'info'),
            'title' => 'Đơn hàng ' . $code,
            'message' => 'Đơn ' . $code . ' ' . ($statusDesc[$st] ?? 'đã cập nhật trạng thái.'),
            'time' => formatDate((string)$ord['NgayLapDon']),
            'url' => 'index.php?page=my_orders&status=' . urlencode($st),
        ];
    }

    return [
        'items' => $items,
        'count' => $unreadCount,
    ];
}


/**
 * Lấy danh sách các lô nhập (ChiTietPhieuNhap) của 1 loại hoa theo thứ tự FIFO (cũ trước -> mới sau).
 */
function getFlowerImportBatches(PDO $pdo, int $idH): array
{
    if ($idH <= 0) {
        return [];
    }
    $stmt = $pdo->prepare(
        'SELECT ct.ID_CTPN, ct.ID_PN, ct.SoLuong, ct.SoLuongCon, ct.GiaNhap, ct.ThanhTien,
                pn.NgayLapPhieu, ncc.TenNCC
         FROM ChiTietPhieuNhap ct
         INNER JOIN PhieuNhap pn ON pn.ID_PN = ct.ID_PN
         INNER JOIN NhaCungCap ncc ON ncc.ID_NCC = pn.ID_NCC
         WHERE ct.ID_H = ? AND pn.TrangThai = 1
         ORDER BY pn.NgayLapPhieu ASC, ct.ID_CTPN ASC'
    );
    $stmt->execute([$idH]);
    return $stmt->fetchAll();
}

/**
 * Tính giá nhập (giá vốn) cho $soBong hoa theo nguyên tắc FIFO (ưu tiên lấy từ phiếu nhập cũ hơn còn tồn).
 */
function calculateFlowerFifoCost(PDO $pdo, int $idH, int $soBong): array
{
    if ($idH <= 0 || $soBong <= 0) {
        return [
            'unit_price' => 0.0,
            'total_cost' => 0.0,
            'source_label' => 'Chưa có lô nhập',
            'is_fallback' => true,
        ];
    }

    $batches = getFlowerImportBatches($pdo, $idH);
    $remainingNeed = $soBong;
    $totalCost = 0.0;
    $usedCodes = [];

    foreach ($batches as $b) {
        $avail = (int)$b['SoLuongCon'];
        if ($avail <= 0) {
            continue;
        }
        $take = min($remainingNeed, $avail);
        $totalCost += $take * (float)$b['GiaNhap'];
        $code = '#PN' . str_pad((string)$b['ID_PN'], 4, '0', STR_PAD_LEFT);
        $dateShort = date('d/m', strtotime((string)$b['NgayLapPhieu']));
        $usedCodes[] = $code . ' (' . $dateShort . ')';
        $remainingNeed -= $take;
        if ($remainingNeed <= 0) {
            break;
        }
    }

    if ($remainingNeed === 0) {
        return [
            'unit_price' => $totalCost / $soBong,
            'total_cost' => $totalCost,
            'source_label' => implode(', ', $usedCodes),
            'is_fallback' => false,
        ];
    }

    // Nếu các lô còn tồn không đủ cho toàn bộ $soBong -> phần thiếu tạm ước tính theo giá nhập gần nhất
    $lastPrice = 0.0;
    if (count($batches) > 0) {
        $lastBatch = $batches[count($batches) - 1];
        $lastPrice = (float)$lastBatch['GiaNhap'];
    }

    $totalCost += $remainingNeed * $lastPrice;
    $label = count($usedCodes) > 0
        ? implode(', ', $usedCodes) . ' + giá gần nhất'
        : ($lastPrice > 0 ? 'Giá nhập gần nhất' : 'Chưa có phiếu nhập');

    return [
        'unit_price' => $soBong > 0 ? ($totalCost / $soBong) : 0.0,
        'total_cost' => $totalCost,
        'source_label' => $label,
        'is_fallback' => true,
    ];
}

/**
 * Trừ tồn kho trên các lô ChiTietPhieuNhap theo nguyên tắc FIFO (trừ lô nhập cũ hơn trước).
 * Gọi bên trong PDO Transaction đang mở.
 */
function deductFlowerStockFifo(PDO $pdo, int $idH, int $qty): void
{
    if ($idH <= 0 || $qty <= 0) {
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT ct.ID_CTPN, ct.SoLuongCon
         FROM ChiTietPhieuNhap ct
         INNER JOIN PhieuNhap pn ON pn.ID_PN = ct.ID_PN
         WHERE ct.ID_H = ? AND ct.SoLuongCon > 0 AND pn.TrangThai = 1
         ORDER BY pn.NgayLapPhieu ASC, ct.ID_CTPN ASC
         FOR UPDATE'
    );
    $stmt->execute([$idH]);
    $batches = $stmt->fetchAll();

    $upd = $pdo->prepare('UPDATE ChiTietPhieuNhap SET SoLuongCon = SoLuongCon - ? WHERE ID_CTPN = ?');
    $remaining = $qty;
    foreach ($batches as $b) {
        if ($remaining <= 0) {
            break;
        }
        $avail = (int)$b['SoLuongCon'];
        $take = min($remaining, $avail);
        if ($take > 0) {
            $upd->execute([$take, (int)$b['ID_CTPN']]);
            $remaining -= $take;
        }
    }
}

/**
 * Hoàn trả tồn kho vào các lô ChiTietPhieuNhap khi hủy đơn đã duyệt (hoàn ngược từ lô mới bị trừ gần nhất).
 * Gọi bên trong PDO Transaction đang mở.
 */
function restoreFlowerStockFifo(PDO $pdo, int $idH, int $qty): void
{
    if ($idH <= 0 || $qty <= 0) {
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT ct.ID_CTPN, ct.SoLuong, ct.SoLuongCon
         FROM ChiTietPhieuNhap ct
         INNER JOIN PhieuNhap pn ON pn.ID_PN = ct.ID_PN
         WHERE ct.ID_H = ? AND ct.SoLuongCon < ct.SoLuong AND pn.TrangThai = 1
         ORDER BY pn.NgayLapPhieu DESC, ct.ID_CTPN DESC
         FOR UPDATE'
    );
    $stmt->execute([$idH]);
    $batches = $stmt->fetchAll();

    $upd = $pdo->prepare('UPDATE ChiTietPhieuNhap SET SoLuongCon = SoLuongCon + ? WHERE ID_CTPN = ?');
    $remaining = $qty;
    foreach ($batches as $b) {
        if ($remaining <= 0) {
            break;
        }
        $room = max(0, (int)$b['SoLuong'] - (int)$b['SoLuongCon']);
        $add = min($remaining, $room);
        if ($add > 0) {
            $upd->execute([$add, (int)$b['ID_CTPN']]);
            $remaining -= $add;
        }
    }
}
