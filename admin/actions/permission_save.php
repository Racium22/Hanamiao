<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/permission_save.php
 * Lưu ma trận phân quyền RBAC cho từng vai trò bằng PDO Transaction (chỉ Admin).
 * Vận dụng chuẩn Lab 10 (array_intersect + DELETE + INSERT trong Transaction).
 */

// Nạp các file cấu hình, kết nối CSDL, phân quyền RBAC và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị và chỉ cho phép vai trò Admin thực hiện
requireAdminLogin('../login.php');
requireAdmin('../index.php?page=dashboard');

// Xác định nhóm quyền đang lọc để quay lại đúng tab sau khi lưu
$group = trim((string)($_POST['group'] ?? 'all'));
$redirectUrl = '../index.php?page=permissions' . ($group !== '' && $group !== 'all' ? '&group=' . urlencode($group) : '');

// Chỉ chấp nhận yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=permissions');
    exit;
}

// Kiểm tra mã chống giả mạo yêu cầu CSRF
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ' . $redirectUrl);
    exit;
}

// Đọc vai trò cần phân quyền (chặn chỉnh sửa trực tiếp vai trò admin)
$selectedRole = trim((string)($_POST['ma_vai_tro'] ?? ''));
if ($selectedRole === '' || $selectedRole === 'admin') {
    setFlash('error', 'Vai trò không hợp lệ hoặc không được chỉnh sửa quyền của Admin.');
    header('Location: ' . $redirectUrl);
    exit;
}

try {
    $pdo = getConnection();

    // Kiểm tra vai trò có tồn tại trong bảng VaiTro
    $roleStmt = $pdo->prepare('SELECT TenVaiTro FROM VaiTro WHERE MaVaiTro = ? LIMIT 1');
    $roleStmt->execute([$selectedRole]);
    $roleName = $roleStmt->fetchColumn();
    if (!$roleName) {
        setFlash('error', 'Vai trò không tồn tại trong hệ thống.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Lấy toàn bộ quyền hợp lệ trong bảng Quyen (trừ permission.manage chỉ dành riêng Admin)
    $validPermissions = $pdo->query(
        "SELECT MaQuyen FROM Quyen WHERE MaQuyen <> 'permission.manage'"
    )->fetchAll(PDO::FETCH_COLUMN);

    // Lọc danh sách quyền hiển thị và giao với quyền được tích chọn để tránh giả mạo mã quyền
    $submitted = isset($_POST['permissions']) && is_array($_POST['permissions'])
        ? $_POST['permissions']
        : [];
    $visibleSubmitted = isset($_POST['visible_permissions']) && is_array($_POST['visible_permissions'])
        ? array_values(array_intersect($validPermissions, $_POST['visible_permissions']))
        : $validPermissions;

    $granted = array_values(array_intersect($visibleSubmitted, $submitted));

    // Thực thi xóa quyền cũ trong phạm vi hiển thị và chèn lại quyền mới trong PDO Transaction
    $pdo->beginTransaction();
    try {
        if (count($visibleSubmitted) > 0) {
            $placeholders = implode(',', array_fill(0, count($visibleSubmitted), '?'));
            $delStmt = $pdo->prepare(
                "DELETE FROM VaiTroQuyen WHERE MaVaiTro = ? AND MaQuyen IN ({$placeholders})"
            );
            $delStmt->execute(array_merge([$selectedRole], $visibleSubmitted));
        }

        $insStmt = $pdo->prepare('INSERT INTO VaiTroQuyen (MaVaiTro, MaQuyen) VALUES (?, ?)');
        foreach ($granted as $permCode) {
            $insStmt->execute([$selectedRole, $permCode]);
        }

        $pdo->commit();
        setFlash('success', 'Đã lưu phân quyền cho vai trò "' . $roleName . '" (' . count($granted) . ' quyền được chọn).');
    } catch (Throwable $txError) {
        // Hoàn tác giao dịch nếu phát sinh lỗi trong quá trình cập nhật VaiTroQuyen
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[Hanamiao Permission Save TX] ' . $txError->getMessage());
        setFlash('error', 'Không thể lưu phân quyền. Đã hoàn tác giao dịch.');
    }
} catch (PDOException $exception) {
    // Ghi log lỗi kết nối/truy vấn CSDL
    error_log('[Hanamiao Permission Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể kết nối cơ sở dữ liệu.');
}

// Chuyển hướng về trang phân quyền theo mẫu PRG
header('Location: ' . $redirectUrl);
exit;

