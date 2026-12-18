-- ============================================================================
-- FILE: database/hanamiao_du_lieu.sql
-- Dữ liệu mẫu khởi đầu cho 21 bảng của dự án Hanamiao (16 bảng nghiệp vụ + 5 bảng RBAC)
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

-- 9. SanPham (30 mẫu hoa đầy đủ mô tả phục vụ trình diễn danh mục, bộ lọc giá & phân trang)
INSERT INTO `SanPham` (`ID_SP`, `TenSanPham`, `ID_LSP`, `HinhAnh`, `MoTa`, `TrangThai`) VALUES
(1, 'Bó Hoa Hồng Đỏ Phối Baby Trắng Cao Cấp', 1, 'images/sanpham/bo-hoa-hong-do.jpg', 'Kết hợp 15 bông hồng đỏ tuyển chọn cùng hoa baby trắng và lá bạc thơm dịu, gói giấy lụa Hàn Quốc sang trọng. Thích hợp tặng sinh nhật, kỷ niệm ngày cưới hoặc lễ tình nhân.', 1),
(2, 'Giỏ Hoa Nắng Mai Hướng Dương', 2, 'images/sanpham/gio-hoa-huong-duong.jpg', 'Giỏ hoa hướng dương rực rỡ phối cùng baby trắng và lá phụ tươi mát, mang thông điệp năng lượng tích cực. Phù hợp tặng khai trương, sinh nhật và lễ tốt nghiệp.', 1),
(3, 'Bó Hoa Hồng Kem Dâu Ngọt Ngào', 1, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Phong cách nhẹ nhàng với hoa hồng kem dâu thanh lịch, điểm xuyết hoa baby trắng tinh khôi. Lựa chọn tinh tế dành tặng người thương hoặc dịp 8/3, 20/10.', 1),
(4, 'Bó Hoa Tulip Hồng Tinh Khôi', 1, 'images/sanpham/bo-hoa-tulip-hong.jpg', 'Bó hoa tulip màu hồng phấn thanh tao kết hợp lá bạc tạo dáng hiện đại, gói giấy mờ cao cấp. Rất được ưa chuộng trong các dịp hẹn hò và kỷ niệm.', 1),
(5, 'Giỏ Hoa Cẩm Tú Cầu & Hồng Kem', 2, 'images/sanpham/gio-hoa-cam-tu-cau.jpg', 'Sắc xanh dịu nhẹ của cẩm tú cầu hòa quyện cùng hồng kem dâu tạo cảm giác thư thái, trang nhã. Phù hợp tặng mẹ, đối tác hoặc chúc mừng tân gia.', 1),
(6, 'Bó Hoa Mẫu Đơn Phấn Cổ Điển', 3, 'images/sanpham/bo-hoa-mau-don.jpg', 'Thiết kế hoa cầm tay phong cách cổ điển bằng mẫu đơn phấn cánh dày quyến rũ. Tôn lên vẻ sang trọng cho cô dâu và các buổi tiệc sự kiện quan trọng.', 1),
(7, 'Bó Hoa Hồng Đỏ Lãng Mạn 20 Bông', 1, 'images/sanpham/bo-hoa-hong-do.jpg', '20 bông hồng đỏ thắm rực rỡ xếp tròn đều tay, bọc giấy đen viền kem nổi bật. Biểu tượng cho tình yêu nồng nàn và lời tỏ tình chân thành.', 1),
(8, 'Giỏ Hoa Chúc Mừng Thịnh Vượng', 2, 'images/sanpham/gio-hoa-huong-duong.jpg', 'Giỏ hoa cỡ lớn gồm hướng dương, hồng đỏ và lá bạc cắm tầng xòe tròn đầy đặn. Lựa chọn lý tưởng chúc mừng khai trương, thăng chức hoặc kỷ niệm thành lập.', 1),
(9, 'Bó Hoa Hồng Kem Thanh Lịch', 1, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Bó hồng kem phối lá bạc nhẹ nhàng, tông màu pastel nhã nhặn dễ phối không gian. Rất hợp làm quà tặng đồng nghiệp, bạn bè hoặc cô giáo.', 1),
(10, 'Bó Hoa Cưới Cẩm Tú Cầu Dịu Dàng', 3, 'images/sanpham/gio-hoa-cam-tu-cau.jpg', 'Hoa cưới cầm tay kết từ cẩm tú cầu xanh và baby trắng, buộc ruy băng lụa mềm mại. Mang lại nét thanh thoát, trong trẻo cho ngày trọng đại.', 1),
(11, 'Bó Hoa Tulip Hồng & Baby Trắng', 1, 'images/sanpham/bo-hoa-tulip-hong.jpg', 'Sự kết hợp hài hòa giữa tulip hồng dịu mắt và những chùm baby trắng nhỏ xinh. Thiết kế tối giản theo phong cách Hàn Quốc trẻ trung.', 1),
(12, 'Giỏ Hoa Sắc Xuân Rạng Rỡ', 2, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Giỏ hoa phối sắc hồng kem, cẩm tú cầu và baby trắng tươi tắn, kèm nơ ruy băng thủ công. Phù hợp tặng sinh nhật, thăm hỏi và chúc mừng.', 1),
(13, 'Bó Hoa Tốt Nghiệp Hướng Dương Rực Rỡ', 1, 'images/sanpham/gio-hoa-huong-duong.jpg', '5 bông hướng dương nở to phối baby trắng và giấy gói kraft trẻ trung. Món quà ý nghĩa gửi lời chúc thành công trong lễ tốt nghiệp.', 1),
(14, 'Hoa Cầm Tay Sự Kiện Hồng Đỏ & Mẫu Đơn', 3, 'images/sanpham/bo-hoa-mau-don.jpg', 'Thiết kế kết hợp mẫu đơn phấn và hồng đỏ tạo điểm nhấn nổi bật cho sự kiện, lễ trao giải hoặc chụp ảnh nghệ thuật.', 1),
(15, 'Bó Hoa Hồng Đỏ Trái Tim Nồng Cháy', 1, 'images/sanpham/bo-hoa-hong-do.jpg', '25 bông hồng đỏ thắm kết dáng tròn đầy đặn, phối lá bạc và giấy gói đỏ trầm đồng điệu. Thích hợp tặng sinh nhật người yêu hoặc lễ kỷ niệm.', 1),
(16, 'Bó Hoa Baby Trắng Mây Ngàn', 1, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Chùm hoa baby trắng bông xốp kết thành bó lớn tinh khôi, điểm vài nhành hồng kem dịu dàng. Phong cách nhẹ nhàng rất được giới trẻ yêu thích.', 1),
(17, 'Giỏ Hoa Khai Trương Vạn Lộc', 2, 'images/sanpham/gio-hoa-huong-duong.jpg', 'Giỏ hoa hướng dương kết hợp hồng đỏ rực rỡ mang sắc vàng đỏ cát tường, lời chúc kinh doanh hồng phát và tài lộc dồi dào.', 1),
(18, 'Bó Hoa Sinh Nhật Hồng Kem & Cẩm Tú Cầu', 1, 'images/sanpham/gio-hoa-cam-tu-cau.jpg', 'Phối màu pastel giữa cẩm tú cầu xanh dịu và hồng kem dâu tạo tổng thể mềm mại, sang trọng cho món quà sinh nhật tinh tế.', 1),
(19, 'Bó Hoa Tulip Hồng Pastel Hàn Quốc', 1, 'images/sanpham/bo-hoa-tulip-hong.jpg', '8 bông tulip hồng phấn cánh mịn buộc giấy trắng mờ thanh lịch, mang hơi thở tinh khôi phù hợp hẹn hò và chúc mừng sinh nhật.', 1),
(20, 'Giỏ Hoa Tri Ân Hướng Dương & Hồng Kem', 2, 'images/sanpham/gio-hoa-huong-duong.jpg', 'Giỏ hoa ấm áp kết hợp hướng dương và hồng kem dâu, thay lời cảm ơn chân thành gửi đến thầy cô, cha mẹ hoặc đối tác.', 1),
(21, 'Hoa Cưới Cầm Tay Hồng Kem & Baby', 3, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Thiết kế bó tròn gọn nhẹ từ hồng kem dâu và baby trắng, quấn tay cầm ruy băng satin trắng tinh tế cho cô dâu hiện đại.', 1),
(22, 'Bó Hoa Hồng Đỏ Tối Giản 10 Bông', 1, 'images/sanpham/bo-hoa-hong-do.jpg', '10 bông hồng đỏ tươi tắn phối lá bạc gọn gàng, mức giá dễ tiếp cận cho những buổi hẹn bất ngờ hoặc lời chúc ngọt ngào hằng ngày.', 1),
(23, 'Giỏ Hoa Tân Gia Thanh Bình', 2, 'images/sanpham/gio-hoa-cam-tu-cau.jpg', 'Giỏ hoa cẩm tú cầu xanh phối baby trắng và lá bạc mang lại cảm giác mát lành, trang nhã cho phòng khách nhà mới.', 1),
(24, 'Bó Hoa Mẫu Đơn & Tulip Sang Trọng', 3, 'images/sanpham/bo-hoa-mau-don.jpg', 'Phối hợp cao cấp giữa mẫu đơn phấn và tulip hồng, thiết kế dành riêng cho tiệc cưới, lễ đính hôn và sự kiện doanh nghiệp.', 1),
(25, 'Bó Hoa Hướng Dương & Hồng Đỏ Nhiệt Huyết', 1, 'images/sanpham/gio-hoa-huong-duong.jpg', 'Sắc vàng rực của hướng dương hòa cùng đỏ thắm của hoa hồng tạo nguồn năng lượng mạnh mẽ, phù hợp chúc mừng thành công.', 1),
(26, 'Giỏ Hoa Sinh Nhật Hồng Đỏ Quý Phái', 2, 'images/sanpham/bo-hoa-hong-do.jpg', 'Giỏ hoa mây cắm đầy hồng đỏ và baby trắng, tạo điểm nhấn nổi bật khi trưng bày trên bàn tiệc sinh nhật hoặc văn phòng.', 1),
(27, 'Bó Hoa Cưới Tulip Trắng Hồng Thanh Tao', 3, 'images/sanpham/bo-hoa-tulip-hong.jpg', 'Bó hoa cầm tay dáng rủ tự nhiên với tulip hồng phấn và lá bạc, tôn lên vẻ đẹp dịu dàng, tinh tế cho cô dâu.', 1),
(28, 'Giỏ Hoa Chúc Mừng Khởi Đầu Mới', 2, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Sự kết hợp hài hòa của hồng kem, hướng dương và lá phụ tạo giỏ hoa tươi sáng gửi lời chúc thuận buồm xuôi gió.', 1),
(29, 'Bó Hoa Hồng Kem Phối Lá Bạc Nhỏ Xinh', 1, 'images/sanpham/bo-hoa-hong-kem.jpg', 'Bó hoa cỡ vừa gồm 8 bông hồng kem dâu và lá bạc thơm nhẹ, thích hợp tặng bạn thân, đồng nghiệp hoặc chúc mừng sinh nhật.', 1),
(30, 'Hoa Sự Kiện Cẩm Tú Cầu & Mẫu Đơn Cao Cấp', 3, 'images/sanpham/bo-hoa-mau-don.jpg', 'Thiết kế hoa nghệ thuật phối cẩm tú cầu xanh, mẫu đơn phấn và lá bạc cho sân khấu, lễ kỷ niệm hoặc tặng khách mời VIP.', 1)
ON DUPLICATE KEY UPDATE
    `TenSanPham` = VALUES(`TenSanPham`),
    `HinhAnh` = VALUES(`HinhAnh`),
    `MoTa` = VALUES(`MoTa`);

-- 10. ThanhPhanBo
INSERT INTO `ThanhPhanBo` (`ID_TPB`, `ID_SP`, `ID_H`, `SoBong`) VALUES
(1, 1, 1, 15), (2, 1, 4, 3), (3, 1, 5, 4),
(4, 2, 3, 8), (5, 2, 4, 4), (6, 2, 5, 5),
(7, 3, 2, 12), (8, 3, 4, 2),
(9, 4, 6, 5), (10, 4, 5, 3),
(11, 5, 8, 3), (12, 5, 2, 10),
(13, 6, 7, 5),
(14, 7, 1, 20), (15, 7, 5, 5),
(16, 8, 3, 10), (17, 8, 1, 12), (18, 8, 5, 6),
(19, 9, 2, 10), (20, 9, 5, 4),
(21, 10, 8, 2), (22, 10, 4, 4),
(23, 11, 6, 6), (24, 11, 4, 3),
(25, 12, 2, 8), (26, 12, 8, 2), (27, 12, 4, 3),
(28, 13, 3, 5), (29, 13, 4, 3),
(30, 14, 7, 4), (31, 14, 1, 8),
(32, 15, 1, 25), (33, 15, 5, 6),
(34, 16, 4, 8), (35, 16, 2, 5),
(36, 17, 3, 10), (37, 17, 1, 10), (38, 17, 5, 5),
(39, 18, 8, 2), (40, 18, 2, 8),
(41, 19, 6, 8), (42, 19, 5, 4),
(43, 20, 3, 6), (44, 20, 2, 8), (45, 20, 4, 3),
(46, 21, 2, 10), (47, 21, 4, 4),
(48, 22, 1, 10), (49, 22, 5, 3),
(50, 23, 8, 3), (51, 23, 4, 4), (52, 23, 5, 4),
(53, 24, 7, 4), (54, 24, 6, 5),
(55, 25, 3, 6), (56, 25, 1, 8),
(57, 26, 1, 16), (58, 26, 4, 4),
(59, 27, 6, 7), (60, 27, 5, 4),
(61, 28, 2, 10), (62, 28, 3, 5), (63, 28, 5, 4),
(64, 29, 2, 8), (65, 29, 5, 3),
(66, 30, 8, 3), (67, 30, 7, 4), (68, 30, 5, 5)
ON DUPLICATE KEY UPDATE `SoBong` = VALUES(`SoBong`);

-- 11. LichSuGia
INSERT INTO `LichSuGia` (`ID_GB`, `ID_SP`, `GiaBan`, `NgayBatDau`, `NgayKetThuc`) VALUES
(1, 1, 420000, '2026-01-01 00:00:00', '2026-09-30 23:59:59'),
(2, 1, 450000, '2026-10-01 00:00:00', NULL),
(3, 2, 520000, '2026-10-01 00:00:00', NULL),
(4, 3, 380000, '2026-10-01 00:00:00', NULL),
(5, 4, 650000, '2026-10-15 00:00:00', NULL),
(6, 5, 590000, '2026-10-15 00:00:00', NULL),
(7, 6, 890000, '2026-11-01 00:00:00', NULL),
(8, 7, 550000, '2026-11-01 00:00:00', NULL),
(9, 8, 780000, '2026-11-01 00:00:00', NULL),
(10, 9, 340000, '2026-11-01 00:00:00', NULL),
(11, 10, 490000, '2026-11-01 00:00:00', NULL),
(12, 11, 690000, '2026-11-01 00:00:00', NULL),
(13, 12, 560000, '2026-11-01 00:00:00', NULL),
(14, 13, 320000, '2026-11-01 00:00:00', NULL),
(15, 14, 920000, '2026-11-01 00:00:00', NULL),
(16, 15, 680000, '2026-11-05 00:00:00', NULL),
(17, 16, 390000, '2026-11-05 00:00:00', NULL),
(18, 17, 820000, '2026-11-05 00:00:00', NULL),
(19, 18, 480000, '2026-11-05 00:00:00', NULL),
(20, 19, 750000, '2026-11-05 00:00:00', NULL),
(21, 20, 540000, '2026-11-05 00:00:00', NULL),
(22, 21, 460000, '2026-11-05 00:00:00', NULL),
(23, 22, 290000, '2026-11-05 00:00:00', NULL),
(24, 23, 610000, '2026-11-05 00:00:00', NULL),
(25, 24, 980000, '2026-11-05 00:00:00', NULL),
(26, 25, 430000, '2026-11-05 00:00:00', NULL),
(27, 26, 640000, '2026-11-05 00:00:00', NULL),
(28, 27, 720000, '2026-11-05 00:00:00', NULL),
(29, 28, 580000, '2026-11-05 00:00:00', NULL),
(30, 29, 310000, '2026-11-05 00:00:00', NULL),
(31, 30, 1050000, '2026-11-05 00:00:00', NULL)
ON DUPLICATE KEY UPDATE
    `GiaBan` = VALUES(`GiaBan`),
    `NgayKetThuc` = VALUES(`NgayKetThuc`);

-- 12 & 13. PhieuNhap & ChiTietPhieuNhap (theo dõi tồn từng lô SoLuongCon theo FIFO)
INSERT INTO `PhieuNhap` (`ID_PN`, `ID_ND`, `ID_NCC`, `NgayLapPhieu`) VALUES
(1, 1, 1, '2026-11-24 06:30:00'),
(2, 2, 3, '2026-11-25 07:00:00')
ON DUPLICATE KEY UPDATE `NgayLapPhieu` = VALUES(`NgayLapPhieu`);

INSERT INTO `ChiTietPhieuNhap` (`ID_CTPN`, `ID_PN`, `ID_H`, `SoLuong`, `SoLuongCon`, `GiaNhap`, `ThanhTien`) VALUES
(1, 1, 1, 100, 90, 9000, 900000),
(2, 1, 3, 65, 60, 14000, 910000),
(3, 1, 4, 100, 95, 18000, 1800000),
(4, 2, 6, 10, 8, 45000, 450000),
(5, 2, 8, 20, 18, 32000, 640000),
(6, 2, 1, 50, 50, 10500, 525000),
(7, 1, 2, 85, 85, 11000, 935000),
(8, 1, 5, 120, 120, 6000, 720000),
(9, 2, 7, 5, 0, 65000, 325000)
ON DUPLICATE KEY UPDATE
    `SoLuong` = VALUES(`SoLuong`),
    `SoLuongCon` = VALUES(`SoLuongCon`),
    `GiaNhap` = VALUES(`GiaNhap`),
    `ThanhTien` = VALUES(`ThanhTien`);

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

-- 18. DiaChiNguoiDung (mẫu sổ địa chỉ cho tài khoản khachhang ID_ND = 4)
INSERT INTO `DiaChiNguoiDung` (`ID_DC`, `ID_ND`, `TenNguoiLienHe`, `SDT`, `DiaChiChiTiet`, `LoaiDiaChi`, `MacDinh`, `NgayTao`) VALUES
(1, 4, 'Phạm Ngọc Lan', '0987654321', 'Số 18, Khu 2, Phường Hiệp Hoà, Quảng Ninh', 'NhaRieng', 1, '2026-11-25 10:05:00'),
(2, 4, 'Phạm Ngọc Lan', '0987654321', 'Tầng 3, Tòa nhà Văn phòng, Phường Hiệp Hoà, Quảng Ninh', 'VanPhong', 0, '2026-11-26 09:00:00')
ON DUPLICATE KEY UPDATE
    `TenNguoiLienHe` = VALUES(`TenNguoiLienHe`),
    `SDT` = VALUES(`SDT`),
    `DiaChiChiTiet` = VALUES(`DiaChiChiTiet`),
    `LoaiDiaChi` = VALUES(`LoaiDiaChi`),
    `MacDinh` = VALUES(`MacDinh`);

-- 19. Menu đa cấp gắn quyền RBAC (storefront + admin)
INSERT INTO `Menu` (`ID`, `ID_Cha`, `TenMenu`, `MoTa`, `url`, `MaQuyen`, `ViTri`, `ThuTu`, `TrangThai`) VALUES
-- Khu vực Storefront (Khách hàng — dùng ID 1..9 & 50..64 tránh trùng ID Admin 10..43)
(1, 0, 'Trang chủ', 'Trang chủ tiệm hoa Hanamiao', 'index.php?page=home', 'public', 'storefront', 1, 1),

(2, 0, 'Sản phẩm', 'Danh mục các loại sản phẩm hoa tại Hanamiao', 'index.php?page=products', 'public', 'storefront', 2, 1),
(3, 2, 'Bó hoa tươi', 'Các mẫu bó hoa cầm tay hiện đại', 'index.php?page=products&lsp=1', 'public', 'storefront', 1, 1),
(4, 2, 'Giỏ hoa chúc mừng', 'Giỏ hoa khai trương, tân gia, sự kiện', 'index.php?page=products&lsp=2', 'public', 'storefront', 2, 1),
(5, 2, 'Hoa cưới & sự kiện', 'Hoa cầm tay cô dâu và hoa sự kiện', 'index.php?page=products&lsp=3', 'public', 'storefront', 3, 1),

(7, 0, 'Mẫu mới', 'Các mẫu hoa mới nhất tại tiệm', 'index.php?page=products&sort=newest', 'public', 'storefront', 3, 1),

(8, 0, 'Hoa theo loại', 'Tra theo thành phần bó hoa thực tế', 'index.php?page=flower_types', 'public', 'storefront', 4, 1),

(54, 0, 'Hoa theo dịp', 'Chọn hoa theo thẻ dịp lễ và sự kiện', NULL, 'public', 'storefront', 5, 1),
(55, 54, 'Lễ tình nhân 14/2', 'Hoa lãng mạn dịp Valentine 14/2', 'index.php?page=products&tag=le-tinh-nhan', 'public', 'storefront', 1, 1),
(56, 54, 'Quốc tế Phụ nữ 8/3', 'Hoa tặng mẹ, vợ, người thương dịp 8/3', 'index.php?page=products&tag=8-3', 'public', 'storefront', 2, 1),
(57, 54, 'Phụ nữ Việt Nam 20/10', 'Hoa chúc mừng ngày 20/10', 'index.php?page=products&tag=20-10', 'public', 'storefront', 3, 1),
(58, 54, 'Hoa sinh nhật', 'Các mẫu hoa tươi tặng sinh nhật', 'index.php?page=products&tag=sinh-nhat', 'public', 'storefront', 4, 1),
(59, 54, 'Hoa khai trương', 'Giỏ hoa chúc mừng khai trương, thịnh vượng', 'index.php?page=products&tag=khai-truong', 'public', 'storefront', 5, 1),
(60, 54, 'Kỷ niệm & Hẹn hò', 'Hoa tặng kỷ niệm, tỏ tình, hẹn hò', 'index.php?page=products&tag=ky-niem', 'public', 'storefront', 6, 1),

(61, 0, 'Hoa chia buồn', 'Mẫu hoa chia buồn trang nhã, thành kính', 'index.php?page=products&tag=chia-buon', 'public', 'storefront', 6, 1),
(62, 0, 'Giới thiệu', 'Giới thiệu về Tiệm hoa Hanamiao', 'index.php?page=about', 'public', 'storefront', 7, 1),

-- Khu vực Admin (Đọc động từ bảng Menu, Enable/Disable theo MaQuyen)
(10, 0, 'Vận hành', 'Nhóm chức năng vận hành hằng ngày', NULL, NULL, 'admin', 1, 1),
(11, 10, 'Tổng quan', 'Màn hình thống kê nhanh Dashboard', 'index.php?page=dashboard', 'dashboard.view', 'admin', 1, 1),
(12, 10, 'Đơn hàng', 'Quản lý và duyệt đơn đặt hoa', 'index.php?page=orders', 'order.view', 'admin', 2, 1),
(13, 10, 'Thông báo', 'Trung tâm thông báo nghiệp vụ', 'index.php?page=notifications', 'notification.view', 'admin', 3, 1),
(14, 10, 'Báo cáo thống kê', 'Thống kê doanh thu, đơn hàng, nhập kho và hao hụt', 'index.php?page=reports', 'order.report', 'admin', 4, 1),

(20, 0, 'Sản phẩm & Giá', 'Nhóm chức năng quản trị sản phẩm và giá bán', NULL, NULL, 'admin', 2, 1),
(21, 20, 'Loại sản phẩm', 'Danh mục loại sản phẩm hoa', 'index.php?page=product_types', 'product.view', 'admin', 1, 1),
(22, 20, 'Sản phẩm hoa', 'Danh sách bó hoa, giỏ hoa bán ra', 'index.php?page=products', 'product.view', 'admin', 2, 1),
(26, 20, 'Chi tiết sản phẩm', 'Cấu hình thành phần bó, giá bán và thẻ dịp lễ cho từng sản phẩm', 'index.php?page=product_detail', 'product.view', 'admin', 3, 1),
(23, 20, 'Thành phần bó', 'Định mức số bông hoa cho từng sản phẩm', 'index.php?page=product_bom', 'bom.manage', 'admin', 4, 0),
(24, 20, 'Lịch sử giá', 'Quản lý các đợt giá bán theo thời gian', 'index.php?page=product_prices', 'price.manage', 'admin', 5, 0),
(25, 20, 'Thẻ dịp lễ', 'Quản lý thẻ dịp lễ và gắn thẻ cho sản phẩm', 'index.php?page=tags', 'product.view', 'admin', 6, 1),

(30, 0, 'Kho hoa tươi', 'Nhóm chức năng quản lý tồn kho nguyên liệu hoa', NULL, NULL, 'admin', 3, 1),
(31, 30, 'Loại hoa', 'Danh mục phân loại hoa tươi', 'index.php?page=flower_types', 'flower.view', 'admin', 1, 1),
(32, 30, 'Tồn kho hoa', 'Theo dõi số lượng bông tồn kho thực tế', 'index.php?page=flowers', 'flower.view', 'admin', 2, 1),
(33, 30, 'Nhà cung cấp', 'Danh mục nhà vườn và đối tác cung ứng', 'index.php?page=suppliers', 'supplier.manage', 'admin', 3, 1),
(34, 30, 'Phiếu nhập kho', 'Lập và xem phiếu nhập hoa nguyên liệu', 'index.php?page=imports', 'import.manage', 'admin', 4, 1),
(35, 30, 'Hao hụt hoa', 'Ghi nhận hoa hư hỏng, héo úa', 'index.php?page=wastage', 'wastage.manage', 'admin', 5, 1),

(40, 0, 'Hệ thống', 'Nhóm chức năng quản trị tài khoản, phân quyền và menu', NULL, NULL, 'admin', 4, 1),
(41, 40, 'Người dùng', 'Quản lý tài khoản nhân viên và khách hàng', 'index.php?page=users', 'user.manage', 'admin', 1, 1),
(42, 40, 'Phân quyền', 'Cấp và thu hồi quyền theo vai trò', 'index.php?page=permissions', 'permission.manage', 'admin', 2, 1),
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

-- 20. TagName (Thẻ dịp lễ & chủ đề)
INSERT INTO `TagName` (`ID_Tag`, `TenTag`, `Slug`, `MauSac`, `MoTa`, `TrangThai`) VALUES
(1, 'Hoa sinh nhật', 'sinh-nhat', '#d97706', 'Hoa tươi chúc mừng sinh nhật', 1),
(2, 'Hoa khai trương', 'khai-truong', '#ea580c', 'Giỏ hoa chúc mừng khai trương, thịnh vượng', 1),
(3, 'Lễ tình nhân 14/2', 'le-tinh-nhan', '#e11d48', 'Hoa lãng mạn dành tặng ngày Valentine 14/2', 1),
(4, 'Quốc tế Phụ nữ 8/3', '8-3', '#db2777', 'Hoa tặng mẹ, vợ, người thương dịp 8/3', 1),
(5, 'Phụ nữ Việt Nam 20/10', '20-10', '#7c3aed', 'Hoa chúc mừng ngày Phụ nữ Việt Nam 20/10', 1),
(6, 'Kỷ niệm & Hẹn hò', 'ky-niem', '#0284c7', 'Hoa tặng kỷ niệm ngày cưới, hẹn hò', 1),
(7, 'Hoa chia buồn', 'chia-buon', '#475569', 'Mẫu hoa chia buồn trang nhã, thành kính', 1)
ON DUPLICATE KEY UPDATE
    `TenTag` = VALUES(`TenTag`),
    `MauSac` = VALUES(`MauSac`),
    `MoTa` = VALUES(`MoTa`),
    `TrangThai` = VALUES(`TrangThai`);

-- 21. SanPham_TagName (Gắn thẻ dịp lễ cho sản phẩm)
INSERT IGNORE INTO `SanPham_TagName` (`ID_SP`, `ID_Tag`) VALUES
(1, 1), (1, 3), (1, 6),
(2, 1), (2, 2),
(3, 1), (3, 4), (3, 5),
(4, 3), (4, 4), (4, 6),
(5, 1), (5, 4), (5, 5),
(6, 6),
(7, 3), (7, 6),
(8, 2),
(9, 4), (9, 5),
(10, 7),
(11, 4), (11, 5),
(12, 1), (12, 5),
(13, 1),
(14, 6),
(15, 1), (15, 3), (15, 6),
(16, 4), (16, 5), (16, 7),
(17, 2),
(18, 1), (18, 4),
(19, 1), (19, 3), (19, 6),
(20, 4), (20, 5),
(21, 6),
(22, 3), (22, 6),
(23, 2), (23, 7),
(24, 5), (24, 6),
(25, 2),
(26, 1), (26, 5),
(27, 6),
(28, 2),
(29, 1), (29, 4), (29, 5),
(30, 6), (30, 7);
