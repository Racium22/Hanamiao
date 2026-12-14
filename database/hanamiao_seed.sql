-- ============================================================================
-- FILE: database/hanamiao_seed.sql
-- Dữ liệu mẫu khởi đầu cho 18 bảng của dự án Hanamiao (RBAC 5 bảng)
-- Tài khoản mẫu (đã băm bằng password_hash):
--   1. Quản trị viên: TenDangNhap = admin     | Email = admin@hanamiao.local     | MatKhau = admin123
--   2. Quản lý:       TenDangNhap = quanly    | Email = quanly@hanamiao.local    | MatKhau = ql123456
--   3. Nhân viên:     TenDangNhap = nhanvien  | Email = nhanvien@hanamiao.local  | MatKhau = nv123456
--   4. Khách hàng:    TenDangNhap = khachhang | Email = khachhang@hanamiao.local | MatKhau = kh123456
-- ============================================================================

USE `hanamiao_db`;
SET NAMES utf8mb4;

-- 1. VaiTro (5 vai trò chuẩn RBAC)
INSERT INTO `VaiTro` (`MaVaiTro`, `TenVaiTro`, `MoTa`) VALUES
('admin', 'Quản trị viên', 'Toàn quyền hệ thống theo mã PHP, quản trị tài khoản, phân quyền và menu'),
('quanly', 'Quản lý cửa hàng', 'Quản lý toàn bộ nghiệp vụ bán hàng, sản phẩm, giá, kho hoa và xem báo cáo thống kê'),
('nhanvien', 'Nhân viên', 'Vận hành đơn hàng, xem sản phẩm/kho hoa, lập phiếu nhập và ghi nhận hao hụt'),
('khachhang', 'Khách hàng', 'Thành viên mua hoa trên Storefront, quản lý thông tin cá nhân và tra cứu đơn'),
('guest', 'Khách vãng lai', 'Người truy cập chưa đăng nhập trên Storefront')
ON DUPLICATE KEY UPDATE
    `TenVaiTro` = VALUES(`TenVaiTro`),
    `MoTa` = VALUES(`MoTa`);

-- 2. Quyen (23 mã quyền nghiệp vụ chuẩn module.action + public)
INSERT INTO `Quyen` (`MaQuyen`, `TenQuyen`, `MoTa`) VALUES
('public', 'Truy cập công khai', 'Mọi người kể cả khách vãng lai đều được phép truy cập'),
('dashboard.view', 'Xem tổng quan', 'Truy cập màn hình Tổng quan (Dashboard) khu vực quản trị'),
('notification.view', 'Xem & xử lý thông báo', 'Xem trung tâm thông báo và đánh dấu đã đọc'),
('order.view', 'Xem đơn hàng', 'Xem danh sách và chi tiết đơn đặt hoa'),
('order.update', 'Xử lý đơn hàng', 'Duyệt, chuyển trạng thái và hủy đơn hàng (trừ/hoàn kho)'),
('order.report', 'Báo cáo thống kê', 'Xem thống kê doanh thu, đơn hàng, nhập kho và hao hụt'),
('product.view', 'Xem sản phẩm', 'Xem danh sách sản phẩm và loại sản phẩm'),
('product.create', 'Thêm sản phẩm', 'Thêm mới sản phẩm và loại sản phẩm'),
('product.update', 'Sửa sản phẩm', 'Cập nhật thông tin sản phẩm và loại sản phẩm'),
('product.delete', 'Khóa/Ẩn sản phẩm', 'Ngừng kinh doanh hoặc khóa sản phẩm và loại sản phẩm'),
('product.search', 'Tìm kiếm sản phẩm', 'Tìm kiếm và lọc sản phẩm trên cửa hàng'),
('bom.manage', 'Quản lý thành phần bó', 'Thiết lập định mức hoa nguyên liệu cho từng sản phẩm'),
('price.manage', 'Quản lý lịch sử giá', 'Thiết lập đợt giá mới và tự động đóng giá cũ'),
('flower.view', 'Xem kho hoa', 'Xem tồn kho hoa tươi và danh mục loại hoa'),
('flower.create', 'Thêm hoa nguyên liệu', 'Thêm mới loại hoa và hoa tươi nguyên liệu'),
('flower.update', 'Sửa hoa nguyên liệu', 'Cập nhật thông tin hoa và loại hoa'),
('flower.delete', 'Khóa/Ẩn hoa nguyên liệu', 'Ngừng sử dụng hoa hoặc loại hoa'),
('supplier.manage', 'Quản lý nhà cung cấp', 'Thêm, sửa, khóa nhà cung cấp hoa tươi'),
('import.manage', 'Quản lý phiếu nhập kho', 'Lập và xem chi tiết phiếu nhập hoa tươi'),
('wastage.manage', 'Quản lý hao hụt hoa', 'Ghi nhận và theo dõi phiếu hao hụt hoa hỏng'),
('user.manage', 'Quản lý người dùng', 'Đăng ký, cập nhật và khóa/mở tài khoản hệ thống'),
('menu.manage', 'Quản lý menu đa cấp', 'Thêm, sửa, xóa và gán quyền cho menu đa cấp'),
('permission.manage', 'Quản lý phân quyền', 'Cấp và thu hồi quyền cho vai trò (chỉ dành cho Admin)')
ON DUPLICATE KEY UPDATE
    `TenQuyen` = VALUES(`TenQuyen`),
    `MoTa` = VALUES(`MoTa`);

-- 3. VaiTroQuyen (phân quyền mặc định theo vai trò; admin toàn quyền theo mã PHP)
INSERT IGNORE INTO `VaiTroQuyen` (`MaVaiTro`, `MaQuyen`) VALUES
-- Khách vãng lai (guest)
('guest', 'public'),
('guest', 'product.view'),
('guest', 'product.search'),

-- Khách hàng thành viên (khachhang)
('khachhang', 'public'),
('khachhang', 'product.view'),
('khachhang', 'product.search'),

-- Nhân viên (nhanvien): vận hành đơn hàng, xem SP/kho, nhập kho, hao hụt
-- (chưa có order.report, product.create/update/delete, flower.create/update/delete, user/menu/permission)
('nhanvien', 'public'),
('nhanvien', 'dashboard.view'),
('nhanvien', 'notification.view'),
('nhanvien', 'order.view'),
('nhanvien', 'order.update'),
('nhanvien', 'product.view'),
('nhanvien', 'product.search'),
('nhanvien', 'flower.view'),
('nhanvien', 'import.manage'),
('nhanvien', 'wastage.manage'),

-- Quản lý cửa hàng (quanly): toàn bộ nghiệp vụ + thống kê order.report, trừ user/menu/permission
('quanly', 'public'),
('quanly', 'dashboard.view'),
('quanly', 'notification.view'),
('quanly', 'order.view'),
('quanly', 'order.update'),
('quanly', 'order.report'),
('quanly', 'product.view'),
('quanly', 'product.create'),
('quanly', 'product.update'),
('quanly', 'product.delete'),
('quanly', 'product.search'),
('quanly', 'bom.manage'),
('quanly', 'price.manage'),
('quanly', 'flower.view'),
('quanly', 'flower.create'),
('quanly', 'flower.update'),
('quanly', 'flower.delete'),
('quanly', 'supplier.manage'),
('quanly', 'import.manage'),
('quanly', 'wastage.manage');

-- 4. NguoiDung
INSERT INTO `NguoiDung` (`ID_ND`, `TenND`, `TenDangNhap`, `Email`, `MatKhau`, `MaVaiTro`, `TrangThai`, `NgayTao`) VALUES
(1, 'Nguyễn Minh Anh', 'admin', 'admin@hanamiao.local', '$2y$10$X4aZQdB.PrJqNgxrDgEKY.lBTnMKI515rPTjwy1C8BDq//ZnODCni', 'admin', 1, '2026-11-20 08:00:00'),
(2, 'Trần Thu Hà', 'nhanvien', 'nhanvien@hanamiao.local', '$2y$10$pxLNeeHTC.bJWg9TZ.uxt.RTRI1xRLE8wrkv6bJnF0ILpC8B1zRGW', 'nhanvien', 1, '2026-11-20 08:15:00'),
(3, 'Lê Minh Hoàng', 'quanly', 'quanly@hanamiao.local', '$2y$10$yH41mGDqSwWKp4pO5VQJyOSNhKyAN5LaQ1FvqCYoGXot6wtZym8qS', 'quanly', 1, '2026-11-22 09:00:00'),
(4, 'Phạm Ngọc Lan', 'khachhang', 'khachhang@hanamiao.local', '$2y$10$V6/ZodPBfBHZZHSvfq/.g.VLciAbA9l8P8u8ZhIop1rI7i90TQI8.', 'khachhang', 1, '2026-11-25 10:00:00')
ON DUPLICATE KEY UPDATE
    `TenND` = VALUES(`TenND`),
    `Email` = VALUES(`Email`),
    `MaVaiTro` = VALUES(`MaVaiTro`),
    `TrangThai` = VALUES(`TrangThai`);

-- 5. NhaCungCap
INSERT INTO `NhaCungCap` (`ID_NCC`, `TenNCC`, `SDT`, `DiaChi`, `TrangThai`) VALUES
(1, 'Nông trại Hoa Đà Lạt Hasfarm', '02633824947', '450 Nguyên Tử Lực, Phường 8, TP. Đà Lạt', 1),
(2, 'Vườn Hoa Tươi Làng Vạn Thành', '0918456123', '40 Vạn Thành, Phường 5, TP. Đà Lạt', 1),
(3, 'Hoa Nhập Khẩu Phương Nam', '0909321654', '128 Hồ Thị Kỷ, Phường 1, Quận 10, TP.HCM', 1)
ON DUPLICATE KEY UPDATE
    `TenNCC` = VALUES(`TenNCC`),
    `SDT` = VALUES(`SDT`),
    `DiaChi` = VALUES(`DiaChi`);

-- 6. LoaiHoa
INSERT INTO `LoaiHoa` (`ID_LH`, `TenLH`, `TrangThai`) VALUES
(1, 'Hoa Hồng', 1),
(2, 'Hoa Hướng Dương', 1),
(3, 'Hoa Phụ & Lá Trang Trí', 1),
(4, 'Hoa Nhập Khẩu', 1)
ON DUPLICATE KEY UPDATE `TenLH` = VALUES(`TenLH`);

-- 7. Hoa (ảnh hoa thật lưu trong images/hoa/; gồm ca biên tồn thấp = 8, hết tồn = 0)
INSERT INTO `Hoa` (`ID_H`, `TenHoa`, `ID_LH`, `SoLuongTon`, `HinhAnh`, `TrangThai`) VALUES
(1, 'Hoa Hồng Đỏ Đà Lạt', 1, 140, 'images/hoa/hoa-hong-do.jpg', 1),
(2, 'Hoa Hồng Kem Dâu', 1, 85, 'images/hoa/hoa-hong-kem.jpg', 1),
(3, 'Hoa Hướng Dương Lớn', 2, 60, 'images/hoa/hoa-huong-duong.jpg', 1),
(4, 'Hoa Baby Trắng Hà Lan', 3, 95, 'images/hoa/hoa-baby-trang.jpg', 1),
(5, 'Lá Bạc Eucalyptus', 3, 120, 'images/hoa/la-bac-eucalyptus.jpg', 1),
(6, 'Hoa Tulip Hồng Phấn', 4, 8, 'images/hoa/hoa-tulip-hong.jpg', 1),
(7, 'Hoa Mẫu Đơn Phấn', 4, 0, 'images/hoa/hoa-mau-don.jpg', 1),
(8, 'Hoa Cẩm Tú Cầu Xanh', 4, 18, 'images/hoa/hoa-cam-tu-cau.jpg', 1)
ON DUPLICATE KEY UPDATE
    `TenHoa` = VALUES(`TenHoa`),
    `SoLuongTon` = VALUES(`SoLuongTon`),
    `HinhAnh` = VALUES(`HinhAnh`);

-- 8. LoaiSanPham
INSERT INTO `LoaiSanPham` (`ID_LSP`, `TenLoaiSanPham`, `TrangThai`) VALUES
(1, 'Bó Hoa Tươi', 1),
(2, 'Giỏ Hoa Chúc Mừng', 1),
(3, 'Hoa Cưới & Sự Kiện', 1)
ON DUPLICATE KEY UPDATE `TenLoaiSanPham` = VALUES(`TenLoaiSanPham`);

-- 9. SanPham
INSERT INTO `SanPham` (`ID_SP`, `TenSanPham`, `ID_LSP`, `HinhAnh`, `MoTa`, `TrangThai`) VALUES
(1, 'Bó Hoa Hồng Đỏ Phối Baby Trắng Cao Cấp Kỷ Niệm Ngày Cưới', 1, 'images/sanpham/bo-hoa-hong-do.jpg', 'Kết hợp 15 bông hồng đỏ Đà Lạt tuyển chọn cùng hoa baby trắng và lá bạc thơm dịu, gói giấy lụa Hàn Quốc sang trọng.', 1),
(2, 'Giỏ Hoa Nắng Mai Hướng Dương', 2, 'images/sanpham/gio-hoa-huong-duong.jpg', 'Giỏ hoa hướng dương rực rỡ phối cùng baby trắng và lá phụ, thích hợp tặng khai trương, sinh nhật và tốt nghiệp.', 1),
(3, 'Bó Hoa Hồng Kem Dâu Ngọt Ngào', 1, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Phong cách nhẹ nhàng với hoa hồng kem dâu thanh lịch, tặng người thương hoặc dịp 8/3, 20/10.', 1),
(4, 'Bó Hoa Tulip Hồng Tinh Khôi', 1, 'images/sanpham/bo-hoa-tulip-hong.jpg', 'Bó hoa tulip nhập khẩu màu hồng phấn thanh tao, số lượng có hạn theo đợt nhập mỗi sáng.', 1),
(5, 'Giỏ Hoa Cẩm Tú Cầu & Hồng Kem', 2, 'images/sanpham/gio-hoa-cam-tu-cau.jpg', 'Sắc xanh dịu nhẹ của cẩm tú cầu hòa quyện cùng hồng kem dâu tạo cảm giác thư thái.', 1),
(6, 'Bó Hoa Mẫu Đơn Phấn Cổ Điển', 3, 'images/sanpham/bo-hoa-mau-don.jpg', 'Thiết kế hoa cầm tay phong cách cổ điển bằng mẫu đơn phấn nhập khẩu.', 1)
ON DUPLICATE KEY UPDATE
    `TenSanPham` = VALUES(`TenSanPham`),
    `HinhAnh` = VALUES(`HinhAnh`),
    `MoTa` = VALUES(`MoTa`);

-- 10. ThanhPhanBo
INSERT INTO `ThanhPhanBo` (`ID_TPB`, `ID_SP`, `ID_H`, `SoBong`) VALUES
(1, 1, 1, 15),
(2, 1, 4, 3),
(3, 1, 5, 4),
(4, 2, 3, 8),
(5, 2, 4, 4),
(6, 2, 5, 5),
(7, 3, 2, 12),
(8, 3, 4, 2),
(9, 4, 6, 5),
(10, 4, 5, 3),
(11, 5, 8, 3),
(12, 5, 2, 10),
(13, 6, 7, 5)
ON DUPLICATE KEY UPDATE `SoBong` = VALUES(`SoBong`);

-- 11. LichSuGia
INSERT INTO `LichSuGia` (`ID_GB`, `ID_SP`, `GiaBan`, `NgayBatDau`, `NgayKetThuc`) VALUES
(1, 1, 420000, '2026-01-01 00:00:00', '2026-09-30 23:59:59'),
(2, 1, 450000, '2026-10-01 00:00:00', NULL),
(3, 2, 520000, '2026-10-01 00:00:00', NULL),
(4, 3, 380000, '2026-10-01 00:00:00', NULL),
(5, 4, 650000, '2026-10-15 00:00:00', NULL),
(6, 5, 590000, '2026-10-15 00:00:00', NULL),
(7, 6, 890000, '2026-11-01 00:00:00', NULL)
ON DUPLICATE KEY UPDATE
    `GiaBan` = VALUES(`GiaBan`),
    `NgayKetThuc` = VALUES(`NgayKetThuc`);

-- 12 & 13. PhieuNhap & ChiTietPhieuNhap
INSERT INTO `PhieuNhap` (`ID_PN`, `ID_ND`, `ID_NCC`, `NgayLapPhieu`) VALUES
(1, 1, 1, '2026-11-24 06:30:00'),
(2, 2, 3, '2026-11-25 07:00:00')
ON DUPLICATE KEY UPDATE `NgayLapPhieu` = VALUES(`NgayLapPhieu`);

INSERT INTO `ChiTietPhieuNhap` (`ID_CTPN`, `ID_PN`, `ID_H`, `SoLuong`, `GiaNhap`, `ThanhTien`) VALUES
(1, 1, 1, 150, 9000, 1350000),
(2, 1, 3, 65, 14000, 910000),
(3, 1, 4, 100, 18000, 1800000),
(4, 2, 6, 10, 45000, 450000),
(5, 2, 8, 20, 32000, 640000)
ON DUPLICATE KEY UPDATE `ThanhTien` = VALUES(`ThanhTien`);

-- 14 & 15. HaoHut & ChiTietHaoHut
INSERT INTO `HaoHut` (`ID_HH`, `ID_ND`, `NgayGhiNhan`, `LyDo`) VALUES
(1, 2, '2026-11-25 18:00:00', 'Hoa bị dập cánh trong quá trình vận chuyển sáng')
ON DUPLICATE KEY UPDATE `LyDo` = VALUES(`LyDo`);

INSERT INTO `ChiTietHaoHut` (`ID_CTHH`, `ID_HH`, `ID_H`, `SoLuong`) VALUES
(1, 1, 1, 10),
(2, 1, 6, 2)
ON DUPLICATE KEY UPDATE `SoLuong` = VALUES(`SoLuong`);

-- 16 & 17. DonHang & ChiTietDonHang
INSERT INTO `DonHang` (`ID_DH`, `ID_ND`, `NgayLapDon`, `TenKhach`, `SDTKhach`, `DiaChiGiao`, `NgayGiao`, `TrangThaiDon`, `TenNguoiNhan`, `SDTNguoiNhan`, `GhiChu`, `TongTien`) VALUES
(1, 2, '2026-11-25 09:15:00', 'Lê Quốc Bảo', '0912345678', '25 Nguyễn Huệ, Quận 1, TP.HCM', '2026-11-26 10:00:00', 'HoanThanh', 'Phạm Ngọc Lan', '0987654321', 'Ghi thiệp: Chúc mừng kỷ niệm 2 năm!', 450000),
(2, NULL, '2026-11-26 14:20:00', 'Võ Hoàng Yến', '0938112233', '88 Pasteur, Quận 3, TP.HCM', '2026-11-27 09:00:00', 'ChoXacNhan', 'Công ty TNHH Ánh Dương', '02838223344', 'Giao trước 9h sáng giúp mình', 1040000)
ON DUPLICATE KEY UPDATE
    `TrangThaiDon` = VALUES(`TrangThaiDon`),
    `TongTien` = VALUES(`TongTien`);

INSERT INTO `ChiTietDonHang` (`ID_CTDH`, `ID_DH`, `ID_SP`, `SoLuong`, `DonGia`, `ThanhTien`) VALUES
(1, 1, 1, 1, 450000, 450000),
(2, 2, 2, 2, 520000, 1040000)
ON DUPLICATE KEY UPDATE `ThanhTien` = VALUES(`ThanhTien`);

-- 19. DiaChiNguoiDung (mẫu sổ địa chỉ cho tài khoản khachhang ID_ND = 4)
INSERT INTO `DiaChiNguoiDung` (`ID_DC`, `ID_ND`, `TenNguoiLienHe`, `SDT`, `DiaChiChiTiet`, `LoaiDiaChi`, `MacDinh`, `NgayTao`) VALUES
(1, 4, 'Phạm Ngọc Lan', '0987654321', 'Số 18, Khu 2, Phường Hiệp Hoà, Quảng Ninh', 'NhaRieng', 1, '2026-11-25 10:05:00'),
(2, 4, 'Phạm Ngọc Lan', '0987654321', 'Tầng 3, Tòa nhà Văn phòng, Phường Hiệp Hoà, Quảng Ninh', 'VanPhong', 0, '2026-11-26 09:00:00')
ON DUPLICATE KEY UPDATE
    `TenNguoiLienHe` = VALUES(`TenNguoiLienHe`),
    `SDT` = VALUES(`SDT`),
    `DiaChiChiTiet` = VALUES(`DiaChiChiTiet`),
    `LoaiDiaChi` = VALUES(`LoaiDiaChi`),
    `MacDinh` = VALUES(`MacDinh`);

-- 18. Menu đa cấp gắn quyền RBAC (storefront + admin)
INSERT INTO `Menu` (`ID`, `ID_Cha`, `TenMenu`, `MoTa`, `url`, `MaQuyen`, `ViTri`, `ThuTu`, `TrangThai`) VALUES
-- Khu vực Storefront (Khách hàng)
(1, 0, 'Trang chủ', 'Trang chủ tiệm hoa Hanamiao', 'index.php?page=home', 'public', 'storefront', 1, 1),
(2, 0, 'Sản phẩm hoa', 'Danh mục tất cả sản phẩm hoa', 'index.php?page=products', 'public', 'storefront', 2, 1),
(3, 2, 'Bó hoa tươi', 'Các mẫu bó hoa tặng sinh nhật, kỷ niệm', 'index.php?page=products&lsp=1', 'public', 'storefront', 1, 1),
(4, 2, 'Giỏ hoa chúc mừng', 'Giỏ hoa khai trương, sự kiện', 'index.php?page=products&lsp=2', 'public', 'storefront', 2, 1),
(5, 2, 'Hoa cưới & sự kiện', 'Hoa cầm tay cô dâu và trang trí', 'index.php?page=products&lsp=3', 'public', 'storefront', 3, 1),
(6, 3, 'Hoa hồng tình yêu', 'Bó hoa chủ đạo từ hoa hồng', 'index.php?page=products&lsp=1&q=Hồng', 'public', 'storefront', 1, 1),
(7, 0, 'Giỏ hàng', 'Xem giỏ hàng đang chọn', 'index.php?page=cart', 'public', 'storefront', 3, 1),
(8, 0, 'Tra cứu đơn hàng', 'Kiểm tra trạng thái giao hoa', 'index.php?page=order_lookup', 'public', 'storefront', 4, 1),

-- Khu vực Admin (Đọc động từ bảng Menu, Enable/Disable theo MaQuyen)
(10, 0, 'Vận hành', 'Nhóm chức năng vận hành hằng ngày', NULL, NULL, 'admin', 1, 1),
(11, 10, 'Tổng quan', 'Màn hình thống kê nhanh Dashboard', 'index.php?page=dashboard', 'dashboard.view', 'admin', 1, 1),
(12, 10, 'Đơn hàng', 'Quản lý và duyệt đơn đặt hoa', 'index.php?page=orders', 'order.view', 'admin', 2, 1),
(13, 10, 'Thông báo', 'Trung tâm thông báo nghiệp vụ', 'index.php?page=notifications', 'notification.view', 'admin', 3, 1),
(14, 10, 'Báo cáo thống kê', 'Thống kê doanh thu, đơn hàng, nhập kho và hao hụt', 'index.php?page=reports', 'order.report', 'admin', 4, 1),

(20, 0, 'Sản phẩm & Giá', 'Nhóm chức năng quản trị sản phẩm và giá bán', NULL, NULL, 'admin', 2, 1),
(21, 20, 'Loại sản phẩm', 'Danh mục loại sản phẩm hoa', 'index.php?page=product_types', 'product.view', 'admin', 1, 1),
(22, 20, 'Sản phẩm hoa', 'Danh sách bó hoa, giỏ hoa bán ra', 'index.php?page=products', 'product.view', 'admin', 2, 1),
(23, 20, 'Thành phần bó', 'Định mức số bông hoa cho từng sản phẩm', 'index.php?page=product_bom', 'bom.manage', 'admin', 3, 1),
(24, 20, 'Lịch sử giá', 'Quản lý các đợt giá bán theo thời gian', 'index.php?page=product_prices', 'price.manage', 'admin', 4, 1),

(30, 0, 'Kho hoa tươi', 'Nhóm chức năng quản lý tồn kho nguyên liệu hoa', NULL, NULL, 'admin', 3, 1),
(31, 30, 'Loại hoa', 'Danh mục phân loại hoa tươi', 'index.php?page=flower_types', 'flower.view', 'admin', 1, 1),
(32, 30, 'Tồn kho hoa', 'Theo dõi số lượng bông tồn kho thực tế', 'index.php?page=flowers', 'flower.view', 'admin', 2, 1),
(33, 30, 'Nhà cung cấp', 'Danh mục nhà vườn và đối tác cung ứng', 'index.php?page=suppliers', 'supplier.manage', 'admin', 3, 1),
(34, 30, 'Phiếu nhập kho', 'Lập và xem phiếu nhập hoa nguyên liệu', 'index.php?page=imports', 'import.manage', 'admin', 4, 1),
(35, 30, 'Hao hụt hoa', 'Ghi nhận hoa hư hỏng, héo úa', 'index.php?page=wastage', 'wastage.manage', 'admin', 5, 1),

(40, 0, 'Hệ thống', 'Nhóm chức năng quản trị tài khoản, phân quyền và menu', NULL, NULL, 'admin', 4, 1),
(41, 40, 'Người dùng', 'Quản lý tài khoản nhân viên và khách hàng', 'index.php?page=users', 'user.manage', 'admin', 1, 1),
(42, 40, 'Phân quyền RBAC', 'Cấp và thu hồi quyền theo vai trò', 'index.php?page=permissions', 'permission.manage', 'admin', 2, 1),
(43, 40, 'Menu đa cấp', 'Cấu hình menu đa cấp và gắn mã quyền', 'index.php?page=menus', 'menu.manage', 'admin', 3, 1)
ON DUPLICATE KEY UPDATE
    `ID_Cha` = VALUES(`ID_Cha`),
    `TenMenu` = VALUES(`TenMenu`),
    `MoTa` = VALUES(`MoTa`),
    `url` = VALUES(`url`),
    `MaQuyen` = VALUES(`MaQuyen`),
    `ViTri` = VALUES(`ViTri`),
    `ThuTu` = VALUES(`ThuTu`),
    `TrangThai` = VALUES(`TrangThai`);
