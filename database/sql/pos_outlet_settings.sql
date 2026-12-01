-- Setting fitur POS per outlet (kode = tbl_data_outlet.qr_code).
-- Jalankan manual di database ymsofterp.
--
-- void_ho_approval_enabled:
--   1 = void item / void order unpaid / void bill paid wajib approval HO
--   0 = void langsung di level POS (tanpa approval HO), seperti perilaku lama
--
-- Seed awal: SEMUA outlet OFF (0).

CREATE TABLE IF NOT EXISTS `pos_outlet_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_outlet` VARCHAR(64) NOT NULL COMMENT 'tbl_data_outlet.qr_code',
  `void_ho_approval_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pos_outlet_settings_kode` (`kode_outlet`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Isi / update semua outlet aktif+nonaktif yang punya qr_code → OFF
INSERT INTO `pos_outlet_settings` (`kode_outlet`, `void_ho_approval_enabled`, `created_at`, `updated_at`)
SELECT
  o.`qr_code`,
  0,
  NOW(),
  NOW()
FROM `tbl_data_outlet` o
WHERE o.`qr_code` IS NOT NULL
  AND TRIM(o.`qr_code`) <> ''
ON DUPLICATE KEY UPDATE
  `void_ho_approval_enabled` = 0,
  `updated_at` = NOW();
