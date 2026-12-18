<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/tag_save.php
 * Xử lý thêm/sửa/đổi trạng thái/xóa thẻ tên và gắn thẻ tên cho sản phẩm (SanPham_TagName).
 */

// Nạp các module xác thực, kết nối CSDL, phân quyền RBAC và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị
requireAdminLogin('../login.php');

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=tags');
    exit;
}

// Xác thực CSRF token chống giả mạo yêu cầu
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=tags');
    exit;
}

// Đọc loại thao tác, mã thẻ và kiểm tra quyền RBAC tương ứng
$action = trim((string)($_POST['action'] ?? 'save'));
$idTag = filter_input(INPUT_POST, 'id_tag', FILTER_VALIDATE_INT) ?: 0;

// Kiểm tra quyền RBAC theo từng thao tác (xóa / cập nhật / thêm mới)
if ($action === 'toggle' || $action === 'delete') {
    requirePermission('product.delete', null, '../index.php?page=tags');
} elseif ($action === 'assign_product_tags' || $idTag > 0) {
    requirePermission('product.update', null, '../index.php?page=tags');
} else {
    requirePermission('product.create', null, '../index.php?page=tags');
}

/**
 * Tạo slug không dấu gọn gàng từ tên thẻ tiếng Việt.
 */
function buildTagSlug(string $text): string
{
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
        'À'=>'a','Á'=>'a','Ạ'=>'a','Ả'=>'a','Ã'=>'a','Â'=>'a','Ầ'=>'a','Ấ'=>'a','Ậ'=>'a','Ẩ'=>'a','Ẫ'=>'a','Ă'=>'a','Ằ'=>'a','Ắ'=>'a','Ặ'=>'a','Ẳ'=>'a','Ẵ'=>'a',
        'È'=>'e','É'=>'e','Ẹ'=>'e','Ẻ'=>'e','Ẽ'=>'e','Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'e',
        'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
        'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o','Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o','Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
        'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u','Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
        'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y','Đ'=>'d',
    ];
    $ascii = strtr(trim($text), $map);
    $ascii = strtolower($ascii);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $ascii) ?? '';
    return trim($slug, '-');
}

/**
 * Tìm ID menu cha "Hoa theo dịp" trên Storefront để tự động gắn submenu cho thẻ tên.
 */
function findOccasionParentMenuId(PDO $pdo): int
{
    $stmt = $pdo->prepare(
        "SELECT ID FROM Menu
         WHERE ViTri = 'storefront' AND ID_Cha = 0 AND TenMenu = ?
         ORDER BY ID ASC
         LIMIT 1"
    );
    $stmt->execute(['Hoa theo dịp']);
    $id = (int)$stmt->fetchColumn();
    if ($id > 0) {
        return $id;
    }

    $fallback = $pdo->query(
        "SELECT ID_Cha FROM Menu
         WHERE ViTri = 'storefront' AND ID_Cha > 0 AND url LIKE 'index.php?page=products&tag=%'
         ORDER BY ID ASC
         LIMIT 1"
    );
    return (int)$fallback->fetchColumn();
}

/**
 * Đồng bộ thẻ tên sang mục menu con dưới "Hoa theo dịp" trên Storefront.
 */
function syncTagToStorefrontMenu(
    PDO $pdo,
    string $tenTag,
    string $newSlug,
    string $moTa,
    int $trangThai,
    ?string $oldSlug = null
): void {
    $newUrl = 'index.php?page=products&tag=' . $newSlug;
    $lookupUrl = ($oldSlug !== null && $oldSlug !== '')
        ? 'index.php?page=products&tag=' . $oldSlug
        : $newUrl;

    $findStmt = $pdo->prepare(
        "SELECT ID FROM Menu WHERE ViTri = 'storefront' AND url = ? LIMIT 1"
    );
    $findStmt->execute([$lookupUrl]);
    $existingMenuId = (int)$findStmt->fetchColumn();

    $menuDesc = $moTa !== '' ? $moTa : ('Sản phẩm hoa theo dịp ' . $tenTag);

    if ($existingMenuId > 0) {
        $updStmt = $pdo->prepare(
            'UPDATE Menu SET TenMenu = ?, MoTa = ?, url = ?, TrangThai = ? WHERE ID = ?'
        );
        $updStmt->execute([$tenTag, $menuDesc, $newUrl, $trangThai, $existingMenuId]);
        return;
    }

    $parentId = findOccasionParentMenuId($pdo);
    if ($parentId <= 0) {
        return;
    }

    $orderStmt = $pdo->prepare(
        "SELECT COALESCE(MAX(ThuTu), 0) + 1 FROM Menu WHERE ViTri = 'storefront' AND ID_Cha = ?"
    );
    $orderStmt->execute([$parentId]);
    $nextOrder = (int)$orderStmt->fetchColumn();

    $insStmt = $pdo->prepare(
        "INSERT INTO Menu (ID_Cha, TenMenu, MoTa, url, MaQuyen, ViTri, ThuTu, TrangThai)
         VALUES (?, ?, ?, ?, 'public', 'storefront', ?, ?)"
    );
    $insStmt->execute([$parentId, $tenTag, $menuDesc, $newUrl, $nextOrder, $trangThai]);
}

// Thực thi các thao tác CSDL đối với TagName, Menu Storefront và SanPham_TagName
try {
    $pdo = getConnection();

    // Xử lý bật/tắt trạng thái thẻ tên và đồng bộ trạng thái menu tương ứng
    if ($action === 'toggle') {
        if ($idTag > 0) {
            $tagStmt = $pdo->prepare('SELECT Slug, TrangThai FROM TagName WHERE ID_Tag = ? LIMIT 1');
            $tagStmt->execute([$idTag]);
            $tagRow = $tagStmt->fetch();
            if ($tagRow) {
                $newStatus = ((int)$tagRow['TrangThai'] === 1) ? 0 : 1;
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE TagName SET TrangThai = ? WHERE ID_Tag = ?');
                $stmt->execute([$newStatus, $idTag]);

                $menuUrl = 'index.php?page=products&tag=' . (string)$tagRow['Slug'];
                $menuStmt = $pdo->prepare("UPDATE Menu SET TrangThai = ? WHERE ViTri = 'storefront' AND url = ?");
                $menuStmt->execute([$newStatus, $menuUrl]);
                $pdo->commit();

                setFlash('success', 'Đã cập nhật trạng thái thẻ và đồng bộ menu.');
            }
        }
        header('Location: ../index.php?page=tags');
        exit;
    }

    // Xử lý xóa thẻ tên và gỡ mục menu Storefront tương ứng trong Transaction
    if ($action === 'delete') {
        if ($idTag > 0) {
            $tagStmt = $pdo->prepare('SELECT Slug FROM TagName WHERE ID_Tag = ? LIMIT 1');
            $tagStmt->execute([$idTag]);
            $oldSlug = (string)($tagStmt->fetchColumn() ?: '');

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM TagName WHERE ID_Tag = ?');
            $stmt->execute([$idTag]);

            if ($oldSlug !== '') {
                $menuUrl = 'index.php?page=products&tag=' . $oldSlug;
                $menuStmt = $pdo->prepare("DELETE FROM Menu WHERE ViTri = 'storefront' AND url = ?");
                $menuStmt->execute([$menuUrl]);
            }
            $pdo->commit();

            setFlash('success', 'Đã xóa thẻ tên và mục menu tương ứng.');
        }
        header('Location: ../index.php?page=tags');
        exit;
    }

    // Xử lý gắn danh sách thẻ tên cho một sản phẩm cụ thể (SanPham_TagName)
    if ($action === 'assign_product_tags') {
        $idSp = filter_input(INPUT_POST, 'id_sp', FILTER_VALIDATE_INT) ?: 0;
        $returnTo = trim((string)($_POST['return_to'] ?? ''));
        $customBack = sanitizeAdminBackUrl((string)($_POST['back_url'] ?? ''));
        $tagBackUrl = ($returnTo === 'product_detail' && $idSp > 0)
            ? '../index.php?page=product_detail&sp=' . $idSp . '&tab=tags'
            : '../index.php?page=tags&product_id=' . $idSp . '#assign-tags';
        if ($customBack !== '') {
            $tagBackUrl = '../' . $customBack;
        }
        if ($idSp <= 0) {
            setFlash('error', 'Vui lòng chọn sản phẩm hợp lệ.');
            header('Location: ' . ($returnTo === 'product_detail' ? '../index.php?page=product_detail' : '../index.php?page=tags'));
            exit;
        }

        // Lọc và khử trùng lặp danh sách ID thẻ gửi lên
        $rawTags = $_POST['tag_ids'] ?? [];
        $tagIds = [];
        if (is_array($rawTags)) {
            foreach ($rawTags as $tid) {
                $val = (int)$tid;
                if ($val > 0) {
                    $tagIds[$val] = $val;
                }
            }
        }

        // Xóa liên kết cũ và ghi lại danh sách thẻ mới trong Transaction
        $pdo->beginTransaction();
        $delStmt = $pdo->prepare('DELETE FROM SanPham_TagName WHERE ID_SP = ?');
        $delStmt->execute([$idSp]);

        if (count($tagIds) > 0) {
            $insStmt = $pdo->prepare('INSERT IGNORE INTO SanPham_TagName (ID_SP, ID_Tag) VALUES (?, ?)');
            foreach ($tagIds as $tid) {
                $insStmt->execute([$idSp, $tid]);
            }
        }
        $pdo->commit();

        setFlash('success', 'Đã cập nhật danh sách thẻ cho sản phẩm #' . $idSp . '.');
        header('Location: ' . $tagBackUrl);
        exit;
    }

    // Đọc và kiểm tra hợp lệ dữ liệu thẻ tên khi thêm mới hoặc chỉnh sửa
    $tenTag = trim((string)($_POST['ten_tag'] ?? ''));
    $slug = buildTagSlug($tenTag);
    $mauSac = trim((string)($_POST['mau_sac'] ?? '#7a2e4d'));
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $mauSac)) {
        $mauSac = '#7a2e4d';
    }
    $moTa = trim((string)($_POST['mo_ta'] ?? ''));
    $trangThai = ((int)($_POST['trang_thai'] ?? 1)) === 1 ? 1 : 0;

    if ($tenTag === '' || $slug === '') {
        setFlash('error', 'Tên thẻ không được để trống.');
        header('Location: ../index.php?page=tags' . ($idTag > 0 ? '&edit=' . $idTag : ''));
        exit;
    }

    // Kiểm tra trùng Slug với thẻ khác
    $dupStmt = $pdo->prepare('SELECT ID_Tag FROM TagName WHERE Slug = ? AND ID_Tag <> ? LIMIT 1');
    $dupStmt->execute([$slug, $idTag]);
    if ($dupStmt->fetchColumn()) {
        setFlash('error', 'Tên thẻ này đã tồn tại, vui lòng nhập tên khác.');
        header('Location: ../index.php?page=tags' . ($idTag > 0 ? '&edit=' . $idTag : ''));
        exit;
    }

    // Thêm mới hoặc cập nhật TagName và đồng bộ sang menu Storefront trong Transaction
    if ($idTag === 0) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO TagName (TenTag, Slug, MauSac, MoTa, TrangThai) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$tenTag, $slug, $mauSac, $moTa !== '' ? $moTa : null, $trangThai]);
        syncTagToStorefrontMenu($pdo, $tenTag, $slug, $moTa, $trangThai, null);
        $pdo->commit();
        setFlash('success', 'Đã thêm thẻ "' . $tenTag . '" và tự động thêm vào menu Hoa theo dịp.');
    } else {
        $oldSlugStmt = $pdo->prepare('SELECT Slug FROM TagName WHERE ID_Tag = ? LIMIT 1');
        $oldSlugStmt->execute([$idTag]);
        $oldSlug = (string)($oldSlugStmt->fetchColumn() ?: '');

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE TagName SET TenTag = ?, Slug = ?, MauSac = ?, MoTa = ?, TrangThai = ? WHERE ID_Tag = ?');
        $stmt->execute([$tenTag, $slug, $mauSac, $moTa !== '' ? $moTa : null, $trangThai, $idTag]);
        syncTagToStorefrontMenu($pdo, $tenTag, $slug, $moTa, $trangThai, $oldSlug);
        $pdo->commit();
        setFlash('success', 'Đã cập nhật thẻ "' . $tenTag . '" và đồng bộ menu.');
    }
} catch (PDOException $exception) {
    // Hoàn tác giao dịch nếu lỗi, ghi log và thông báo người dùng
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Tag Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu thẻ tên.');
}

// Chuyển hướng về trang quản lý thẻ tên theo mẫu PRG
header('Location: ../index.php?page=tags');
exit;
