-- ============================================================================
-- FILE: database/hanamiao_migration_phase6.sql
-- Nhiệm vụ: Nâng cấp CSDL hanamiao_db từ 18 bảng lên 19 bảng (Phase 6):
--   1. Thêm bảng DiaChiNguoiDung (Sổ nhiều địa chỉ chuẩn Shopee, 1 mặc định)
--   2. Thêm DonHang.ID_KhachHang (FK -> NguoiDung.ID_ND) tách khách đặt & NV duyệt
--   3. Thêm DonHang.NgayDuyet (ghi nhận thời điểm duyệt sang DangChuanBi)
-- ============================================================================

USE `hanamiao_db`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Bảng DiaChiNguoiDung
CREATE TABLE IF NOT EXISTS `DiaChiNguoiDung` (
    `ID_DC` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ID_ND` INT UNSIGNED NOT NULL,
    `TenNguoiLienHe` VARCHAR(120) NOT NULL,
    `SDT` VARCHAR(20) NOT NULL,
    `DiaChiChiTiet` VARCHAR(255) NOT NULL,
    `LoaiDiaChi` VARCHAR(20) NOT NULL DEFAULT 'NhaRieng',
    `MacDinh` TINYINT(1) NOT NULL DEFAULT 0,
    `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`ID_DC`),
    KEY `idx_dc_nd_macdinh` (`ID_ND`, `MacDinh`),
    CONSTRAINT `fk_dc_nguoidung` FOREIGN KEY (`ID_ND`)
        REFERENCES `NguoiDung` (`ID_ND`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Thêm DonHang.ID_KhachHang nếu chưa có
SET @has_id_kh := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'DonHang' AND COLUMN_NAME = 'ID_KhachHang');
SET @sql := IF(@has_id_kh = 0,
    'ALTER TABLE `DonHang` ADD COLUMN `ID_KhachHang` INT UNSIGNED DEFAULT NULL AFTER `ID_ND`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_idx_kh := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'DonHang' AND INDEX_NAME = 'idx_dh_khachhang');
SET @sql := IF(@has_idx_kh = 0,
    'ALTER TABLE `DonHang` ADD KEY `idx_dh_khachhang` (`ID_KhachHang`)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_fk_kh := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'DonHang' AND CONSTRAINT_NAME = 'fk_dh_khachhang');
SET @sql := IF(@has_fk_kh = 0,
    'ALTER TABLE `DonHang` ADD CONSTRAINT `fk_dh_khachhang` FOREIGN KEY (`ID_KhachHang`) REFERENCES `NguoiDung` (`ID_ND`) ON UPDATE CASCADE ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Thêm DonHang.NgayDuyet nếu chưa có
SET @has_ngayduyet := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'DonHang' AND COLUMN_NAME = 'NgayDuyet');
SET @sql := IF(@has_ngayduyet = 0,
    'ALTER TABLE `DonHang` ADD COLUMN `NgayDuyet` DATETIME DEFAULT NULL AFTER `NgayLapDon`',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;

