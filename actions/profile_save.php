<?php
declare(strict_types=1);

/**
 * FILE: actions/profile_save.php
 * Cập nhật thông tin cá nhân & đổi mật khẩu cho tài khoản đang đăng nhập.
 * Kiểm tra chặt chẽ 2 chiều mật khẩu mới / xác nhận và xác thực mật khẩu hiện tại.
 */

// Nạp các tệp cấu hình xác thực, kết nối CSDL và hàm tiện ích
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';

// Khởi tạo session và bắt buộc người dùng phải đăng nhập
initSession();
requireLogin('../index.php?page=login');

// Chỉ chấp nhận yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=profile');
    exit;
}

// Kiểm tra mã bảo mật CSRF token
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=profile');
    exit;
}

// Lấy thông tin tài khoản hiện tại và dữ liệu biểu mẫu gửi lên
$currentUser = getCurrentUser();
$idNd = (int)($currentUser['ID_ND'] ?? 0);
$tenNd = trim((string)($_POST['ten_nd'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$matKhauCu = (string)($_POST['mat_khau_cu'] ?? '');
$matKhauMoi = (string)($_POST['mat_khau_moi'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

// Kiểm tra tính hợp lệ cơ bản của Họ tên và định dạng Email
if ($tenNd === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('error', 'Vui lòng nhập Họ tên hợp lệ và đúng định dạng Email.');
    header('Location: ../index.php?page=profile');
    exit;
}

// Xác định ý định đổi mật khẩu dựa trên 2 ô mật khẩu mới / nhập lại và kiểm tra ràng buộc
$wantsPasswordChange = ($matKhauMoi !== '' || $confirm !== '');
if ($wantsPasswordChange) {
    if ($matKhauMoi === '' && $confirm !== '') {
        setFlash('error', 'Bạn đã nhập ô "Nhập lại mật khẩu mới" nhưng chưa nhập "Mật khẩu mới". Vui lòng kiểm tra lại.');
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
    // Kết nối CSDL và lấy email, mật khẩu băm hiện tại của người dùng
    $pdo = getConnection();

    $curStmt = $pdo->prepare('SELECT Email, MatKhau FROM NguoiDung WHERE ID_ND = ? LIMIT 1');
    $curStmt->execute([$idNd]);
    $dbUser = $curStmt->fetch();
    if (!$dbUser) {
        setFlash('error', 'Không tìm thấy tài khoản hiện tại.');
        header('Location: ../index.php?page=profile');
        exit;
    }

    // Kiểm tra xem người dùng có thay đổi thông tin nhạy cảm (Email hoặc Mật khẩu) hay không
    $changingSensitive = ($email !== (string)$dbUser['Email']);

    if (!$changingSensitive && !$wantsPasswordChange && $matKhauCu !== '') {
        setFlash('error', 'Vui lòng nhập Mật khẩu mới (hoặc để trống ô mật khẩu hiện tại nếu không đổi email hay mật khẩu).');
        header('Location: ../index.php?page=profile');
        exit;
    }

    // Yêu cầu xác thực đúng mật khẩu hiện tại khi đổi email hoặc đổi mật khẩu
    if ($changingSensitive || $wantsPasswordChange) {
        $currentHash = (string)$dbUser['MatKhau'];
        if ($matKhauCu === '' || $currentHash === '' || !password_verify($matKhauCu, $currentHash)) {
            setFlash('error', 'Cần nhập đúng mật khẩu hiện tại để thay đổi email hoặc mật khẩu.');
            header('Location: ../index.php?page=profile');
            exit;
        }
    }

    // Kiểm tra trùng lặp Email với các tài khoản khác trong hệ thống
    $dupEmail = $pdo->prepare('SELECT COUNT(*) FROM NguoiDung WHERE Email = ? AND ID_ND <> ?');
    $dupEmail->execute([$email, $idNd]);
    if ((int)$dupEmail->fetchColumn() > 0) {
        setFlash('error', 'Email "' . $email . '" đã thuộc về tài khoản khác.');
        header('Location: ../index.php?page=profile');
        exit;
    }

    // Cập nhật thông tin hồ sơ (kèm đổi mật khẩu và làm mới session ID nếu có đổi mật khẩu)
    if ($wantsPasswordChange) {
        $hash = password_hash($matKhauMoi, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenND = ?, Email = ?, MatKhau = ? WHERE ID_ND = ?');
        $stmt->execute([$tenNd, $email, $hash, $idNd]);
        session_regenerate_id(true);
        refreshSessionUser(['TenND' => $tenNd, 'Email' => $email]);
        setFlash('success', 'Đã cập nhật thông tin cá nhân và đổi mật khẩu thành công.');
    } else {
        $stmt = $pdo->prepare('UPDATE NguoiDung SET TenND = ?, Email = ? WHERE ID_ND = ?');
        $stmt->execute([$tenNd, $email, $idNd]);
        refreshSessionUser(['TenND' => $tenNd, 'Email' => $email]);
        setFlash('success', 'Đã cập nhật thông tin cá nhân thành công.');
    }
} catch (PDOException $exception) {
    // Xử lý ngoại lệ CSDL và ghi log lỗi
    error_log('[Hanamiao Profile Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể cập nhật thông tin cá nhân.');
}

// Chuyển hướng về trang Hồ sơ cá nhân theo mô hình PRG
header('Location: ../index.php?page=profile');
exit;
