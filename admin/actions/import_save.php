<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/import_save.php
 * Lập PhieuNhap + ChiTietPhieuNhap và cộng Hoa.SoLuongTon trong PDO Transaction.
 */

// Nạp các file cấu hình, kết nối CSDL, phân quyền RBAC và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị và kiểm tra quyền lập phiếu nhập kho
requireAdminLogin('../login.php');
requirePermission('import.manage', null, '../index.php?page=dashboard');

// Chỉ chấp nhận yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=imports');
    exit;
}

// Kiểm tra mã chống giả mạo yêu cầu CSRF
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ.');
    header('Location: ../index.php?page=imports');
    exit;
}

// Đọc thông tin nhân viên lập phiếu, nhà cung cấp và danh sách dòng hoa nhập
$currentAdmin = getCurrentAdmin();
$idNcc = filter_input(INPUT_POST, 'id_ncc', FILTER_VALIDATE_INT) ?: 0;
$idHoaArr = $_POST['id_h'] ?? [];
$qtyArr = $_POST['so_luong'] ?? [];
$priceArr = $_POST['gia_nhap'] ?? [];

if ($idNcc <= 0 || !is_array($idHoaArr) || !is_array($qtyArr) || !is_array($priceArr)) {
    setFlash('error', 'Vui lòng chọn nhà cung cấp và ít nhất 1 dòng hoa nhập.');
    header('Location: ../index.php?page=imports');
    exit;
}

// Lọc và chuẩn hóa các dòng chi tiết phiếu nhập hợp lệ (số lượng > 0, giá nhập >= 0)
$lines = [];
$count = count($idHoaArr);
for ($i = 0; $i < $count; $i++) {
    $idH = (int)($idHoaArr[$i] ?? 0);
    $qty = (int)($qtyArr[$i] ?? 0);
    $gia = (float)($priceArr[$i] ?? -1);
    if ($idH <= 0 || $qty <= 0 || $gia < 0) {
        continue;
    }
    $lines[] = [
        'ID_H' => $idH,
        'SoLuong' => $qty,
        'GiaNhap' => $gia,
        'ThanhTien' => $qty * $gia,
    ];
}

if (count($lines) === 0) {
    setFlash('error', 'Không có dòng hoa hợp lệ (số lượng phải > 0 và giá nhập >= 0).');
    header('Location: ../index.php?page=imports');
    exit;
}

// Thực thi lưu phiếu nhập và cộng tồn kho hoa trong PDO Transaction
$pdo = null;
try {
    $pdo = getConnection();
    // Bắt đầu Transaction: ghi phiếu nhập, chi tiết lô (phục vụ FIFO) và cộng tồn kho Hoa
    $pdo->beginTransaction();

    // Kiểm tra nhà cung cấp có tồn tại trong CSDL
    $nccCheck = $pdo->prepare('SELECT COUNT(*) FROM NhaCungCap WHERE ID_NCC = ?');
    $nccCheck->execute([$idNcc]);
    if ((int)$nccCheck->fetchColumn() === 0) {
        $pdo->rollBack();
        setFlash('error', 'Nhà cung cấp không tồn tại.');
        header('Location: ../index.php?page=imports');
        exit;
    }

    // Tạo bản ghi phiếu nhập mới
    $pnStmt = $pdo->prepare('INSERT INTO PhieuNhap (ID_ND, ID_NCC, NgayLapPhieu) VALUES (?, ?, NOW())');
    $pnStmt->execute([(int)$currentAdmin['ID_ND'], $idNcc]);
    $newPnId = (int)$pdo->lastInsertId();

    // Chuẩn bị truy vấn khóa dòng hoa (FOR UPDATE), thêm chi tiết nhập và cộng tồn kho
    $hoaCheck = $pdo->prepare('SELECT ID_H FROM Hoa WHERE ID_H = ? FOR UPDATE');
    $ctStmt = $pdo->prepare(
        'INSERT INTO ChiTietPhieuNhap (ID_PN, ID_H, SoLuong, SoLuongCon, GiaNhap, ThanhTien) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $updateStockStmt = $pdo->prepare('UPDATE Hoa SET SoLuongTon = SoLuongTon + ? WHERE ID_H = ?');

    // Duyệt từng dòng hoa nhập: xác thực tồn tại, ghi ChiTietPhieuNhap và cộng Hoa.SoLuongTon
    foreach ($lines as $line) {
        $hoaCheck->execute([$line['ID_H']]);
        if (!$hoaCheck->fetch()) {
            $pdo->rollBack();
            setFlash('error', 'Loại hoa #' . $line['ID_H'] . ' không tồn tại trong kho.');
            header('Location: ../index.php?page=imports');
            exit;
        }

        $ctStmt->execute([
            $newPnId,
            $line['ID_H'],
            $line['SoLuong'],
            $line['SoLuong'],
            $line['GiaNhap'],
            $line['ThanhTien'],
        ]);
        $updateStockStmt->execute([$line['SoLuong'], $line['ID_H']]);
    }

    // Xác nhận giao dịch và chuyển hướng xem chi tiết phiếu nhập vừa tạo (PRG)
    $pdo->commit();
    setFlash('success', 'Đã lưu Phiếu nhập #PN' . str_pad((string)$newPnId, 4, '0', STR_PAD_LEFT) . ' và cộng tồn kho thành công.');
    header('Location: ../index.php?page=imports&view=' . $newPnId);
    exit;
} catch (PDOException $exception) {
    // Hoàn tác giao dịch nếu có lỗi CSDL và ghi log
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Import Save] ' . $exception->getMessage());
    setFlash('error', 'Có lỗi xảy ra khi lưu phiếu nhập kho.');
    header('Location: ../index.php?page=imports');
    exit;
}

