-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: hanamiao_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `hanamiao_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `hanamiao_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `hanamiao_db`;

--
-- Table structure for table `chitietdonhang`
--

DROP TABLE IF EXISTS `chitietdonhang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chitietdonhang` (
  `ID_CTDH` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_DH` int(10) unsigned NOT NULL,
  `ID_SP` int(10) unsigned NOT NULL,
  `SoLuong` int(10) unsigned NOT NULL,
  `DonGia` decimal(12,0) NOT NULL,
  `ThanhTien` decimal(14,0) NOT NULL,
  PRIMARY KEY (`ID_CTDH`),
  KEY `idx_ctdh_dh` (`ID_DH`),
  KEY `idx_ctdh_sp` (`ID_SP`),
  CONSTRAINT `fk_ctdh_donhang` FOREIGN KEY (`ID_DH`) REFERENCES `donhang` (`ID_DH`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctdh_sanpham` FOREIGN KEY (`ID_SP`) REFERENCES `sanpham` (`ID_SP`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chitietdonhang`
--

LOCK TABLES `chitietdonhang` WRITE;
/*!40000 ALTER TABLE `chitietdonhang` DISABLE KEYS */;
INSERT INTO `chitietdonhang` VALUES (1,1,1,1,450000,450000),(2,2,2,2,520000,1040000);
/*!40000 ALTER TABLE `chitietdonhang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chitiethaohut`
--

DROP TABLE IF EXISTS `chitiethaohut`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chitiethaohut` (
  `ID_CTHH` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_HH` int(10) unsigned NOT NULL,
  `ID_H` int(10) unsigned NOT NULL,
  `SoLuong` int(10) unsigned NOT NULL,
  PRIMARY KEY (`ID_CTHH`),
  KEY `idx_cthh_hh` (`ID_HH`),
  KEY `idx_cthh_hoa` (`ID_H`),
  CONSTRAINT `fk_cthh_haohut` FOREIGN KEY (`ID_HH`) REFERENCES `haohut` (`ID_HH`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cthh_hoa` FOREIGN KEY (`ID_H`) REFERENCES `hoa` (`ID_H`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chitiethaohut`
--

LOCK TABLES `chitiethaohut` WRITE;
/*!40000 ALTER TABLE `chitiethaohut` DISABLE KEYS */;
INSERT INTO `chitiethaohut` VALUES (1,1,1,10),(2,1,6,2);
/*!40000 ALTER TABLE `chitiethaohut` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chitietphieunhap`
--

DROP TABLE IF EXISTS `chitietphieunhap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chitietphieunhap` (
  `ID_CTPN` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_PN` int(10) unsigned NOT NULL,
  `ID_H` int(10) unsigned NOT NULL,
  `SoLuong` int(10) unsigned NOT NULL,
  `GiaNhap` decimal(12,0) NOT NULL,
  `ThanhTien` decimal(14,0) NOT NULL,
  PRIMARY KEY (`ID_CTPN`),
  KEY `idx_ctpn_pn` (`ID_PN`),
  KEY `idx_ctpn_hoa` (`ID_H`),
  CONSTRAINT `fk_ctpn_hoa` FOREIGN KEY (`ID_H`) REFERENCES `hoa` (`ID_H`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpn_phieunhap` FOREIGN KEY (`ID_PN`) REFERENCES `phieunhap` (`ID_PN`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chitietphieunhap`
--

LOCK TABLES `chitietphieunhap` WRITE;
/*!40000 ALTER TABLE `chitietphieunhap` DISABLE KEYS */;
INSERT INTO `chitietphieunhap` VALUES (1,1,1,150,9000,1350000),(2,1,3,65,14000,910000),(3,1,4,100,18000,1800000),(4,2,6,10,45000,450000),(5,2,8,20,32000,640000);
/*!40000 ALTER TABLE `chitietphieunhap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `diachinguoidung`
--

DROP TABLE IF EXISTS `diachinguoidung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `diachinguoidung` (
  `ID_DC` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_ND` int(10) unsigned NOT NULL,
  `TenNguoiLienHe` varchar(120) NOT NULL,
  `SDT` varchar(20) NOT NULL,
  `DiaChiChiTiet` varchar(255) NOT NULL,
  `LoaiDiaChi` varchar(20) NOT NULL DEFAULT 'NhaRieng',
  `MacDinh` tinyint(1) NOT NULL DEFAULT 0,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID_DC`),
  KEY `idx_dc_nd_macdinh` (`ID_ND`,`MacDinh`),
  CONSTRAINT `fk_dc_nguoidung` FOREIGN KEY (`ID_ND`) REFERENCES `nguoidung` (`ID_ND`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diachinguoidung`
--

LOCK TABLES `diachinguoidung` WRITE;
/*!40000 ALTER TABLE `diachinguoidung` DISABLE KEYS */;
INSERT INTO `diachinguoidung` VALUES (1,4,'Phạm Ngọc Lan','0987654321','Số 18, Khu 2, Phường Hiệp Hoà, Quảng Ninh','NhaRieng',1,'2026-11-25 10:05:00'),(2,4,'Phạm Ngọc Lan','0987654321','Tầng 3, Tòa nhà Văn phòng, Phường Hiệp Hoà, Quảng Ninh','VanPhong',0,'2026-11-26 09:00:00');
/*!40000 ALTER TABLE `diachinguoidung` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donhang`
--

DROP TABLE IF EXISTS `donhang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `donhang` (
  `ID_DH` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_ND` int(10) unsigned DEFAULT NULL,
  `ID_KhachHang` int(10) unsigned DEFAULT NULL,
  `NgayLapDon` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayDuyet` datetime DEFAULT NULL,
  `TenKhach` varchar(120) NOT NULL,
  `SDTKhach` varchar(20) NOT NULL,
  `DiaChiGiao` varchar(255) NOT NULL,
  `NgayGiao` datetime NOT NULL,
  `TrangThaiDon` varchar(30) NOT NULL DEFAULT 'ChoXacNhan',
  `TenNguoiNhan` varchar(120) NOT NULL,
  `SDTNguoiNhan` varchar(20) NOT NULL,
  `GhiChu` varchar(255) DEFAULT NULL,
  `TongTien` decimal(14,0) NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_DH`),
  KEY `idx_dh_nd` (`ID_ND`),
  KEY `idx_dh_trangthai` (`TrangThaiDon`),
  KEY `idx_dh_sdt` (`SDTKhach`),
  KEY `idx_dh_ngaylap` (`NgayLapDon`),
  KEY `idx_dh_khachhang` (`ID_KhachHang`),
  CONSTRAINT `fk_dh_khachhang` FOREIGN KEY (`ID_KhachHang`) REFERENCES `nguoidung` (`ID_ND`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dh_nguoidung` FOREIGN KEY (`ID_ND`) REFERENCES `nguoidung` (`ID_ND`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donhang`
--

LOCK TABLES `donhang` WRITE;
/*!40000 ALTER TABLE `donhang` DISABLE KEYS */;
INSERT INTO `donhang` VALUES (1,2,NULL,'2026-11-25 09:15:00',NULL,'Lê Quốc Bảo','0912345678','25 Nguyễn Huệ, Quận 1, TP.HCM','2026-11-26 10:00:00','HoanThanh','Phạm Ngọc Lan','0987654321','Ghi thiệp: Chúc mừng kỷ niệm 2 năm!',450000),(2,NULL,NULL,'2026-11-26 14:20:00',NULL,'Võ Hoàng Yến','0938112233','88 Pasteur, Quận 3, TP.HCM','2026-11-27 09:00:00','ChoXacNhan','Công ty TNHH Ánh Dương','02838223344','Giao trước 9h sáng giúp mình',1040000);
/*!40000 ALTER TABLE `donhang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `haohut`
--

DROP TABLE IF EXISTS `haohut`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `haohut` (
  `ID_HH` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_ND` int(10) unsigned NOT NULL,
  `NgayGhiNhan` datetime NOT NULL DEFAULT current_timestamp(),
  `LyDo` varchar(255) NOT NULL,
  PRIMARY KEY (`ID_HH`),
  KEY `idx_haohut_nd` (`ID_ND`),
  KEY `idx_haohut_ngay` (`NgayGhiNhan`),
  CONSTRAINT `fk_haohut_nguoidung` FOREIGN KEY (`ID_ND`) REFERENCES `nguoidung` (`ID_ND`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `haohut`
--

LOCK TABLES `haohut` WRITE;
/*!40000 ALTER TABLE `haohut` DISABLE KEYS */;
INSERT INTO `haohut` VALUES (1,2,'2026-11-25 18:00:00','Hoa bị dập cánh trong quá trình vận chuyển sáng');
/*!40000 ALTER TABLE `haohut` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hoa`
--

DROP TABLE IF EXISTS `hoa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hoa` (
  `ID_H` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenHoa` varchar(150) NOT NULL,
  `ID_LH` int(10) unsigned NOT NULL,
  `SoLuongTon` int(11) NOT NULL DEFAULT 0,
  `HinhAnh` varchar(255) DEFAULT NULL,
  `TrangThai` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_H`),
  KEY `idx_hoa_loai` (`ID_LH`),
  KEY `idx_hoa_ton` (`SoLuongTon`),
  CONSTRAINT `fk_hoa_loaihoa` FOREIGN KEY (`ID_LH`) REFERENCES `loaihoa` (`ID_LH`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hoa`
--

LOCK TABLES `hoa` WRITE;
/*!40000 ALTER TABLE `hoa` DISABLE KEYS */;
INSERT INTO `hoa` VALUES (1,'Hoa Hồng Đỏ Đà Lạt',1,140,'images/hoa/hoa-hong-do.jpg',1),(2,'Hoa Hồng Kem Dâu',1,85,'images/hoa/hoa-hong-kem.jpg',1),(3,'Hoa Hướng Dương Lớn',2,60,'images/hoa/hoa-huong-duong.jpg',1),(4,'Hoa Baby Trắng Hà Lan',3,95,'images/hoa/hoa-baby-trang.jpg',1),(5,'Lá Bạc Eucalyptus',3,120,'images/hoa/la-bac-eucalyptus.jpg',1),(6,'Hoa Tulip Hồng Phấn',4,8,'images/hoa/hoa-tulip-hong.jpg',1),(7,'Hoa Mẫu Đơn Phấn',4,0,'images/hoa/hoa-mau-don.jpg',1),(8,'Hoa Cẩm Tú Cầu Xanh',4,18,'images/hoa/hoa-cam-tu-cau.jpg',1);
/*!40000 ALTER TABLE `hoa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lichsugia`
--

DROP TABLE IF EXISTS `lichsugia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lichsugia` (
  `ID_GB` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_SP` int(10) unsigned NOT NULL,
  `GiaBan` decimal(12,0) NOT NULL,
  `NgayBatDau` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayKetThuc` datetime DEFAULT NULL,
  PRIMARY KEY (`ID_GB`),
  KEY `idx_lsg_sp_ngay` (`ID_SP`,`NgayBatDau`,`NgayKetThuc`),
  CONSTRAINT `fk_lsg_sanpham` FOREIGN KEY (`ID_SP`) REFERENCES `sanpham` (`ID_SP`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lichsugia`
--

LOCK TABLES `lichsugia` WRITE;
/*!40000 ALTER TABLE `lichsugia` DISABLE KEYS */;
INSERT INTO `lichsugia` VALUES (1,1,420000,'2026-01-01 00:00:00','2026-09-30 23:59:59'),(2,1,450000,'2026-10-01 00:00:00',NULL),(3,2,520000,'2026-10-01 00:00:00',NULL),(4,3,380000,'2026-10-01 00:00:00',NULL),(5,4,650000,'2026-10-15 00:00:00',NULL),(6,5,590000,'2026-10-15 00:00:00',NULL),(7,6,890000,'2026-11-01 00:00:00',NULL);
/*!40000 ALTER TABLE `lichsugia` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `loaihoa`
--

DROP TABLE IF EXISTS `loaihoa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `loaihoa` (
  `ID_LH` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenLH` varchar(100) NOT NULL,
  `TrangThai` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_LH`),
  KEY `idx_loaihoa_trangthai` (`TrangThai`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loaihoa`
--

LOCK TABLES `loaihoa` WRITE;
/*!40000 ALTER TABLE `loaihoa` DISABLE KEYS */;
INSERT INTO `loaihoa` VALUES (1,'Hoa Hồng',1),(2,'Hoa Hướng Dương',1),(3,'Hoa Phụ & Lá Trang Trí',1),(4,'Hoa Nhập Khẩu',1);
/*!40000 ALTER TABLE `loaihoa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `loaisanpham`
--

DROP TABLE IF EXISTS `loaisanpham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `loaisanpham` (
  `ID_LSP` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenLoaiSanPham` varchar(120) NOT NULL,
  `TrangThai` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_LSP`),
  KEY `idx_lsp_trangthai` (`TrangThai`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loaisanpham`
--

LOCK TABLES `loaisanpham` WRITE;
/*!40000 ALTER TABLE `loaisanpham` DISABLE KEYS */;
INSERT INTO `loaisanpham` VALUES (1,'Bó Hoa Tươi',1),(2,'Giỏ Hoa Chúc Mừng',1),(3,'Hoa Cưới & Sự Kiện',1);
/*!40000 ALTER TABLE `loaisanpham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menu`
--

DROP TABLE IF EXISTS `menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menu` (
  `ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_Cha` int(10) unsigned NOT NULL DEFAULT 0,
  `TenMenu` varchar(150) NOT NULL,
  `MoTa` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `MaQuyen` varchar(60) DEFAULT NULL,
  `ViTri` varchar(20) NOT NULL DEFAULT 'storefront',
  `ThuTu` int(10) unsigned NOT NULL DEFAULT 0,
  `TrangThai` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID`),
  KEY `idx_menu_cha` (`ID_Cha`),
  KEY `fk_menu_quyen` (`MaQuyen`),
  CONSTRAINT `fk_menu_quyen` FOREIGN KEY (`MaQuyen`) REFERENCES `quyen` (`MaQuyen`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menu`
--

LOCK TABLES `menu` WRITE;
/*!40000 ALTER TABLE `menu` DISABLE KEYS */;
INSERT INTO `menu` VALUES (1,0,'Trang chủ','Trang chủ tiệm hoa Hanamiao','index.php?page=home','public','storefront',1,1),(2,0,'Sản phẩm hoa','Danh mục tất cả sản phẩm hoa','index.php?page=products','public','storefront',2,1),(3,2,'Bó hoa tươi','Các mẫu bó hoa tặng sinh nhật, kỷ niệm','index.php?page=products&lsp=1','public','storefront',1,1),(4,2,'Giỏ hoa chúc mừng','Giỏ hoa khai trương, sự kiện','index.php?page=products&lsp=2','public','storefront',2,1),(5,2,'Hoa cưới & sự kiện','Hoa cầm tay cô dâu và trang trí','index.php?page=products&lsp=3','public','storefront',3,1),(6,3,'Hoa hồng tình yêu','Bó hoa chủ đạo từ hoa hồng','index.php?page=products&lsp=1&q=Hồng','public','storefront',1,1),(7,0,'Giỏ hàng','Xem giỏ hàng đang chọn','index.php?page=cart','public','storefront',3,1),(8,0,'Tra cứu đơn hàng','Kiểm tra trạng thái giao hoa','index.php?page=order_lookup','public','storefront',4,1),(10,0,'Vận hành','Nhóm chức năng vận hành hằng ngày',NULL,NULL,'admin',1,1),(11,10,'Tổng quan','Màn hình thống kê nhanh Dashboard','index.php?page=dashboard','dashboard.view','admin',1,1),(12,10,'Đơn hàng','Quản lý và duyệt đơn đặt hoa','index.php?page=orders','order.view','admin',2,1),(13,10,'Thông báo','Trung tâm thông báo nghiệp vụ','index.php?page=notifications','notification.view','admin',3,1),(14,10,'Báo cáo thống kê','Thống kê doanh thu, đơn hàng, nhập kho và hao hụt','index.php?page=reports','order.report','admin',4,1),(20,0,'Sản phẩm & Giá','Nhóm chức năng quản trị sản phẩm và giá bán',NULL,NULL,'admin',2,1),(21,20,'Loại sản phẩm','Danh mục loại sản phẩm hoa','index.php?page=product_types','product.view','admin',1,1),(22,20,'Sản phẩm hoa','Danh sách bó hoa, giỏ hoa bán ra','index.php?page=products','product.view','admin',2,1),(23,20,'Thành phần bó','Định mức số bông hoa cho từng sản phẩm','index.php?page=product_bom','bom.manage','admin',3,1),(24,20,'Lịch sử giá','Quản lý các đợt giá bán theo thời gian','index.php?page=product_prices','price.manage','admin',4,1),(30,0,'Kho hoa tươi','Nhóm chức năng quản lý tồn kho nguyên liệu hoa',NULL,NULL,'admin',3,1),(31,30,'Loại hoa','Danh mục phân loại hoa tươi','index.php?page=flower_types','flower.view','admin',1,1),(32,30,'Tồn kho hoa','Theo dõi số lượng bông tồn kho thực tế','index.php?page=flowers','flower.view','admin',2,1),(33,30,'Nhà cung cấp','Danh mục nhà vườn và đối tác cung ứng','index.php?page=suppliers','supplier.manage','admin',3,1),(34,30,'Phiếu nhập kho','Lập và xem phiếu nhập hoa nguyên liệu','index.php?page=imports','import.manage','admin',4,1),(35,30,'Hao hụt hoa','Ghi nhận hoa hư hỏng, héo úa','index.php?page=wastage','wastage.manage','admin',5,1),(40,0,'Hệ thống','Nhóm chức năng quản trị tài khoản, phân quyền và menu',NULL,NULL,'admin',4,1),(41,40,'Người dùng','Quản lý tài khoản nhân viên và khách hàng','index.php?page=users','user.manage','admin',1,1),(42,40,'Phân quyền RBAC','Cấp và thu hồi quyền theo vai trò','index.php?page=permissions','permission.manage','admin',2,1),(43,40,'Menu đa cấp','Cấu hình menu đa cấp và gắn mã quyền','index.php?page=menus','menu.manage','admin',3,1);
/*!40000 ALTER TABLE `menu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nguoidung`
--

DROP TABLE IF EXISTS `nguoidung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nguoidung` (
  `ID_ND` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenND` varchar(120) NOT NULL,
  `TenDangNhap` varchar(60) NOT NULL,
  `Email` varchar(150) NOT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `MaVaiTro` varchar(30) NOT NULL DEFAULT 'nhanvien',
  `TrangThai` tinyint(1) NOT NULL DEFAULT 1,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID_ND`),
  UNIQUE KEY `uq_nguoidung_tendangnhap` (`TenDangNhap`),
  UNIQUE KEY `uq_nguoidung_email` (`Email`),
  KEY `idx_nguoidung_quyen` (`MaVaiTro`,`TrangThai`),
  CONSTRAINT `fk_nguoidung_vaitro` FOREIGN KEY (`MaVaiTro`) REFERENCES `vaitro` (`MaVaiTro`) ON DELETE NO ACTION ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nguoidung`
--

LOCK TABLES `nguoidung` WRITE;
/*!40000 ALTER TABLE `nguoidung` DISABLE KEYS */;
INSERT INTO `nguoidung` VALUES (1,'Nguyễn Minh Anh','admin','admin@hanamiao.local','$2y$10$X4aZQdB.PrJqNgxrDgEKY.lBTnMKI515rPTjwy1C8BDq//ZnODCni','admin',1,'2026-12-12 16:51:09'),(2,'Trần Thu Hà','nhanvien','nhanvien@hanamiao.local','$2y$10$pxLNeeHTC.bJWg9TZ.uxt.RTRI1xRLE8wrkv6bJnF0ILpC8B1zRGW','nhanvien',1,'2026-12-12 16:51:09'),(3,'Lê Minh Hoàng','quanly','quanly@hanamiao.local','$2y$10$yH41mGDqSwWKp4pO5VQJyOSNhKyAN5LaQ1FvqCYoGXot6wtZym8qS','quanly',1,'2026-11-22 09:00:00'),(4,'Phạm Ngọc Lan','khachhang','khachhang@hanamiao.local','$2y$10$V6/ZodPBfBHZZHSvfq/.g.VLciAbA9l8P8u8ZhIop1rI7i90TQI8.','khachhang',1,'2026-11-25 10:00:00');
/*!40000 ALTER TABLE `nguoidung` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nhacungcap`
--

DROP TABLE IF EXISTS `nhacungcap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nhacungcap` (
  `ID_NCC` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenNCC` varchar(150) NOT NULL,
  `SDT` varchar(20) NOT NULL,
  `DiaChi` varchar(255) NOT NULL,
  `TrangThai` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_NCC`),
  KEY `idx_ncc_trangthai` (`TrangThai`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nhacungcap`
--

LOCK TABLES `nhacungcap` WRITE;
/*!40000 ALTER TABLE `nhacungcap` DISABLE KEYS */;
INSERT INTO `nhacungcap` VALUES (1,'Nông trại Hoa Đà Lạt Hasfarm','02633824947','450 Nguyên Tử Lực, Phường 8, TP. Đà Lạt',1),(2,'Vườn Hoa Tươi Làng Vạn Thành','0918456123','40 Vạn Thành, Phường 5, TP. Đà Lạt',1),(3,'Hoa Nhập Khẩu Phương Nam','0909321654','128 Hồ Thị Kỷ, Phường 1, Quận 10, TP.HCM',1);
/*!40000 ALTER TABLE `nhacungcap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phieunhap`
--

DROP TABLE IF EXISTS `phieunhap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phieunhap` (
  `ID_PN` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_ND` int(10) unsigned NOT NULL,
  `ID_NCC` int(10) unsigned NOT NULL,
  `NgayLapPhieu` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID_PN`),
  KEY `idx_pn_nd` (`ID_ND`),
  KEY `idx_pn_ncc` (`ID_NCC`),
  KEY `idx_pn_ngay` (`NgayLapPhieu`),
  CONSTRAINT `fk_pn_nguoidung` FOREIGN KEY (`ID_ND`) REFERENCES `nguoidung` (`ID_ND`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pn_nhacungcap` FOREIGN KEY (`ID_NCC`) REFERENCES `nhacungcap` (`ID_NCC`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phieunhap`
--

LOCK TABLES `phieunhap` WRITE;
/*!40000 ALTER TABLE `phieunhap` DISABLE KEYS */;
INSERT INTO `phieunhap` VALUES (1,1,1,'2026-11-24 06:30:00'),(2,2,3,'2026-11-25 07:00:00');
/*!40000 ALTER TABLE `phieunhap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quyen`
--

DROP TABLE IF EXISTS `quyen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quyen` (
  `MaQuyen` varchar(60) NOT NULL,
  `TenQuyen` varchar(120) NOT NULL,
  `MoTa` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`MaQuyen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quyen`
--

LOCK TABLES `quyen` WRITE;
/*!40000 ALTER TABLE `quyen` DISABLE KEYS */;
INSERT INTO `quyen` VALUES ('bom.manage','Quản lý thành phần bó','Thiết lập định mức hoa nguyên liệu cho từng sản phẩm'),('dashboard.view','Xem tổng quan','Truy cập màn hình Tổng quan (Dashboard) khu vực quản trị'),('flower.create','Thêm hoa nguyên liệu','Thêm mới loại hoa và hoa tươi nguyên liệu'),('flower.delete','Khóa/Ẩn hoa nguyên liệu','Ngừng sử dụng hoa hoặc loại hoa'),('flower.update','Sửa hoa nguyên liệu','Cập nhật thông tin hoa và loại hoa'),('flower.view','Xem kho hoa','Xem tồn kho hoa tươi và danh mục loại hoa'),('import.manage','Quản lý phiếu nhập kho','Lập và xem chi tiết phiếu nhập hoa tươi'),('menu.manage','Quản lý menu đa cấp','Thêm, sửa, xóa và gán quyền cho menu đa cấp'),('notification.view','Xem & xử lý thông báo','Xem trung tâm thông báo và đánh dấu đã đọc'),('order.report','Báo cáo thống kê','Xem thống kê doanh thu, đơn hàng, nhập kho và hao hụt'),('order.update','Xử lý đơn hàng','Duyệt, chuyển trạng thái và hủy đơn hàng (trừ/hoàn kho)'),('order.view','Xem đơn hàng','Xem danh sách và chi tiết đơn đặt hoa'),('permission.manage','Quản lý phân quyền','Cấp và thu hồi quyền cho vai trò (chỉ dành cho Admin)'),('price.manage','Quản lý lịch sử giá','Thiết lập đợt giá mới và tự động đóng giá cũ'),('product.create','Thêm sản phẩm','Thêm mới sản phẩm và loại sản phẩm'),('product.delete','Khóa/Ẩn sản phẩm','Ngừng kinh doanh hoặc khóa sản phẩm và loại sản phẩm'),('product.search','Tìm kiếm sản phẩm','Tìm kiếm và lọc sản phẩm trên cửa hàng'),('product.update','Sửa sản phẩm','Cập nhật thông tin sản phẩm và loại sản phẩm'),('product.view','Xem sản phẩm','Xem danh sách sản phẩm và loại sản phẩm'),('public','Truy cập công khai','Mọi người kể cả khách vãng lai đều được phép truy cập'),('supplier.manage','Quản lý nhà cung cấp','Thêm, sửa, khóa nhà cung cấp hoa tươi'),('user.manage','Quản lý người dùng','Đăng ký, cập nhật và khóa/mở tài khoản hệ thống'),('wastage.manage','Quản lý hao hụt hoa','Ghi nhận và theo dõi phiếu hao hụt hoa hỏng');
/*!40000 ALTER TABLE `quyen` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sanpham`
--

DROP TABLE IF EXISTS `sanpham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sanpham` (
  `ID_SP` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TenSanPham` varchar(180) NOT NULL,
  `ID_LSP` int(10) unsigned NOT NULL,
  `HinhAnh` varchar(255) DEFAULT NULL,
  `MoTa` text DEFAULT NULL,
  `TrangThai` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_SP`),
  KEY `idx_sp_lsp` (`ID_LSP`),
  KEY `idx_sp_trangthai` (`TrangThai`),
  CONSTRAINT `fk_sanpham_loaisanpham` FOREIGN KEY (`ID_LSP`) REFERENCES `loaisanpham` (`ID_LSP`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sanpham`
--

LOCK TABLES `sanpham` WRITE;
/*!40000 ALTER TABLE `sanpham` DISABLE KEYS */;
INSERT INTO `sanpham` VALUES (1,'Bó Hoa Hồng Đỏ Phối Baby Trắng Cao Cấp Kỷ Niệm Ngày Cưới',1,'images/sanpham/bo-hoa-hong-do.jpg','Kết hợp 15 bông hồng đỏ Đà Lạt tuyển chọn cùng hoa baby trắng và lá bạc thơm dịu, gói giấy lụa Hàn Quốc sang trọng.',1),(2,'Giỏ Hoa Nắng Mai Hướng Dương',2,'images/sanpham/gio-hoa-huong-duong.jpg','Giỏ hoa hướng dương rực rỡ phối cùng baby trắng và lá phụ, thích hợp tặng khai trương, sinh nhật và tốt nghiệp.',1),(3,'Bó Hoa Hồng Kem Dâu Ngọt Ngào',1,'images/sanpham/bo-hoa-hong-kem.jpg','Phong cách nhẹ nhàng với hoa hồng kem dâu thanh lịch, tặng người thương hoặc dịp 8/3, 20/10.',1),(4,'Bó Hoa Tulip Hồng Tinh Khôi',1,'images/sanpham/bo-hoa-tulip-hong.jpg','Bó hoa tulip nhập khẩu màu hồng phấn thanh tao, số lượng có hạn theo đợt nhập mỗi sáng.',1),(5,'Giỏ Hoa Cẩm Tú Cầu & Hồng Kem',2,'images/sanpham/gio-hoa-cam-tu-cau.jpg','Sắc xanh dịu nhẹ của cẩm tú cầu hòa quyện cùng hồng kem dâu tạo cảm giác thư thái.',1),(6,'Bó Hoa Mẫu Đơn Phấn Cổ Điển',3,'images/sanpham/bo-hoa-mau-don.jpg','Thiết kế hoa cầm tay phong cách cổ điển bằng mẫu đơn phấn nhập khẩu.',1);
/*!40000 ALTER TABLE `sanpham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thanhphanbo`
--

DROP TABLE IF EXISTS `thanhphanbo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `thanhphanbo` (
  `ID_TPB` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ID_SP` int(10) unsigned NOT NULL,
  `ID_H` int(10) unsigned NOT NULL,
  `SoBong` int(10) unsigned NOT NULL,
  PRIMARY KEY (`ID_TPB`),
  UNIQUE KEY `uq_tpb_sp_hoa` (`ID_SP`,`ID_H`),
  KEY `idx_tpb_hoa` (`ID_H`),
  CONSTRAINT `fk_tpb_hoa` FOREIGN KEY (`ID_H`) REFERENCES `hoa` (`ID_H`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tpb_sanpham` FOREIGN KEY (`ID_SP`) REFERENCES `sanpham` (`ID_SP`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thanhphanbo`
--

LOCK TABLES `thanhphanbo` WRITE;
/*!40000 ALTER TABLE `thanhphanbo` DISABLE KEYS */;
INSERT INTO `thanhphanbo` VALUES (1,1,1,15),(2,1,4,3),(3,1,5,4),(4,2,3,8),(5,2,4,4),(6,2,5,5),(7,3,2,12),(8,3,4,2),(9,4,6,5),(10,4,5,3),(11,5,8,3),(12,5,2,10),(13,6,7,5);
/*!40000 ALTER TABLE `thanhphanbo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vaitro`
--

DROP TABLE IF EXISTS `vaitro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vaitro` (
  `MaVaiTro` varchar(30) NOT NULL,
  `TenVaiTro` varchar(100) NOT NULL,
  `MoTa` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`MaVaiTro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vaitro`
--

LOCK TABLES `vaitro` WRITE;
/*!40000 ALTER TABLE `vaitro` DISABLE KEYS */;
INSERT INTO `vaitro` VALUES ('admin','Quản trị viên','Toàn quyền hệ thống theo mã PHP, quản trị tài khoản, phân quyền và menu'),('guest','Khách vãng lai','Người truy cập chưa đăng nhập trên Storefront'),('khachhang','Khách hàng','Thành viên mua hoa trên Storefront, quản lý thông tin cá nhân và tra cứu đơn'),('nhanvien','Nhân viên','Vận hành đơn hàng, xem sản phẩm/kho hoa, lập phiếu nhập và ghi nhận hao hụt'),('quanly','Quản lý cửa hàng','Quản lý toàn bộ nghiệp vụ bán hàng, sản phẩm, giá, kho hoa và xem báo cáo thống kê');
/*!40000 ALTER TABLE `vaitro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vaitroquyen`
--

DROP TABLE IF EXISTS `vaitroquyen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vaitroquyen` (
  `MaVaiTro` varchar(30) NOT NULL,
  `MaQuyen` varchar(60) NOT NULL,
  PRIMARY KEY (`MaVaiTro`,`MaQuyen`),
  KEY `idx_vtq_quyen` (`MaQuyen`),
  CONSTRAINT `fk_vtq_quyen` FOREIGN KEY (`MaQuyen`) REFERENCES `quyen` (`MaQuyen`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_vtq_vaitro` FOREIGN KEY (`MaVaiTro`) REFERENCES `vaitro` (`MaVaiTro`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vaitroquyen`
--

LOCK TABLES `vaitroquyen` WRITE;
/*!40000 ALTER TABLE `vaitroquyen` DISABLE KEYS */;
INSERT INTO `vaitroquyen` VALUES ('guest','product.search'),('guest','product.view'),('guest','public'),('khachhang','product.search'),('khachhang','product.view'),('khachhang','public'),('nhanvien','dashboard.view'),('nhanvien','flower.view'),('nhanvien','import.manage'),('nhanvien','notification.view'),('nhanvien','order.update'),('nhanvien','order.view'),('nhanvien','product.search'),('nhanvien','product.view'),('nhanvien','public'),('nhanvien','wastage.manage'),('quanly','bom.manage'),('quanly','dashboard.view'),('quanly','flower.create'),('quanly','flower.delete'),('quanly','flower.update'),('quanly','flower.view'),('quanly','import.manage'),('quanly','notification.view'),('quanly','order.report'),('quanly','order.update'),('quanly','order.view'),('quanly','price.manage'),('quanly','product.create'),('quanly','product.delete'),('quanly','product.search'),('quanly','product.update'),('quanly','product.view'),('quanly','public'),('quanly','supplier.manage'),('quanly','wastage.manage');
/*!40000 ALTER TABLE `vaitroquyen` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'hanamiao_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14 23:03:11
