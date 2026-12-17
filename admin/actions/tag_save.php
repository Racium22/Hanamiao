<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/tag_save.php
 * Xử lý thêm/sửa/đổi trạng thái/xóa TagName và gắn thẻ TagName cho sản phẩm (SanPham_TagName).
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

requireAdminLogin('../login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=tags');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=tags');
    exit;
}

$action = trim((string)($_POST['action'] ?? 'save'));
$idTag = filter_input(INPUT_POST, 'id_tag', FILTER_VALIDATE_INT) ?: 0;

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

try {
    $pdo = getConnection();

    if ($action === 'toggle') {
        if ($idTag > 0) {
            $stmt = $pdo->prepare('UPDATE TagName SET TrangThai = IF(TrangThai = 1, 0, 1) WHERE ID_Tag = ?');
            $stmt->execute([$idTag]);
            setFlash('success', 'Đã cập nhật trạng thái thẻ.');
        }
        header('Location: ../index.php?page=tags');
        exit;
    }

    if ($action === 'delete') {
        if ($idTag > 0) {
            $stmt = $pdo->prepare('DELETE FROM TagName WHERE ID_Tag = ?');
            $stmt->execute([$idTag]);
            setFlash('success', 'Đã xóa thẻ TagName.');
        }
        header('Location: ../index.php?page=tags');
        exit;
    }

    if ($action === 'assign_product_tags') {
        $idSp = filter_input(INPUT_POST, 'id_sp', FILTER_VALIDATE_INT) ?: 0;
        $returnTo = trim((string)($_POST['return_to'] ?? ''));
        $tagBackUrl = ($returnTo === 'product_detail' && $idSp > 0)
            ? '../index.php?page=product_detail&sp=' . $idSp . '&tab=tags'
            : '../index.php?page=tags&product_id=' . $idSp . '#assign-tags';
        if ($idSp <= 0) {
            setFlash('error', 'Vui lòng chọn sản phẩm hợp lệ.');
            header('Location: ' . ($returnTo === 'product_detail' ? '../index.php?page=product_detail' : '../index.php?page=tags'));
            exit;
        }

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

    $dupStmt = $pdo->prepare('SELECT ID_Tag FROM TagName WHERE Slug = ? AND ID_Tag <> ? LIMIT 1');
    $dupStmt->execute([$slug, $idTag]);
    if ($dupStmt->fetchColumn()) {
        setFlash('error', 'Tên thẻ này đã tồn tại, vui lòng nhập tên khác.');
        header('Location: ../index.php?page=tags' . ($idTag > 0 ? '&edit=' . $idTag : ''));
        exit;
    }

    if ($idTag === 0) {
        $stmt = $pdo->prepare('INSERT INTO TagName (TenTag, Slug, MauSac, MoTa, TrangThai) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$tenTag, $slug, $mauSac, $moTa !== '' ? $moTa : null, $trangThai]);
        setFlash('success', 'Đã thêm thẻ "' . $tenTag . '".');
    } else {
        $stmt = $pdo->prepare('UPDATE TagName SET TenTag = ?, Slug = ?, MauSac = ?, MoTa = ?, TrangThai = ? WHERE ID_Tag = ?');
        $stmt->execute([$tenTag, $slug, $mauSac, $moTa !== '' ? $moTa : null, $trangThai, $idTag]);
        setFlash('success', 'Đã cập nhật thẻ "' . $tenTag . '".');
    }
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Tag Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu thẻ TagName.');
}

header('Location: ../index.php?page=tags');
exit;
