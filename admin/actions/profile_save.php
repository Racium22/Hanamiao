<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/profile_save.php
 * Lưu cập nhật thông tin cá nhân cho tài khoản Admin/Nhân viên đang đăng nhập.
 * Kiểm tra chặt chẽ 2 chiều mật khẩu mới / xác nhận và xác thực mật khẩu hiện tại.
 */

// Nạp các module xác thực, kết nối CSDL và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị
requireAdminLogin('../login.php');

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=profile');
    exit;
}

// Xác thực CSRF token chống giả mạo yêu cầu
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=profile');
    exit;
}

// Đọc thông tin tài khoản hiện tại và dữ liệu biểu mẫu gửi lên
$currentAdmin = getCurrentAdmin();
$idNd = (int)($currentAdmin['ID_ND'] ?? 0);
$tenNd = trim((string)($_POST['ten_nd'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$matKhauCu = (string)($_POST['mat_khau_cu'] ?? '');
$matKhauMoi = (string)($_POST['mat_khau_moi'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

// Kiểm tra hợp lệ Họ tên và định dạng Email
if ($tenNd === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Vui lòng nhập đầy đủ Họ tên và Email đúng định dạng.');
    header('Location: ../index.php?page=profile');
    exit;
}

// Kiểm tra các ràng buộc nếu người dùng có nhu cầu đổi mật khẩu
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
        setFlash('error', 'Mật khẩu mới và Nhập lại mật khẩu mới không giống nhau.');
        header('Location: ../index.php?page=profile');
        exit;
    }
}

// Thực thi kiểm tra trùng Email, đối chiếu mật khẩu cũ và cập nhật CSDL
try {
    $pdo = getConnection();

    // Kiểm tra Email mới có bị trùng với tài khoản khác không
    $dupEmail = $pdo->prepare('SELECT COUNT(*) FROM NguoiDung WHERE Email = ? AND ID_ND <> ?');
    $dupEmail->execute([$email, $idNd]);
    if ((int)$dupEmail->fetchColumn() > 0) {
        setFlash('error', 'Email "' . $email . '" đã tồn tại ở tài khoản khác.');
        header('Location: ../index.php?page=profile');
        exit;
    }

    // Xác thực mật khẩu hiện tại trước khi băm và cập nhật mật khẩu mới
    if ($wantsPasswordChange) {
        // Xác thực mật khẩu hiện tại trước khi băm và lưu mật khẩu mới
        $pwStmt = $pdo->prepare('SELECT MatKhau FROM NguoiDung WHERE ID_ND = ? LIMIT 1');
        $pwStmt->execute([$idNd]);
        $currentHash = (string)$pwStmt->fetchColumn();
        if ($currentHash === '' || !password_verify($matKhauCu, $currentHash)) {
            setFlash('error', 'Mật khẩu hiện tại không chính xác. Không thể đổi mật khẩu.');
            header('Location: ../index.php?page=profile');
            exit;
        }

        $hash = password_hash($matKhauMoi, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenND = ?, Email = ?, MatKhau = ? WHERE ID_ND = ?');
        $stmt->execute([$tenNd, $email, $hash, $idNd]);
        refreshSessionUser(['TenND' => $tenNd, 'Email' => $email]);
        setFlash('success', 'Đã cập nhật thông tin cá nhân và đổi mật khẩu thành công.');
    } else {
        // Chỉ cập nhật Họ tên và Email, giữ nguyên mật khẩu hiện tại
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenND = ?, Email = ? WHERE ID_ND = ?');
        $stmt->execute([$tenNd, $email, $idNd]);
        refreshSessionUser(['TenND' => $tenNd, 'Email' => $email]);
        setFlash('success', 'Đã cập nhật thông tin cá nhân.');
    }
} catch (PDOException $exception) {
    // Ghi log lỗi CSDL và thông báo cho người dùng
    error_log('[Hanamiao Admin Profile Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể cập nhật thông tin cá nhân.');
}

// Chuyển hướng về trang hồ sơ cá nhân theo mẫu PRG
header('Location: ../index.php?page=profile');
exit;
