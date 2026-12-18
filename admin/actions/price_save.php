<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/price_save.php
 * Xử lý lưu Lịch sử giá bán (LichSuGia) trong PDO Transaction:
 * - Nếu sản phẩm đã có giá đang áp dụng (NgayKetThuc IS NULL): tự động lấy NOW()
 *   để kết thúc mức giá cũ và mở mức giá mới với NgayBatDau = NOW(), NgayKetThuc = NULL.
 * - Nếu chưa có mức giá đang mở: nhận NgayBatDau người dùng nhập (mặc định NOW()), NgayKetThuc = NULL.
 */

// Nạp các module xác thực, kết nối CSDL, phân quyền RBAC và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị và quyền quản lý giá bán
requireAdminLogin('../login.php');
requirePermission('price.manage', null, '../index.php?page=dashboard');

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=product_prices');
    exit;
}

// Xác định URL quay lại (trang chi tiết sản phẩm hoặc trang quản lý giá)
$idSp = filter_input(INPUT_POST, 'id_sp', FILTER_VALIDATE_INT) ?: 0;
$returnTo = trim((string)($_POST['return_to'] ?? ''));
$customBack = sanitizeAdminBackUrl((string)($_POST['back_url'] ?? ''));
if ($returnTo === 'product_detail' && $idSp > 0) {
    $backUrl = '../index.php?page=product_detail&sp=' . $idSp . '&tab=price'
        . ($customBack !== '' ? '&back=' . urlencode($customBack) : '');
} else {
    $backUrl = '../index.php?page=product_prices' . ($idSp > 0 ? '&sp=' . $idSp : '');
}

// Xác thực CSRF token chống giả mạo yêu cầu
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ' . $backUrl);
    exit;
}

// Đọc và kiểm tra hợp lệ dữ liệu giá bán và ngày bắt đầu
$rawGia = trim((string)($_POST['gia_ban'] ?? ''));
if ($idSp <= 0 || $rawGia === '' || !is_numeric($rawGia) || (float)$rawGia <= 0) {
    setFlash('error', 'Vui lòng nhập mức giá bán hợp lệ (lớn hơn 0 đ).');
    header('Location: ' . $backUrl);
    exit;
}
$giaBan = round((float)$rawGia);
$rawStart = trim((string)($_POST['ngay_bat_dau'] ?? ''));

// Thực thi Transaction đóng giá cũ (nếu có) và chèn bản ghi giá mới vào LichSuGia
$pdo = null;
try {
    $pdo = getConnection();
    $pdo->beginTransaction();

    // Kiểm tra sản phẩm tồn tại trong CSDL
    $spCheck = $pdo->prepare('SELECT TenSanPham FROM SanPham WHERE ID_SP = ?');
    $spCheck->execute([$idSp]);
    $spRow = $spCheck->fetch();
    if (!$spRow) {
        $pdo->rollBack();
        setFlash('error', 'Sản phẩm không tồn tại.');
        header('Location: ../index.php?page=product_prices');
        exit;
    }

    // Khóa các dòng giá đang mở (NgayKetThuc IS NULL) của sản phẩm này
    $openStmt = $pdo->prepare('SELECT ID_GB FROM LichSuGia WHERE ID_SP = ? AND NgayKetThuc IS NULL FOR UPDATE');
    $openStmt->execute([$idSp]);
    $openRows = $openStmt->fetchAll();

    if (count($openRows) > 0) {
        // Lấy một mốc thời gian duy nhất từ MySQL để đóng giá cũ và mở giá mới khớp tuyệt đối
        $now = (string)$pdo->query('SELECT NOW()')->fetchColumn();

        $closeStmt = $pdo->prepare('UPDATE LichSuGia SET NgayKetThuc = ? WHERE ID_SP = ? AND NgayKetThuc IS NULL');
        $closeStmt->execute([$now, $idSp]);

        $insertStmt = $pdo->prepare(
            'INSERT INTO LichSuGia (ID_SP, GiaBan, NgayBatDau, NgayKetThuc) VALUES (?, ?, ?, NULL)'
        );
        $insertStmt->execute([$idSp, $giaBan, $now]);
        $msg = 'Đã đóng mức giá cũ theo thời điểm hiện tại và áp dụng giá mới ' . formatMoney($giaBan) . '.';
    } else {
        // Đợt giá đầu tiên -> cho phép nhập NgayBatDau (mặc định NOW()), NgayKetThuc = NULL
        $startSql = null;
        if ($rawStart !== '') {
            $ts = strtotime($rawStart);
            if ($ts === false) {
                $pdo->rollBack();
                setFlash('error', 'Ngày bắt đầu không hợp lệ.');
                header('Location: ' . $backUrl);
                exit;
            }
            if ($ts < (time() - 60)) {
                $pdo->rollBack();
                setFlash('error', 'Thời điểm bắt đầu áp dụng giá không được ở trong quá khứ.');
                header('Location: ' . $backUrl);
                exit;
            }
            $startSql = date('Y-m-d H:i:s', $ts);
        }

        if ($startSql !== null) {
            $insertStmt = $pdo->prepare(
                'INSERT INTO LichSuGia (ID_SP, GiaBan, NgayBatDau, NgayKetThuc) VALUES (?, ?, ?, NULL)'
            );
            $insertStmt->execute([$idSp, $giaBan, $startSql]);
        } else {
            $insertStmt = $pdo->prepare(
                'INSERT INTO LichSuGia (ID_SP, GiaBan, NgayBatDau, NgayKetThuc) VALUES (?, ?, NOW(), NULL)'
            );
            $insertStmt->execute([$idSp, $giaBan]);
        }
        $msg = 'Đã thiết lập giá bán ' . formatMoney($giaBan) . ' cho "' . $spRow['TenSanPham'] . '".';
    }

    // Xác nhận giao dịch và chuyển hướng theo mẫu PRG
    $pdo->commit();
    setFlash('success', $msg);
    if ($customBack !== '') {
        header('Location: ../' . $customBack);
        exit;
    }
} catch (PDOException $exception) {
    // Hoàn tác giao dịch nếu xảy ra lỗi CSDL và ghi log
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Price Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu lịch sử giá bán.');
}

// Chuyển hướng về trang trước theo mẫu PRG
header('Location: ' . $backUrl);
exit;

