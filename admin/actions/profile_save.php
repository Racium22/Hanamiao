<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/profile_save.php
 * Lưu cập nhật thông tin cá nhân cho tài khoản Admin/Nhân viên đang đăng nhập.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/helpers.php';

requireAdminLogin('../login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=profile');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=profile');
    exit;
}

$currentAdmin = getCurrentAdmin();
$idNd = (int)($currentAdmin['ID_ND'] ?? 0);
$tenNd = trim((string)($_POST['ten_nd'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$matKhauMoi = (string)($_POST['mat_khau_moi'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

if ($tenNd === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Vui lòng nhập đầy đủ Họ tên và Email đúng định dạng.');
    header('Location: ../index.php?page=profile');
    exit;
}

if ($matKhauMoi !== '') {
    if (mb_strlen($matKhauMoi) < 6) {
        setFlash('error', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
        header('Location: ../index.php?page=profile');
        exit;
    }
    if ($matKhauMoi !== $confirm) {
        setFlash('error', 'Hai mật khẩu mới không giống nhau.');
        header('Location: ../index.php?page=profile');
        exit;
    }
}

try {
    $pdo = getConnection();
    $dupEmail = $pdo->prepare('SELECT COUNT(*) FROM NguoiDung WHERE Email = ? AND ID_ND <> ?');
    $dupEmail->execute([$email, $idNd]);
    if ((int)$dupEmail->fetchColumn() > 0) {
        setFlash('error', 'Email "' . $email . '" đã tồn tại ở tài khoản khác.');
        header('Location: ../index.php?page=profile');
        exit;
    }

    if ($matKhauMoi !== '') {
        $hash = password_hash($matKhauMoi, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenND = ?, Email = ?, MatKhau = ? WHERE ID_ND = ?');
        $stmt->execute([$tenNd, $email, $hash, $idNd]);
    } else {
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenND = ?, Email = ? WHERE ID_ND = ?');
        $stmt->execute([$tenNd, $email, $idNd]);
    }

    refreshSessionUser(['TenND' => $tenNd, 'Email' => $email]);
    setFlash('success', 'Đã cập nhật thông tin cá nhân.');
} catch (PDOException $exception) {
    error_log('[Hanamiao Admin Profile Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể cập nhật thông tin cá nhân.');
}

header('Location: ../index.php?page=profile');
exit;

