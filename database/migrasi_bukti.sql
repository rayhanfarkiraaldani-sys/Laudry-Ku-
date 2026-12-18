-- ============================================================
--  Laundry-ku · Migrasi: Tambah kolom bukti_path ke komplain
--  Jalankan SETELAH laundry_tracker.sql sudah diimport.
-- ============================================================

USE laundry_tracker;

ALTER TABLE komplain
  ADD COLUMN bukti_path VARCHAR(255) NULL
    COMMENT 'Path relatif file bukti komplain di folder uploads/'
  AFTER deskripsi;
