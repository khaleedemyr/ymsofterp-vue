-- Setting fitur POS per outlet (kode = tbl_data_outlet.qr_code).
-- Jalankan manual di database ymsofterp.
--
-- void_ho_approval_enabled:
--   1 = void item / void order unpaid / void bill paid wajib approval HO (default)
--   0 = void langsung di level POS (tanpa approval HO), seperti perilaku lama

CREATE TABLE IF NOT EXISTS `pos_outlet_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_outlet` VARCHAR(64) NOT NULL COMMENT 'tbl_data_outlet.qr_code',
  `void_ho_approval_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pos_outlet_settings_kode` (`kode_outlet`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
