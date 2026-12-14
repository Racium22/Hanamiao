<?php
declare(strict_types=1);

/**
 * FILE: actions/address_save.php
 * Xử lý thêm / sửa / đặt mặc định / xóa Sổ địa chỉ người dùng (chuẩn Shopee, PDO Transaction).
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/helpers.php';

initSession();
requireLogin('../index.php?page=login');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=addresses');
    exit;
}

if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=addresses');
    exit;
}

$currentUser = getCurrentUser();
$idNd = (int)($currentUser['ID_ND'] ?? 0);
$action = trim((string)($_POST['action'] ?? 'save'));
$idDc = filter_input(INPUT_POST, 'id_dc', FILTER_VALIDATE_INT) ?: 0;

$pdo = null;
try {
    $pdo = getConnection();

    if ($action === 'set_default') {
        if ($idDc <= 0) {
            setFlash('error', 'Địa chỉ không hợp lệ.');
            header('Location: ../index.php?page=addresses');
            exit;
        }
        $pdo->beginTransaction();
        $chk = $pdo->prepare('SELECT ID_DC FROM DiaChiNguoiDung WHERE ID_DC = ? AND ID_ND = ? LIMIT 1');
        $chk->execute([$idDc, $idNd]);
        if (!$chk->fetch()) {
            $pdo->rollBack();
            setFlash('error', 'Không tìm thấy địa chỉ thuộc tài khoản của bạn.');
            header('Location: ../index.php?page=addresses');
            exit;
        }
        $pdo->prepare('UPDATE DiaChiNguoiDung SET MacDinh = 0 WHERE ID_ND = ?')->execute([$idNd]);
        $pdo->prepare('UPDATE DiaChiNguoiDung SET MacDinh = 1 WHERE ID_DC = ? AND ID_ND = ?')->execute([$idDc, $idNd]);
        $pdo->commit();
        setFlash('success', 'Đã đặt địa chỉ mặc định mới.');
        header('Location: ../index.php?page=addresses');
        exit;
    }

    if ($action === 'delete') {
        if ($idDc <= 0) {
            setFlash('error', 'Địa chỉ không hợp lệ.');
            header('Location: ../index.php?page=addresses');
            exit;
        }
        $pdo->beginTransaction();
        $chk = $pdo->prepare('SELECT ID_DC, MacDinh FROM DiaChiNguoiDung WHERE ID_DC = ? AND ID_ND = ? FOR UPDATE');
        $chk->execute([$idDc, $idNd]);
        $row = $chk->fetch();
        if (!$row) {
            $pdo->rollBack();
            setFlash('error', 'Không tìm thấy địa chỉ cần xóa.');
            header('Location: ../index.php?page=addresses');
            exit;
        }
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM DiaChiNguoiDung WHERE ID_ND = ?');
        $cntStmt->execute([$idNd]);
        $totalAddresses = (int)$cntStmt->fetchColumn();

        // Quy tắc Shopee: không xóa địa chỉ mặc định nếu vẫn còn địa chỉ khác
        if ((int)$row['MacDinh'] === 1 && $totalAddresses > 1) {
            $pdo->rollBack();
            setFlash('error', 'Không thể xóa địa chỉ đang đặt mặc định. Hãy đặt địa chỉ khác làm mặc định trước khi xóa.');
            header('Location: ../index.php?page=addresses');
            exit;
        }

        $pdo->prepare('DELETE FROM DiaChiNguoiDung WHERE ID_DC = ? AND ID_ND = ?')->execute([$idDc, $idNd]);
        $pdo->commit();
        setFlash('success', 'Đã xóa địa chỉ khỏi sổ địa chỉ.');
        header('Location: ../index.php?page=addresses');
        exit;
    }

    // Lưu (thêm mới hoặc cập nhật)
    $ten = trim((string)($_POST['ten_nguoi_lien_he'] ?? ''));
    $sdt = preg_replace('/\s+/', '', trim((string)($_POST['sdt'] ?? '')));
    $diaChi = trim((string)($_POST['dia_chi_chi_tiet'] ?? ''));
    $loai = trim((string)($_POST['loai_dia_chi'] ?? 'NhaRieng'));
    $macDinh = isset($_POST['mac_dinh']) && (string)$_POST['mac_dinh'] === '1' ? 1 : 0;

    if (!in_array($loai, ['NhaRieng', 'VanPhong'], true)) {
        $loai = 'NhaRieng';
    }

    $backUrl = '../index.php?page=addresses' . ($idDc > 0 ? '&edit=' . $idDc : '');

    if ($ten === '' || mb_strlen($ten) > 120) {
        setFlash('error', 'Vui lòng nhập Họ tên liên hệ hợp lệ.');
        header('Location: ' . $backUrl);
        exit;
    }
    if (!preg_match('/^0\d{8,10}$/', $sdt)) {
        setFlash('error', 'Số điện thoại không hợp lệ (9–11 chữ số, bắt đầu bằng 0).');
        header('Location: ' . $backUrl);
        exit;
    }
    if ($diaChi === '' || mb_strlen($diaChi) > 255) {
        setFlash('error', 'Vui lòng nhập Địa chỉ chi tiết đầy đủ.');
        header('Location: ' . $backUrl);
        exit;
    }

    $pdo->beginTransaction();

    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM DiaChiNguoiDung WHERE ID_ND = ?');
    $cntStmt->execute([$idNd]);
    $existingCount = (int)$cntStmt->fetchColumn();

    if ($idDc === 0) {
        // Địa chỉ đầu tiên luôn tự động là mặc định
        if ($existingCount === 0) {
            $macDinh = 1;
        }
        if ($macDinh === 1) {
            $pdo->prepare('UPDATE DiaChiNguoiDung SET MacDinh = 0 WHERE ID_ND = ?')->execute([$idNd]);
        }
        $ins = $pdo->prepare(
            'INSERT INTO DiaChiNguoiDung (ID_ND, TenNguoiLienHe, SDT, DiaChiChiTiet, LoaiDiaChi, MacDinh)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$idNd, $ten, $sdt, $diaChi, $loai, $macDinh]);
        $pdo->commit();
        setFlash('success', 'Đã thêm địa chỉ mới vào sổ địa chỉ.');
    } else {
        $chk = $pdo->prepare('SELECT ID_DC, MacDinh FROM DiaChiNguoiDung WHERE ID_DC = ? AND ID_ND = ? FOR UPDATE');
        $chk->execute([$idDc, $idNd]);
        $oldRow = $chk->fetch();
        if (!$oldRow) {
            $pdo->rollBack();
            setFlash('error', 'Không tìm thấy địa chỉ thuộc tài khoản của bạn.');
            header('Location: ../index.php?page=addresses');
            exit;
        }
        // Nếu đang là mặc định duy nhất thì giữ MacDinh = 1
        if ((int)$oldRow['MacDinh'] === 1 && $macDinh === 0) {
            $macDinh = 1;
        }
        if ($macDinh === 1) {
            $pdo->prepare('UPDATE DiaChiNguoiDung SET MacDinh = 0 WHERE ID_ND = ?')->execute([$idNd]);
        }
        $upd = $pdo->prepare(
            'UPDATE DiaChiNguoiDung
             SET TenNguoiLienHe = ?, SDT = ?, DiaChiChiTiet = ?, LoaiDiaChi = ?, MacDinh = ?
             WHERE ID_DC = ? AND ID_ND = ?'
        );
        $upd->execute([$ten, $sdt, $diaChi, $loai, $macDinh, $idDc, $idNd]);
        $pdo->commit();
        setFlash('success', 'Đã cập nhật địa chỉ thành công.');
    }
} catch (PDOException $exception) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Address Save] ' . $exception->getMessage());
    setFlash('error', 'Không thể lưu địa chỉ lúc này.');
}

header('Location: ../index.php?page=addresses');
exit;

