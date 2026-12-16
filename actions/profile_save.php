<?php
declare(strict_types=1);

/**
 * FILE: actions/profile_save.php
 * Cập nhật thông tin cá nhân & đổi mật khẩu cho tài khoản đang đăng nhập.
 * Kiểm tra chặt chẽ 2 chiều mật khẩu mới / xác nhận và xác thực mật khẩu hiện tại.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';

initSession();
requireLogin('../index.php?page=login');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=profile');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=profile');
    exit;
}

$currentUser = getCurrentUser();
$idNd = (int)($currentUser['ID_ND'] ?? 0);
$tenDangNhap = trim((string)($_POST['ten_dang_nhap'] ?? ''));
$tenNd = trim((string)($_POST['ten_nd'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$matKhauCu = (string)($_POST['mat_khau_cu'] ?? '');
$matKhauMoi = (string)($_POST['mat_khau_moi'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $tenDangNhap)) {
    setFlash('error', 'Tên đăng nhập phải từ 3–60 ký tự, chỉ gồm chữ, số và dấu chấm/gạch dưới/gạch nối (không khoảng trắng).');
    header('Location: ../index.php?page=profile');
    exit;
}

if ($tenNd === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Vui lòng nhập Họ tên hợp lệ và đúng định dạng Email.');
    header('Location: ../index.php?page=profile');
    exit;
}

// Kiểm tra 2 chiều: không cho phép bỏ trống mật khẩu mới khi đã nhập xác nhận hoặc mật khẩu hiện tại
$wantsPasswordChange = ($matKhauCu !== '' || $matKhauMoi !== '' || $confirm !== '');
if ($wantsPasswordChange) {
    if ($matKhauMoi === '' && $confirm !== '') {
        setFlash('error', 'Bạn đã nhập ô "Nhập lại mật khẩu mới" nhưng chưa nhập "Mật khẩu mới". Vui lòng kiểm tra lại.');
        header('Location: ../index.php?page=profile');
        exit;
    }
    if ($matKhauMoi === '') {
        setFlash('error', 'Vui lòng nhập Mật khẩu mới (hoặc để trống cả 3 ô mật khẩu nếu không muốn đổi).');
        header('Location: ../index.php?page=profile');
        exit;
    }
    if ($matKhauCu === '') {
        setFlash('error', 'Vui lòng nhập Mật khẩu hiện tại để xác nhận đổi mật khẩu.');
        header('Location: ../index.php?page=profile');
        exit;
    }
    if (mb_strlen($matKhauMoi) < 6) {
        setFlash('error', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
        header('Location: ../index.php?page=profile');
        exit;
    }
    if ($matKhauMoi !== $confirm) {
        setFlash('error', 'Mật khẩu mới và Nhập lại mật khẩu mới không khớp nhau.');
        header('Location: ../index.php?page=profile');
        exit;
    }
}

try {
    $pdo = getConnection();

    $dupUser = $pdo->prepare('SELECT COUNT(*) FROM NguoiDung WHERE TenDangNhap = ? AND ID_ND <> ?');
    $dupUser->execute([$tenDangNhap, $idNd]);
    if ((int)$dupUser->fetchColumn() > 0) {
        setFlash('error', 'Tên đăng nhập "' . $tenDangNhap . '" đã được sử dụng bởi tài khoản khác.');
        header('Location: ../index.php?page=profile');
        exit;
    }

    $dupEmail = $pdo->prepare('SELECT COUNT(*) FROM NguoiDung WHERE Email = ? AND ID_ND <> ?');
    $dupEmail->execute([$email, $idNd]);
    if ((int)$dupEmail->fetchColumn() > 0) {
        setFlash('error', 'Email "' . $email . '" đã thuộc về tài khoản khác.');
        header('Location: ../index.php?page=profile');
        exit;
    }

    if ($wantsPasswordChange) {
        $pwStmt = $pdo->prepare('SELECT MatKhau FROM NguoiDung WHERE ID_ND = ? LIMIT 1');
        $pwStmt->execute([$idNd]);
        $currentHash = (string)$pwStmt->fetchColumn();
        if ($currentHash === '' || !password_verify($matKhauCu, $currentHash)) {
            setFlash('error', 'Mật khẩu hiện tại không chính xác. Không thể đổi mật khẩu.');
            header('Location: ../index.php?page=profile');
            exit;
        }

        $hash = password_hash($matKhauMoi, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenDangNhap = ?, TenND = ?, Email = ?, MatKhau = ? WHERE ID_ND = ?');
        $stmt->execute([$tenDangNhap, $tenNd, $email, $hash, $idNd]);
        refreshSessionUser(['TenDangNhap' => $tenDangNhap, 'TenND' => $tenNd, 'Email' => $email]);
        setFlash('success', 'Đã cập nhật thông tin cá nhân và đổi mật khẩu thành công.');
    } else {
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenDangNhap = ?, TenND = ?, Email = ? WHERE ID_ND = ?');
        $stmt->execute([$tenDangNhap, $tenNd, $email, $idNd]);
        refreshSessionUser(['TenDangNhap' => $tenDangNhap, 'TenND' => $tenNd, 'Email' => $email]);
        setFlash('success', 'Đã cập nhật thông tin cá nhân thành công.');
    }
} catch (PDOException $exception) {
    error_log('[Hanamiao Profile Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể cập nhật thông tin cá nhân.');
}

header('Location: ../index.php?page=profile');
exit;
