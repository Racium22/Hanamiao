<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/user_save.php
 * Xử lý đăng ký / cập nhật / khóa mở tài khoản NguoiDung theo chuẩn LAB_DangKy & TX05 + RBAC.
 * Lưu ý: Không thay đổi Session Admin hiện tại khi tạo tài khoản mới.
 */

// Nạp các module xác thực, kết nối CSDL, phân quyền RBAC và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị và quyền quản lý người dùng
requireAdminLogin('../login.php');
requirePermission('user.manage', null, '../index.php?page=dashboard');

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=users');
    exit;
}

// Xác thực CSRF token chống giả mạo yêu cầu
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=users');
    exit;
}

// Lấy thông tin quản trị viên hiện tại, loại thao tác và mã người dùng mục tiêu
$currentAdmin = getCurrentAdmin();
$action = trim((string)($_POST['action'] ?? 'save'));
$idNd = filter_input(INPUT_POST, 'id_nd', FILTER_VALIDATE_INT) ?: 0;

// Thực thi thao tác CSDL cho bảng NguoiDung
try {
    $pdo = getConnection();

    // Xử lý khóa/mở khóa tài khoản (chặn tự khóa tài khoản đang đăng nhập)
    if ($action === 'toggle') {
        if ($idNd <= 0) {
            setFlash('error', 'Mã người dùng không hợp lệ.');
        } elseif ($idNd === (int)$currentAdmin['ID_ND']) {
            setFlash('error', 'Không thể tự khóa tài khoản đang đăng nhập.');
        } else {
            $stmt = $pdo->prepare('UPDATE NguoiDung SET TrangThai = IF(TrangThai = 1, 0, 1) WHERE ID_ND = ?');
            $stmt->execute([$idNd]);
            setFlash('success', 'Đã cập nhật trạng thái tài khoản.');
        }
        header('Location: ../index.php?page=users');
        exit;
    }

    // Đọc dữ liệu tài khoản từ biểu mẫu POST
    $tenNd = trim((string)($_POST['ten_nd'] ?? ''));
    $tenDangNhap = trim((string)($_POST['ten_dang_nhap'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $matKhau = (string)($_POST['mat_khau'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
    $maVaiTro = trim((string)($_POST['ma_vai_tro'] ?? ($_POST['quyen'] ?? 'nhanvien')));
    $trangThai = ((int)($_POST['trang_thai'] ?? 1)) === 1 ? 1 : 0;

    $backUrl = '../index.php?page=users' . ($idNd > 0 ? '&edit=' . $idNd : '');

    // Kiểm tra các trường bắt buộc và định dạng Email
    if ($tenNd === '' || $tenDangNhap === '' || $email === '') {
        setFlash('error', 'Vui lòng nhập đầy đủ Họ tên, Tên đăng nhập và Email.');
        header('Location: ' . $backUrl);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setFlash('error', 'Địa chỉ Email không đúng định dạng.');
        header('Location: ' . $backUrl);
        exit;
    }

    // Kiểm tra vai trò hợp lệ từ bảng VaiTro (không cho gán guest)
    $roleStmt = $pdo->prepare("SELECT MaVaiTro FROM VaiTro WHERE MaVaiTro = ? AND MaVaiTro <> 'guest' LIMIT 1");
    $roleStmt->execute([$maVaiTro]);
    if (!$roleStmt->fetchColumn()) {
        setFlash('error', 'Vai trò được chọn không hợp lệ.');
        header('Location: ' . $backUrl);
        exit;
    }

    // Chặn quản trị viên tự khóa hoặc tự đổi vai trò tài khoản đang đăng nhập
    if ($idNd === (int)$currentAdmin['ID_ND'] && ($trangThai === 0 || $maVaiTro !== (string)$currentAdmin['MaVaiTro'])) {
        setFlash('error', 'Không thể tự khóa hoặc tự đổi vai trò tài khoản đang đăng nhập.');
        header('Location: ' . $backUrl);
        exit;
    }

    // Kiểm tra trùng TenDangNhap và trùng Email
    $dupUser = $pdo->prepare('SELECT COUNT(*) FROM NguoiDung WHERE TenDangNhap = ? AND ID_ND <> ?');
    $dupUser->execute([$tenDangNhap, $idNd]);
    if ((int)$dupUser->fetchColumn() > 0) {
        setFlash('error', 'Tên đăng nhập "' . $tenDangNhap . '" đã tồn tại.');
        header('Location: ' . $backUrl);
        exit;
    }

    $dupEmail = $pdo->prepare('SELECT COUNT(*) FROM NguoiDung WHERE Email = ? AND ID_ND <> ?');
    $dupEmail->execute([$email, $idNd]);
    if ((int)$dupEmail->fetchColumn() > 0) {
        setFlash('error', 'Email "' . $email . '" đã tồn tại ở tài khoản khác.');
        header('Location: ' . $backUrl);
        exit;
    }

    // Tạo mới tài khoản (bắt buộc nhập mật khẩu) hoặc cập nhật tài khoản hiện có
    if ($idNd === 0) {
        if (mb_strlen($matKhau) < 6) {
            setFlash('error', 'Mật khẩu tạo mới phải có ít nhất 6 ký tự.');
            header('Location: ../index.php?page=users');
            exit;
        }
        if ($matKhau !== $confirmPassword) {
            setFlash('error', 'Hai mật khẩu nhập lại không giống nhau.');
            header('Location: ../index.php?page=users');
            exit;
        }
        $hash = password_hash($matKhau, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO NguoiDung (TenND, TenDangNhap, Email, MatKhau, MaVaiTro, TrangThai)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$tenNd, $tenDangNhap, $email, $hash, $maVaiTro, $trangThai]);
        setFlash('success', 'Đã đăng ký tài khoản "' . $tenDangNhap . '" thành công.');
    } else {
        // Cập nhật tài khoản: kiểm tra 2 chiều mật khẩu mới và xác nhận mật khẩu
        if ($matKhau === '' && $confirmPassword !== '') {
            setFlash('error', 'Bạn đã nhập ô "Nhập lại mật khẩu" nhưng chưa nhập "Mật khẩu mới". Vui lòng kiểm tra lại.');
            header('Location: ' . $backUrl);
            exit;
        }
        $passwordChanged = false;
        if ($matKhau !== '') {
            if (mb_strlen($matKhau) < 6) {
                setFlash('error', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
                header('Location: ' . $backUrl);
                exit;
            }
            if ($matKhau !== $confirmPassword) {
                setFlash('error', 'Hai mật khẩu mới không khớp nhau.');
                header('Location: ' . $backUrl);
                exit;
            }
            $hash = password_hash($matKhau, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'UPDATE NguoiDung
                 SET TenND = ?, TenDangNhap = ?, Email = ?, MatKhau = ?, MaVaiTro = ?, TrangThai = ?
                 WHERE ID_ND = ?'
            );
            $stmt->execute([$tenNd, $tenDangNhap, $email, $hash, $maVaiTro, $trangThai, $idNd]);
            $passwordChanged = true;
        } else {
            // Để trống cả 2 ô mật khẩu -> giữ nguyên mật khẩu cũ (TX05)
            $stmt = $pdo->prepare(
                'UPDATE NguoiDung
                 SET TenND = ?, TenDangNhap = ?, Email = ?, MaVaiTro = ?, TrangThai = ?
                 WHERE ID_ND = ?'
            );
            $stmt->execute([$tenNd, $tenDangNhap, $email, $maVaiTro, $trangThai, $idNd]);
        }
        // Làm mới thông tin Session nếu đang tự sửa hồ sơ của chính mình
        if ($idNd === (int)$currentAdmin['ID_ND']) {
            refreshSessionUser(['TenND' => $tenNd, 'TenDangNhap' => $tenDangNhap, 'Email' => $email]);
        }
        setFlash('success', $passwordChanged ? 'Đã cập nhật thông tin và đổi mật khẩu tài khoản.' : 'Đã cập nhật thông tin tài khoản.');
    }
} catch (PDOException $exception) {
    // Ghi log lỗi CSDL và thông báo cho người dùng
    error_log('[Hanamiao User Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu thông tin người dùng.');
}

// Chuyển hướng về trang quản lý người dùng theo mẫu PRG
header('Location: ../index.php?page=users');
exit;
