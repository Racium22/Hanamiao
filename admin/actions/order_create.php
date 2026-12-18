<?php
declare(strict_types=1);

/**
 * FILE: admin/actions/order_create.php
 * Xử lý nhân viên lập đơn hàng mới từ khu vực Quản trị (DonHang + ChiTietDonHang).
 * Giá bán và tổng tiền được tính lại 100% ở phía server từ LichSuGia.
 */

// Nạp các file cấu hình, kết nối CSDL, phân quyền RBAC và hàm tiện ích
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/permission.php';
require_once __DIR__ . '/../../functions/helpers.php';

// Yêu cầu đăng nhập quản trị và kiểm tra quyền cập nhật/lập đơn hàng
requireAdminLogin('../login.php');
requirePermission('order.update', null, '../index.php?page=orders');

$backCreateUrl = '../index.php?page=orders&create=1';

// Chỉ chấp nhận yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $backCreateUrl);
    exit;
}

// Kiểm tra mã chống giả mạo yêu cầu CSRF
if (!verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    setFlash('error', 'Phiên biểu mẫu không hợp lệ. Vui lòng thử lại.');
    header('Location: ' . $backCreateUrl);
    exit;
}

// Đọc dữ liệu thông tin khách hàng, người nhận và thời gian giao từ biểu mẫu
$old = [
    'ten_khach' => trim((string)($_POST['ten_khach'] ?? '')),
    'sdt_khach' => preg_replace('/\s+/', '', trim((string)($_POST['sdt_khach'] ?? ''))),
    'ten_nguoi_nhan' => trim((string)($_POST['ten_nguoi_nhan'] ?? '')),
    'sdt_nguoi_nhan' => preg_replace('/\s+/', '', trim((string)($_POST['sdt_nguoi_nhan'] ?? ''))),
    'dia_chi_giao' => trim((string)($_POST['dia_chi_giao'] ?? '')),
    'ngay_giao' => trim((string)($_POST['ngay_giao'] ?? '')),
    'ghi_chu' => trim((string)($_POST['ghi_chu'] ?? '')),
];

// Gom nhóm danh sách sản phẩm và cộng dồn số lượng nếu chọn trùng mã sản phẩm
$rawProductIds = $_POST['product_ids'] ?? [];
$rawQuantities = $_POST['quantities'] ?? [];
$selectedItems = [];
$oldItems = [];

if (is_array($rawProductIds) && is_array($rawQuantities)) {
    foreach ($rawProductIds as $idx => $rawId) {
        $idSp = (int)$rawId;
        $qty = max(1, (int)($rawQuantities[$idx] ?? 1));
        if ($idSp > 0) {
            $oldItems[] = ['id_sp' => $idSp, 'qty' => $qty];
            $selectedItems[$idSp] = ($selectedItems[$idSp] ?? 0) + $qty;
        }
    }
}
$old['items'] = $oldItems;

// Kiểm tra hợp lệ các trường dữ liệu đầu vào (tên, SĐT, địa chỉ, ngày giao, sản phẩm)
$errors = [];

if ($old['ten_khach'] === '' || mb_strlen($old['ten_khach']) > 120) {
    $errors[] = 'Tên người đặt không hợp lệ (1–120 ký tự).';
}
if (!preg_match('/^0\d{8,10}$/', $old['sdt_khach'])) {
    $errors[] = 'Số điện thoại người đặt không hợp lệ (9–11 số, bắt đầu bằng 0).';
}
if ($old['ten_nguoi_nhan'] === '' || mb_strlen($old['ten_nguoi_nhan']) > 120) {
    $errors[] = 'Tên người nhận không hợp lệ (1–120 ký tự).';
}
if (!preg_match('/^0\d{8,10}$/', $old['sdt_nguoi_nhan'])) {
    $errors[] = 'Số điện thoại người nhận không hợp lệ (9–11 số, bắt đầu bằng 0).';
}
if ($old['dia_chi_giao'] === '' || mb_strlen($old['dia_chi_giao']) > 255) {
    $errors[] = 'Vui lòng nhập địa chỉ giao hoa (tối đa 255 ký tự).';
}

$deliveryTimestamp = strtotime($old['ngay_giao']);
if ($old['ngay_giao'] === '' || $deliveryTimestamp === false) {
    $errors[] = 'Thời gian giao hoa không hợp lệ.';
} elseif ($deliveryTimestamp < (time() - 60)) {
    $errors[] = 'Thời gian giao hoa không được ở trong quá khứ.';
}

if (count($selectedItems) === 0) {
    $errors[] = 'Vui lòng chọn ít nhất 1 sản phẩm với số lượng lớn hơn 0.';
}

// Nếu có lỗi nhập liệu, lưu lại dữ liệu cũ vào session và chuyển hướng về form
if (count($errors) > 0) {
    $_SESSION['admin_order_old'] = $old;
    setFlash('error', $errors[0]);
    header('Location: ' . $backCreateUrl);
    exit;
}

// Chuẩn hóa ngày giao, ghi chú và lấy ID nhân viên đang đăng nhập
$ngayGiaoSql = date('Y-m-d H:i:s', $deliveryTimestamp);
$ghiChuSql = $old['ghi_chu'] !== '' ? mb_substr($old['ghi_chu'], 0, 255) : null;
$currentAdmin = getCurrentAdmin();
$adminId = $currentAdmin !== null ? (int)$currentAdmin['ID_ND'] : null;

// Thực thi lập đơn hàng, kiểm tra giá/tồn kho và trừ kho trong PDO Transaction
$pdo = null;
try {
    $pdo = getConnection();
    // Bắt đầu Transaction: lấy giá bán hiệu lực từ LichSuGia, kiểm tra kho và lập đơn
    $pdo->beginTransaction();

    // Truy vấn thông tin sản phẩm và giá bán hiệu lực hiện tại từ LichSuGia
    $spIds = array_keys($selectedItems);
    $placeholders = implode(',', array_fill(0, count($spIds), '?'));
    $spStmt = $pdo->prepare(
        "SELECT sp.ID_SP, sp.TenSanPham, sp.TrangThai,
                (
                    SELECT g.GiaBan
                    FROM LichSuGia g
                    WHERE g.ID_SP = sp.ID_SP
                      AND g.NgayBatDau <= NOW()
                      AND (g.NgayKetThuc IS NULL OR g.NgayKetThuc > NOW())
                    ORDER BY (g.NgayKetThuc IS NULL) DESC, g.NgayBatDau DESC, g.ID_GB DESC
                    LIMIT 1
                ) AS GiaBanHienTai
         FROM SanPham sp
         WHERE sp.ID_SP IN ({$placeholders})"
    );
    $spStmt->execute($spIds);
    $spMap = [];
    foreach ($spStmt->fetchAll() as $row) {
        $spMap[(int)$row['ID_SP']] = $row;
    }

    // Xác thực trạng thái bán, giá hiệu lực và tính tổng tiền đơn hàng ở phía server
    $orderDetails = [];
    $tongTien = 0.0;

    foreach ($selectedItems as $idSp => $qty) {
        $sp = $spMap[$idSp] ?? null;
        if (!$sp || (int)$sp['TrangThai'] !== 1) {
            $pdo->rollBack();
            $_SESSION['admin_order_old'] = $old;
            setFlash('error', 'Sản phẩm #' . $idSp . ' không tồn tại hoặc đã ngừng bán.');
            header('Location: ' . $backCreateUrl);
            exit;
        }
        if ($sp['GiaBanHienTai'] === null || (float)$sp['GiaBanHienTai'] <= 0) {
            $pdo->rollBack();
            $_SESSION['admin_order_old'] = $old;
            setFlash('error', 'Sản phẩm "' . $sp['TenSanPham'] . '" chưa có giá bán hiệu lực.');
            header('Location: ' . $backCreateUrl);
            exit;
        }

        $donGia = (float)$sp['GiaBanHienTai'];
        $thanhTien = $donGia * $qty;
        $tongTien += $thanhTien;
        $orderDetails[] = [
            'id_sp' => $idSp,
            'so_luong' => $qty,
            'don_gia' => $donGia,
            'thanh_tien' => $thanhTien,
        ];
    }

    // Kiểm tra thành phần bó (ThanhPhanBo) và tồn kho Hoa để duyệt thẳng (không cần duyệt lại)
    $bomCheckStmt = $pdo->prepare(
        "SELECT t.ID_SP, t.ID_H, t.SoBong
         FROM ThanhPhanBo t
         WHERE t.ID_SP IN ({$placeholders}) AND t.TrangThai = 1"
    );
    $bomCheckStmt->execute($spIds);
    $bomByProduct = [];
    foreach ($bomCheckStmt->fetchAll() as $bRow) {
        $bomByProduct[(int)$bRow['ID_SP']][] = [
            'id_h' => (int)$bRow['ID_H'],
            'so_bong' => (int)$bRow['SoBong'],
        ];
    }

    // Tính tổng số bông hoa cần dùng theo định mức BOM của từng sản phẩm
    $missingBomNames = [];
    $requiredFlowers = [];
    foreach ($orderDetails as $detail) {
        $pid = (int)$detail['id_sp'];
        if (empty($bomByProduct[$pid])) {
            $missingBomNames[] = (string)$spMap[$pid]['TenSanPham'];
            continue;
        }
        foreach ($bomByProduct[$pid] as $part) {
            $hid = $part['id_h'];
            $requiredFlowers[$hid] = ($requiredFlowers[$hid] ?? 0) + ($part['so_bong'] * (int)$detail['so_luong']);
        }
    }

    // Khóa dòng Hoa (FOR UPDATE) để kiểm tra đủ tồn kho nguyên liệu hay không
    $shortages = [];
    if (count($missingBomNames) === 0 && count($requiredFlowers) > 0) {
        $lockHoaStmt = $pdo->prepare('SELECT ID_H, TenHoa, SoLuongTon, TrangThai FROM Hoa WHERE ID_H = ? FOR UPDATE');
        foreach ($requiredFlowers as $idH => $need) {
            $lockHoaStmt->execute([$idH]);
            $hoa = $lockHoaStmt->fetch();
            if (!$hoa || (int)$hoa['TrangThai'] !== 1 || (int)$hoa['SoLuongTon'] < $need) {
                $tenHoa = $hoa ? (string)$hoa['TenHoa'] : ('Hoa #' . $idH);
                $ton = $hoa ? (int)$hoa['SoLuongTon'] : 0;
                $shortages[] = $tenHoa . ' (cần ' . $need . ', còn ' . $ton . ')';
            }
        }
    }

    // Xác định có đủ điều kiện duyệt thẳng sang "Đang chuẩn bị" và trừ kho hay không
    $canAutoApprove = ($adminId !== null && count($missingBomNames) === 0 && count($shortages) === 0);

    // Đủ định mức và tồn kho -> tự động trừ tồn kho Hoa và duyệt thẳng sang DangChuanBi
    if ($canAutoApprove) {
        // Trừ tồn kho hoa nguyên liệu và tạo đơn hàng ở trạng thái DangChuanBi
        $deductStmt = $pdo->prepare('UPDATE Hoa SET SoLuongTon = SoLuongTon - ? WHERE ID_H = ?');
        foreach ($requiredFlowers as $idH => $need) {
            $deductStmt->execute([$need, $idH]);
        }

        $insertOrderStmt = $pdo->prepare(
            "INSERT INTO DonHang (
                ID_ND, ID_KhachHang, NgayLapDon, NgayDuyet, TenKhach, SDTKhach, DiaChiGiao,
                NgayGiao, TrangThaiDon, TenNguoiNhan, SDTNguoiNhan, GhiChu, TongTien
             ) VALUES (?, NULL, NOW(), NOW(), ?, ?, ?, ?, 'DangChuanBi', ?, ?, ?, ?)"
        );
        $insertOrderStmt->execute([
            $adminId,
            $old['ten_khach'],
            $old['sdt_khach'],
            $old['dia_chi_giao'],
            $ngayGiaoSql,
            $old['ten_nguoi_nhan'],
            $old['sdt_nguoi_nhan'],
            $ghiChuSql,
            $tongTien,
        ]);
    } else {
        // Kho chưa đủ hoa hoặc sản phẩm chưa có thành phần bó -> để ID_ND = NULL & ChoXacNhan để duyệt sau
        $insertOrderStmt = $pdo->prepare(
            "INSERT INTO DonHang (
                ID_ND, ID_KhachHang, NgayLapDon, TenKhach, SDTKhach, DiaChiGiao,
                NgayGiao, TrangThaiDon, TenNguoiNhan, SDTNguoiNhan, GhiChu, TongTien
             ) VALUES (NULL, NULL, NOW(), ?, ?, ?, ?, 'ChoXacNhan', ?, ?, ?, ?)"
        );
        $insertOrderStmt->execute([
            $old['ten_khach'],
            $old['sdt_khach'],
            $old['dia_chi_giao'],
            $ngayGiaoSql,
            $old['ten_nguoi_nhan'],
            $old['sdt_nguoi_nhan'],
            $ghiChuSql,
            $tongTien,
        ]);
    }

    // Ghi danh sách sản phẩm vào bảng ChiTietDonHang
    $newOrderId = (int)$pdo->lastInsertId();

    $detailStmt = $pdo->prepare(
        'INSERT INTO ChiTietDonHang (ID_DH, ID_SP, SoLuong, DonGia, ThanhTien) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($orderDetails as $detail) {
        $detailStmt->execute([
            $newOrderId,
            $detail['id_sp'],
            $detail['so_luong'],
            $detail['don_gia'],
            $detail['thanh_tien'],
        ]);
    }

    // Xác nhận giao dịch, xóa dữ liệu form tạm và thông báo kết quả (PRG)
    $pdo->commit();
    unset($_SESSION['admin_order_old']);

    $orderCode = '#DH' . str_pad((string)$newOrderId, 4, '0', STR_PAD_LEFT);
    if ($canAutoApprove) {
        setFlash('success', 'Đã lập đơn hàng ' . $orderCode . ' và chuyển thẳng sang "Đang chuẩn bị" (đã tự động trừ tồn kho hoa).');
    } elseif (count($missingBomNames) > 0) {
        setFlash('success', 'Đã lập đơn hàng ' . $orderCode . ' ở trạng thái "Chờ xác nhận" vì sản phẩm chưa có thành phần bó: ' . implode(', ', $missingBomNames) . '.');
    } else {
        setFlash('success', 'Đã lập đơn hàng ' . $orderCode . ' ở trạng thái "Chờ xác nhận" do kho hiện chưa đủ hoa (' . implode('; ', $shortages) . '). Hãy nhập thêm hoa rồi duyệt đơn.');
    }
    header('Location: ../index.php?page=orders&view=' . $newOrderId);
    exit;
} catch (PDOException $exception) {
    // Hoàn tác giao dịch nếu có lỗi CSDL, giữ lại dữ liệu form và chuyển hướng
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Hanamiao Admin Order Create] ' . $exception->getMessage());
    $_SESSION['admin_order_old'] = $old;
    setFlash('error', 'Không thể lập đơn hàng. Vui lòng thử lại.');
    header('Location: ' . $backCreateUrl);
    exit;
}
