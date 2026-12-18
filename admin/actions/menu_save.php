<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/menu_save.php
 * Xử lý thêm / sửa / xóa bảng Menu đa cấp gắn mã quyền RBAC (Lab 08 / Lab 11 / TX08).
 */

// Nạp các file cấu hình, kết nối CSDL, phân quyền RBAC và hàm xử lý menu
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';
require_once __DIR__ . '/../../functions/menu_functions.php';

// Yêu cầu đăng nhập quản trị và kiểm tra quyền quản lý menu
requireAdminLogin('../login.php');
requirePermission('menu.manage', null, '../index.php?page=dashboard');

// Chỉ chấp nhận yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=menus');
    exit;
}

// Kiểm tra mã chống giả mạo yêu cầu CSRF
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=menus');
    exit;
}

// Đọc loại thao tác (save hoặc delete) và mã menu
$action = trim((string)($_POST['action'] ?? 'save'));
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;

// Kiểm tra menu cha dự kiến có phải là con/cháu của chính menu đang sửa không (chống vòng lặp cây)
function isDescendantMenu(array $menus, int $candidateParentId, int $nodeId): bool
{
    if ($candidateParentId === 0 || $nodeId <= 0) {
        return false;
    }
    $byId = [];
    foreach ($menus as $m) {
        $byId[(int)$m['ID']] = (int)$m['ID_Cha'];
    }
    $cur = $candidateParentId;
    $guard = 0;
    while ($cur > 0 && $guard < 20) {
        if ($cur === $nodeId) {
            return true;
        }
        $cur = $byId[$cur] ?? 0;
        $guard++;
    }
    return false;
}

try {
    $pdo = getConnection();

    // Xử lý thao tác ẩn (xóa mềm) menu nếu không còn menu con đang hiển thị
    if ($action === 'delete') {
        if ($id <= 0) {
            setFlash('error', 'Mã menu không hợp lệ.');
            header('Location: ../index.php?page=menus');
            exit;
        }

        $childStmt = $pdo->prepare('SELECT COUNT(*) FROM Menu WHERE ID_Cha = ? AND TrangThai = 1');
        $childStmt->execute([$id]);
        if ((int)$childStmt->fetchColumn() > 0) {
            setFlash('error', 'Không thể ẩn menu này vì vẫn còn menu con đang hiển thị bên dưới. Hãy ẩn hoặc chuyển menu con trước.');
            header('Location: ../index.php?page=menus');
            exit;
        }

        // Xóa mềm: chỉ cập nhật TrangThai = 0, giữ nguyên dữ liệu lịch sử để có thể bật lại
        $delStmt = $pdo->prepare('UPDATE Menu SET TrangThai = 0 WHERE ID = ?');
        $delStmt->execute([$id]);
        setFlash('success', 'Đã chuyển mục menu sang trạng thái ẩn (ngừng hiển thị).');
        header('Location: ../index.php?page=menus');
        exit;
    }

    // Đọc dữ liệu danh mục menu từ biểu mẫu
    $tenMenu = trim((string)($_POST['ten_menu'] ?? ''));
    $idCha = filter_input(INPUT_POST, 'id_cha', FILTER_VALIDATE_INT);
    $moTa = trim((string)($_POST['mo_ta'] ?? ''));
    $url = trim((string)($_POST['url'] ?? ''));
    $maQuyen = trim((string)($_POST['ma_quyen'] ?? ''));
    $viTri = trim((string)($_POST['vi_tri'] ?? 'storefront'));
    $thuTu = filter_input(INPUT_POST, 'thu_tu', FILTER_VALIDATE_INT);
    $trangThai = ((int)($_POST['trang_thai'] ?? 1)) === 1 ? 1 : 0;

    $backUrl = '../index.php?page=menus' . ($id > 0 ? '&edit=' . $id : '');

    // Kiểm tra tính hợp lệ của tên, danh mục cha, vị trí, thứ tự và URL nội bộ
    if ($tenMenu === '') {
        setFlash('error', 'Tên danh mục menu không được để trống.');
        header('Location: ' . $backUrl);
        exit;
    }

    if ($idCha === false || $idCha === null || $idCha < 0) {
        setFlash('error', 'Danh mục cha không hợp lệ.');
        header('Location: ' . $backUrl);
        exit;
    }

    if (!in_array($viTri, ['storefront', 'admin'], true)) {
        $viTri = 'storefront';
    }

    if ($thuTu === false || $thuTu === null || $thuTu < 0) {
        $thuTu = 0;
    }

    if ($url !== '' && !isSafeInternalUrl($url)) {
        setFlash('error', 'URL phải có dạng nội bộ hợp lệ (ví dụ: index.php?page=products&lsp=1).');
        header('Location: ' . $backUrl);
        exit;
    }

    // Xác thực mã quyền RBAC (nếu có gắn quyền) trong bảng Quyen
    if ($maQuyen !== '') {
        $pStmt = $pdo->prepare('SELECT COUNT(*) FROM Quyen WHERE MaQuyen = ?');
        $pStmt->execute([$maQuyen]);
        if ((int)$pStmt->fetchColumn() === 0) {
            setFlash('error', 'Mã quyền truy cập không hợp lệ.');
            header('Location: ' . $backUrl);
            exit;
        }
    }

    // Xác thực danh mục cha tồn tại trong bảng Menu
    if ($idCha > 0) {
        $parentStmt = $pdo->prepare('SELECT COUNT(*) FROM Menu WHERE ID = ?');
        $parentStmt->execute([$idCha]);
        if ((int)$parentStmt->fetchColumn() === 0) {
            setFlash('error', 'Danh mục cha không tồn tại.');
            header('Location: ' . $backUrl);
            exit;
        }
    }

    // Cập nhật menu hiện có (kèm kiểm tra chống vòng lặp cha-con) hoặc thêm menu mới
    if ($id > 0) {
        $allMenus = $pdo->query('SELECT ID, ID_Cha FROM Menu')->fetchAll();
        if ($idCha === $id || isDescendantMenu($allMenus, $idCha, $id)) {
            setFlash('error', 'Không thể chọn chính nó hoặc menu con làm danh mục cha.');
            header('Location: ../index.php?page=menus&edit=' . $id);
            exit;
        }

        $updStmt = $pdo->prepare(
            'UPDATE Menu
             SET ID_Cha = ?, TenMenu = ?, MoTa = ?, url = ?, MaQuyen = ?, ViTri = ?, ThuTu = ?, TrangThai = ?
             WHERE ID = ?'
        );
        $updStmt->execute([
            $idCha,
            $tenMenu,
            $moTa === '' ? null : $moTa,
            $url === '' ? null : $url,
            $maQuyen === '' ? null : $maQuyen,
            $viTri,
            $thuTu,
            $trangThai,
            $id,
        ]);
        setFlash('success', 'Đã cập nhật danh mục menu.');
    } else {
        $insStmt = $pdo->prepare(
            'INSERT INTO Menu (ID_Cha, TenMenu, MoTa, url, MaQuyen, ViTri, ThuTu, TrangThai)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insStmt->execute([
            $idCha,
            $tenMenu,
            $moTa === '' ? null : $moTa,
            $url === '' ? null : $url,
            $maQuyen === '' ? null : $maQuyen,
            $viTri,
            $thuTu,
            $trangThai,
        ]);
        setFlash('success', 'Đã thêm danh mục menu "' . $tenMenu . '".');
    }
} catch (PDOException $exception) {
    // Ghi log lỗi CSDL và thông báo thất bại
    error_log('[Hanamiao Menu Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu danh mục menu.');
}

// Chuyển hướng về trang quản lý menu theo mẫu PRG
header('Location: ../index.php?page=menus');
exit;
