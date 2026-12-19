<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/product_type_save.php
 * Xử lý thêm/sửa/đổi trạng thái LoaiSanPham.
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
    header('Location: ../index.php?page=product_types');
    exit;
}

// Xác thực CSRF token chống giả mạo yêu cầu
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=product_types');
    exit;
}

// Đọc loại thao tác, mã loại sản phẩm và kiểm tra quyền RBAC tương ứng
$action = trim((string)($_POST['action'] ?? 'save'));
$idLsp = filter_input(INPUT_POST, 'id_lsp', FILTER_VALIDATE_INT) ?: 0;

// Kiểm tra quyền RBAC theo từng thao tác (xóa / cập nhật / thêm mới)
if ($action === 'toggle' || $action === 'delete') {
    requirePermission('product.delete', null, '../index.php?page=product_types');
} elseif ($idLsp > 0) {
    requirePermission('product.update', null, '../index.php?page=product_types');
} else {
    requirePermission('product.create', null, '../index.php?page=product_types');
}

/**
 * Tìm ID menu cha "Sản phẩm" trên Storefront để tự động gắn submenu cho loại sản phẩm.
 */
function findProductParentMenuId(PDO $pdo): int
{
    $stmt = $pdo->prepare(
        "SELECT ID FROM Menu
         WHERE ViTri = 'storefront' AND ID_Cha = 0 AND (url = 'index.php?page=products' OR TenMenu = ?)
         ORDER BY (url = 'index.php?page=products') DESC, ID ASC
         LIMIT 1"
    );
    $stmt->execute(['Sản phẩm']);
    $id = (int)$stmt->fetchColumn();
    if ($id > 0) {
        return $id;
    }

    $fallback = $pdo->query(
        "SELECT ID_Cha FROM Menu
         WHERE ViTri = 'storefront' AND ID_Cha > 0 AND url LIKE 'index.php?page=products&lsp=%'
         ORDER BY ID ASC
         LIMIT 1"
    );
    return (int)$fallback->fetchColumn();
}

/**
 * Đồng bộ loại sản phẩm sang mục menu con dưới "Sản phẩm" trên Storefront.
 */
function syncProductTypeToStorefrontMenu(
    PDO $pdo,
    int $idLsp,
    string $tenLsp,
    int $trangThai
): void {
    $menuUrl = 'index.php?page=products&lsp=' . $idLsp;

    $findStmt = $pdo->prepare(
        "SELECT ID FROM Menu WHERE ViTri = 'storefront' AND url = ? LIMIT 1"
    );
    $findStmt->execute([$menuUrl]);
    $existingMenuId = (int)$findStmt->fetchColumn();

    if ($existingMenuId > 0) {
        $updStmt = $pdo->prepare(
            'UPDATE Menu SET TenMenu = ?, TrangThai = ? WHERE ID = ?'
        );
        $updStmt->execute([$tenLsp, $trangThai, $existingMenuId]);
        return;
    }

    $parentId = findProductParentMenuId($pdo);
    if ($parentId <= 0) {
        return;
    }

    $orderStmt = $pdo->prepare(
        "SELECT COALESCE(MAX(ThuTu), 0) + 1 FROM Menu WHERE ViTri = 'storefront' AND ID_Cha = ?"
    );
    $orderStmt->execute([$parentId]);
    $nextOrder = (int)$orderStmt->fetchColumn();

    $menuDesc = 'Danh mục ' . $tenLsp . ' tại Hanamiao';
    $insStmt = $pdo->prepare(
        "INSERT INTO Menu (ID_Cha, TenMenu, MoTa, url, MaQuyen, ViTri, ThuTu, TrangThai)
         VALUES (?, ?, ?, ?, 'public', 'storefront', ?, ?)"
    );
    $insStmt->execute([$parentId, $tenLsp, $menuDesc, $menuUrl, $nextOrder, $trangThai]);
}

// Thực thi thao tác CSDL cho bảng LoaiSanPham và đồng bộ Menu Storefront
try {
    $pdo = getConnection();

    // Xử lý bật/tắt trạng thái hiển thị loại sản phẩm và đồng bộ menu tương ứng
    if ($action === 'toggle') {
        if ($idLsp > 0) {
            $lspStmt = $pdo->prepare('SELECT TenLoaiSanPham, TrangThai FROM LoaiSanPham WHERE ID_LSP = ? LIMIT 1');
            $lspStmt->execute([$idLsp]);
            $lspRow = $lspStmt->fetch();
            if ($lspRow) {
                $newStatus = ((int)$lspRow['TrangThai'] === 1) ? 0 : 1;
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE LoaiSanPham SET TrangThai = ? WHERE ID_LSP = ?');
                $stmt->execute([$newStatus, $idLsp]);
                syncProductTypeToStorefrontMenu($pdo, $idLsp, (string)$lspRow['TenLoaiSanPham'], $newStatus);
                $pdo->commit();

                setFlash('success', 'Đã cập nhật trạng thái loại sản phẩm và đồng bộ menu.');
            }
        }
        header('Location: ../index.php?page=product_types');
        exit;
    }

    // Xử lý xóa loại sản phẩm (chỉ khi không còn sản phẩm trực thuộc) và gỡ mục menu Storefront tương ứng
    if ($action === 'delete') {
        if ($idLsp > 0) {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM SanPham WHERE ID_LSP = ?');
            $cntStmt->execute([$idLsp]);
            $productCount = (int)$cntStmt->fetchColumn();

            if ($productCount > 0) {
                setFlash(
                    'error',
                    'Không thể xóa loại sản phẩm này vì đang có ' . $productCount . ' sản phẩm thuộc loại. Vui lòng chuyển sản phẩm sang loại khác hoặc chọn "Ẩn".'
                );
                header('Location: ../index.php?page=product_types');
                exit;
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM LoaiSanPham WHERE ID_LSP = ?');
            $stmt->execute([$idLsp]);

            $menuUrl = 'index.php?page=products&lsp=' . $idLsp;
            $menuStmt = $pdo->prepare("DELETE FROM Menu WHERE ViTri = 'storefront' AND url = ?");
            $menuStmt->execute([$menuUrl]);
            $pdo->commit();

            setFlash('success', 'Đã xóa loại sản phẩm và mục menu tương ứng.');
        }
        header('Location: ../index.php?page=product_types');
        exit;
    }

    // Đọc và kiểm tra hợp lệ dữ liệu tên loại sản phẩm và trạng thái
    $tenLsp = trim((string)($_POST['ten_lsp'] ?? ''));
    $trangThai = ((int)($_POST['trang_thai'] ?? 1)) === 1 ? 1 : 0;

    if ($tenLsp === '') {
        setFlash('error', 'Tên loại sản phẩm không được để trống.');
        header('Location: ../index.php?page=product_types' . ($idLsp > 0 ? '&edit=' . $idLsp : ''));
        exit;
    }

    // Thêm mới hoặc cập nhật bản ghi LoaiSanPham và đồng bộ sang menu Storefront trong Transaction
    if ($idLsp === 0) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO LoaiSanPham (TenLoaiSanPham, TrangThai) VALUES (?, ?)');
        $stmt->execute([$tenLsp, $trangThai]);
        $newIdLsp = (int)$pdo->lastInsertId();
        syncProductTypeToStorefrontMenu($pdo, $newIdLsp, $tenLsp, $trangThai);
        $pdo->commit();
        setFlash('success', 'Đã thêm loại sản phẩm "' . $tenLsp . '" và tự động thêm vào menu Sản phẩm.');
    } else {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE LoaiSanPham SET TenLoaiSanPham = ?, TrangThai = ? WHERE ID_LSP = ?');
        $stmt->execute([$tenLsp, $trangThai, $idLsp]);
        syncProductTypeToStorefrontMenu($pdo, $idLsp, $tenLsp, $trangThai);
        $pdo->commit();
        setFlash('success', 'Đã cập nhật loại sản phẩm "' . $tenLsp . '" và đồng bộ menu.');
    }
} catch (PDOException $exception) {
    // Hoàn tác giao dịch nếu lỗi, ghi log CSDL và thông báo cho người dùng
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Product Type Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu loại sản phẩm.');
}

// Chuyển hướng về trang quản lý loại sản phẩm theo mẫu PRG
header('Location: ../index.php?page=product_types');
exit;

