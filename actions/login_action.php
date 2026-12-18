<?php
declare(strict_types=1);

/**
 * FILE: actions/login_action.php
 * Xử lý đăng nhập thành viên (POST + CSRF + password_verify + session_regenerate_id).
 */

// Nạp các tệp cấu hình xác thực, kết nối CSDL và hàm tiện ích
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';

// Khởi tạo phiên làm việc (Session)
initSession();

// Chỉ chấp nhận yêu cầu POST từ biểu mẫu đăng nhập
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=login');
    exit;
}

// Kiểm tra mã bảo mật CSRF token
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ. Vui lòng thử lại.');
    header('Location: ../index.php?page=login');
    exit;
}

// Lấy thông tin đăng nhập từ POST và lưu tạm username để giữ lại khi báo lỗi
$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$_SESSION['old_login'] = ['username' => $username];

// Kiểm tra dữ liệu đầu vào bắt buộc
if ($username === '' || $password === '') {
    setFlash('error', 'Vui lòng nhập đầy đủ tên đăng nhập/email và mật khẩu.');
    header('Location: ../index.php?page=login');
    exit;
}

try {
    // Truy vấn tài khoản theo tên đăng nhập hoặc email kèm thông tin vai trò
    $pdo = getConnection();
    $stmt = $pdo->prepare(
        'SELECT nd.ID_ND, nd.TenND, nd.TenDangNhap, nd.Email, nd.MatKhau, nd.MaVaiTro, nd.TrangThai, vt.TenVaiTro
         FROM NguoiDung nd
         INNER JOIN VaiTro vt ON vt.MaVaiTro = nd.MaVaiTro
         WHERE nd.TenDangNhap = ? OR nd.Email = ?
         LIMIT 1'
    );
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    // Xác thực mật khẩu bằng password_verify
    if (!$user || !password_verify($password, (string)$user['MatKhau'])) {
        setFlash('error', 'Sai tên đăng nhập/email hoặc mật khẩu.');
        header('Location: ../index.php?page=login');
        exit;
    }

    // Kiểm tra trạng thái hoạt động của tài khoản (TrangThai = 1)
    if ((int)$user['TrangThai'] !== 1) {
        setFlash('error', 'Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ quản trị viên.');
        header('Location: ../index.php?page=login');
        exit;
    }

    // Thiết lập phiên đăng nhập thành công và chuyển hướng về trang chủ (PRG)
    unset($_SESSION['old_login']);
    loginUser($user);
    setFlash('success', 'Đăng nhập thành công. Xin chào ' . $user['TenND'] . '!');
    header('Location: ../index.php?page=home');
    exit;
} catch (PDOException $exception) {
    // Xử lý ngoại lệ kết nối/truy vấn CSDL và ghi log
    error_log('[Hanamiao Storefront Login] ' . $exception->getMessage());
    setFlash('error', 'Không thể kết nối cơ sở dữ liệu. Vui lòng thử lại sau.');
    header('Location: ../index.php?page=login');
    exit;
}

