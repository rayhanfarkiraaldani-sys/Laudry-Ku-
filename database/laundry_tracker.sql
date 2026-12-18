-- ============================================================
--  Laundry-ku · Skema Database Utama
--  Engine  : InnoDB
--  Charset : utf8mb4_unicode_ci
--  Dibuat  : 2026-10-19
--  JANGAN ubah file ini. Gunakan migrasi_*.sql untuk perubahan.
-- ============================================================

CREATE DATABASE IF NOT EXISTS laundry_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE laundry_tracker;

-- ----------------------------------------------------------
-- Tabel: admin
-- ----------------------------------------------------------
CREATE TABLE admin (
  id_admin      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)   NOT NULL,
  password_hash VARCHAR(255)  NOT NULL,
  nama          VARCHAR(100)      NULL,
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- Tabel: transaksi
-- ----------------------------------------------------------
CREATE TABLE transaksi (
  id_transaksi    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  kode_resi       VARCHAR(20)   NOT NULL,
  nama_pelanggan  VARCHAR(100)  NOT NULL,
  no_hp           VARCHAR(15)   NOT NULL,
  berat_kg        DECIMAL(5,2)  NOT NULL,
  deadline        DATE          NOT NULL,
  status          ENUM('Antre','Dicuci','Disetrika','Siap Diambil','Selesai')
                                NOT NULL DEFAULT 'Antre',
  id_admin        INT UNSIGNED  NOT NULL,
  created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_transaksi),
  UNIQUE KEY uq_transaksi_resi (kode_resi),
  KEY idx_transaksi_hp (no_hp),
  CONSTRAINT chk_berat CHECK (berat_kg > 0),
  CONSTRAINT fk_transaksi_admin
    FOREIGN KEY (id_admin) REFERENCES admin (id_admin)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- Tabel: riwayat_status
-- ----------------------------------------------------------
CREATE TABLE riwayat_status (
  id_riwayat    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  id_transaksi  INT UNSIGNED  NOT NULL,
  status        ENUM('Antre','Dicuci','Disetrika','Siap Diambil','Selesai') NOT NULL,
  waktu         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_riwayat),
  KEY idx_riwayat_transaksi (id_transaksi),
  CONSTRAINT fk_riwayat_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- Tabel: komplain
-- ----------------------------------------------------------
CREATE TABLE komplain (
  id_komplain   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  id_transaksi  INT UNSIGNED  NOT NULL,
  jenis         ENUM('Barang kurang','Barang tertukar','Rusak','Lainnya') NOT NULL,
  deskripsi     TEXT          NOT NULL,
  status_tiket  ENUM('Baru','Diproses','Selesai') NOT NULL DEFAULT 'Baru',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_komplain),
  KEY idx_komplain_transaksi (id_transaksi),
  CONSTRAINT fk_komplain_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
