-- ============================================================================
-- FILE: database/hanamiao_migration_phase8.sql
-- Bổ sung cột TrangThai (TINYINT(1) DEFAULT 1) phục vụ xóa mềm (soft delete)
-- cho các bảng nghiệp vụ & cấu hình chưa có cột TrangThai.
-- ============================================================================

USE `hanamiao_db`;
SET NAMES utf8mb4;

ALTER TABLE `ThanhPhanBo`     ADD COLUMN IF NOT EXISTS `TrangThai` TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE `LichSuGia`       ADD COLUMN IF NOT EXISTS `TrangThai` TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE `PhieuNhap`       ADD COLUMN IF NOT EXISTS `TrangThai` TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE `HaoHut`          ADD COLUMN IF NOT EXISTS `TrangThai` TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE `DiaChiNguoiDung` ADD COLUMN IF NOT EXISTS `TrangThai` TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE `VaiTro`          ADD COLUMN IF NOT EXISTS `TrangThai` TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE `Quyen`           ADD COLUMN IF NOT EXISTS `TrangThai` TINYINT(1) NOT NULL DEFAULT 1;

