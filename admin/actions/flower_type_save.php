<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/flower_type_save.php
 * Xử lý thêm/sửa/đổi trạng thái LoaiHoa.
 */

// Nạp các file cấu hình, kết nối CSDL, phân quyền RBAC và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị
requireAdminLogin('../login.php');

// Chỉ chấp nhận yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=flower_types');
    exit;
}

// Kiểm tra mã chống giả mạo yêu cầu CSRF
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=flower_types');
    exit;
}

// Xác định thao tác và kiểm tra quyền RBAC tương ứng (xóa / cập nhật / tạo mới)
$action = trim((string)($_POST['action'] ?? 'save'));
$idLh = filter_input(INPUT_POST, 'id_lh', FILTER_VALIDATE_INT) ?: 0;

// Kiểm tra quyền RBAC theo từng thao tác (xóa mềm / cập nhật / thêm mới)
if ($action === 'toggle') {
    requirePermission('flower.delete', null, '../index.php?page=flower_types');
} elseif ($idLh > 0) {
    requirePermission('flower.update', null, '../index.php?page=flower_types');
} else {
    requirePermission('flower.create', null, '../index.php?page=flower_types');
}

try {
    $pdo = getConnection();

    // Xử lý bật/tắt trạng thái loại hoa
    if ($action === 'toggle') {
        if ($idLh > 0) {
            $stmt = $pdo->prepare('UPDATE LoaiHoa SET TrangThai = IF(TrangThai = 1, 0, 1) WHERE ID_LH = ?');
            $stmt->execute([$idLh]);
            setFlash('success', 'Đã cập nhật trạng thái loại hoa.');
        }
        header('Location: ../index.php?page=flower_types');
        exit;
    }

    // Đọc và kiểm tra tính hợp lệ của dữ liệu loại hoa
    $tenLh = trim((string)($_POST['ten_lh'] ?? ''));
    $trangThai = ((int)($_POST['trang_thai'] ?? 1)) === 1 ? 1 : 0;

    if ($tenLh === '') {
        setFlash('error', 'Tên loại hoa không được để trống.');
        header('Location: ../index.php?page=flower_types' . ($idLh > 0 ? '&edit=' . $idLh : ''));
        exit;
    }

    // Thêm mới hoặc cập nhật bản ghi trong bảng LoaiHoa
    if ($idLh === 0) {
        $stmt = $pdo->prepare('INSERT INTO LoaiHoa (TenLH, TrangThai) VALUES (?, ?)');
        $stmt->execute([$tenLh, $trangThai]);
        setFlash('success', 'Đã thêm loại hoa "' . $tenLh . '".');
    } else {
        $stmt = $pdo->prepare('UPDATE LoaiHoa SET TenLH = ?, TrangThai = ? WHERE ID_LH = ?');
        $stmt->execute([$tenLh, $trangThai, $idLh]);
        setFlash('success', 'Đã cập nhật loại hoa.');
    }
} catch (PDOException $exception) {
    // Ghi log lỗi CSDL và thông báo thất bại
    error_log('[Hanamiao Flower Type Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu loại hoa.');
}

// Chuyển hướng về trang danh sách loại hoa theo mẫu PRG
header('Location: ../index.php?page=flower_types');
exit;

