-- ============================================================================
-- FILE: database/hanamiao_migration_rbac.sql
-- Nhiệm vụ: Nâng cấp CSDL hanamiao_db đang chạy từ bản 15 bảng lên 18 bảng
--           (RBAC 5 bảng) mà KHÔNG làm mất dữ liệu hiện có.
-- ============================================================================

USE `hanamiao_db`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tạo 3 bảng RBAC mới nếu chưa tồn tại
CREATE TABLE IF NOT EXISTS `VaiTro` (
    `MaVaiTro` VARCHAR(30) NOT NULL,
    `TenVaiTro` VARCHAR(100) NOT NULL,
    `MoTa` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`MaVaiTro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Quyen` (
    `MaQuyen` VARCHAR(60) NOT NULL,
    `TenQuyen` VARCHAR(120) NOT NULL,
    `MoTa` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`MaQuyen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `VaiTroQuyen` (
    `MaVaiTro` VARCHAR(30) NOT NULL,
    `MaQuyen` VARCHAR(60) NOT NULL,
    PRIMARY KEY (`MaVaiTro`, `MaQuyen`),
    KEY `idx_vtq_quyen` (`MaQuyen`),
    CONSTRAINT `fk_vtq_vaitro` FOREIGN KEY (`MaVaiTro`)
        REFERENCES `VaiTro` (`MaVaiTro`) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_vtq_quyen` FOREIGN KEY (`MaQuyen`)
        REFERENCES `Quyen` (`MaQuyen`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed danh mục VaiTro cơ bản trước khi gắn khóa ngoại cho NguoiDung
INSERT IGNORE INTO `VaiTro` (`MaVaiTro`, `TenVaiTro`, `MoTa`) VALUES
('admin', 'Quản trị viên', 'Toàn quyền hệ thống theo mã PHP'),
('quanly', 'Quản lý cửa hàng', 'Quản lý toàn bộ nghiệp vụ và xem thống kê'),
('nhanvien', 'Nhân viên', 'Vận hành đơn hàng, xem sản phẩm/kho, nhập kho, hao hụt'),
('khachhang', 'Khách hàng', 'Khách hàng thành viên Storefront'),
('guest', 'Khách vãng lai', 'Người dùng chưa đăng nhập');

-- 2. Nâng cấp bảng NguoiDung: thêm Email, NgayTao; chuyển Quyen -> MaVaiTro
SET @has_email := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'NguoiDung' AND COLUMN_NAME = 'Email');
SET @sql := IF(@has_email = 0,
    'ALTER TABLE `NguoiDung` ADD COLUMN `Email` VARCHAR(150) NULL AFTER `TenDangNhap`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `NguoiDung`
SET `Email` = CONCAT(`TenDangNhap`, '@hanamiao.local')
WHERE `Email` IS NULL OR TRIM(`Email`) = '';

ALTER TABLE `NguoiDung` MODIFY COLUMN `Email` VARCHAR(150) NOT NULL;

SET @has_uq_email := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'NguoiDung' AND INDEX_NAME = 'uq_nguoidung_email');
SET @sql := IF(@has_uq_email = 0,
    'ALTER TABLE `NguoiDung` ADD UNIQUE KEY `uq_nguoidung_email` (`Email`)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_quyen_col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'NguoiDung' AND COLUMN_NAME = 'Quyen');
SET @has_mavaitro_col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'NguoiDung' AND COLUMN_NAME = 'MaVaiTro');
SET @sql := IF(@has_quyen_col = 1 AND @has_mavaitro_col = 0,
    'ALTER TABLE `NguoiDung` CHANGE COLUMN `Quyen` `MaVaiTro` VARCHAR(30) NOT NULL DEFAULT ''nhanvien''',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_ngaytao := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'NguoiDung' AND COLUMN_NAME = 'NgayTao');
SET @sql := IF(@has_ngaytao = 0,
    'ALTER TABLE `NguoiDung` ADD COLUMN `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `TrangThai`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `NguoiDung` SET `MaVaiTro` = 'nhanvien'
WHERE `MaVaiTro` NOT IN (SELECT `MaVaiTro` FROM `VaiTro`);

SET @has_fk_nd := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'NguoiDung' AND CONSTRAINT_NAME = 'fk_nguoidung_vaitro');
SET @sql := IF(@has_fk_nd = 0,
    'ALTER TABLE `NguoiDung` ADD CONSTRAINT `fk_nguoidung_vaitro` FOREIGN KEY (`MaVaiTro`) REFERENCES `VaiTro` (`MaVaiTro`) ON UPDATE CASCADE ON DELETE RESTRICT',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Nâng cấp bảng Menu: thêm MaQuyen, ViTri, ThuTu, TrangThai
SET @has_mq := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Menu' AND COLUMN_NAME = 'MaQuyen');
SET @sql := IF(@has_mq = 0,
    'ALTER TABLE `Menu` ADD COLUMN `MaQuyen` VARCHAR(60) DEFAULT NULL AFTER `url`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_vt := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Menu' AND COLUMN_NAME = 'ViTri');
SET @sql := IF(@has_vt = 0,
    'ALTER TABLE `Menu` ADD COLUMN `ViTri` VARCHAR(20) NOT NULL DEFAULT ''storefront'' AFTER `MaQuyen`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_tt := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Menu' AND COLUMN_NAME = 'ThuTu');
SET @sql := IF(@has_tt = 0,
    'ALTER TABLE `Menu` ADD COLUMN `ThuTu` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `ViTri`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_tr := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Menu' AND COLUMN_NAME = 'TrangThai');
SET @sql := IF(@has_tr = 0,
    'ALTER TABLE `Menu` ADD COLUMN `TrangThai` TINYINT(1) NOT NULL DEFAULT 1 AFTER `ThuTu`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_fk_menu := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Menu' AND CONSTRAINT_NAME = 'fk_menu_quyen');
SET @sql := IF(@has_fk_menu = 0,
    'ALTER TABLE `Menu` ADD CONSTRAINT `fk_menu_quyen` FOREIGN KEY (`MaQuyen`) REFERENCES `Quyen` (`MaQuyen`) ON UPDATE CASCADE ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;

