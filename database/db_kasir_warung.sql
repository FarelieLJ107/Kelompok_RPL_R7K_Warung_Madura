-- =====================================================================
-- Database  : db_kasir_warung
-- Aplikasi  : Kasir dan Manajemen Stok Warung Madura Berkah Bersama
-- Sumber    : Class Diagram CD-01 dan Analisis Database Tugas 6
-- Cara pakai: phpMyAdmin (XAMPP) > tab Import > pilih file ini > Go
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_kasir_warung
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_kasir_warung;

-- ---------------------------------------------------------------------
-- Tabel pengguna (kelas Pengguna)
-- dihapus_pada = NULL berarti akun Aktif; terisi berarti Akun Dihapus (SM-04)
-- ---------------------------------------------------------------------
CREATE TABLE pengguna (
  id_pengguna   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL,
  password      VARCHAR(255) NOT NULL COMMENT 'hash password_hash()',
  peran         ENUM('Pemilik','Pegawai') NOT NULL,
  dihapus_pada  DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id_pengguna),
  UNIQUE KEY uk_pengguna_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabel produk (kelas Produk)
-- status stok TIDAK disimpan: dihitung dari stok dan stok_minimum (FR-33)
-- ---------------------------------------------------------------------
CREATE TABLE produk (
  id_produk     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_produk   VARCHAR(20)  NOT NULL,
  nama_produk   VARCHAR(100) NOT NULL,
  satuan        VARCHAR(20)  NOT NULL,
  harga_jual    INT UNSIGNED NOT NULL,
  stok          INT UNSIGNED NOT NULL DEFAULT 0,
  stok_minimum  INT UNSIGNED NOT NULL DEFAULT 0,
  dihapus_pada  DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id_produk),
  UNIQUE KEY uk_produk_kode (kode_produk)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabel transaksi (kelas Transaksi)
-- ---------------------------------------------------------------------
CREATE TABLE transaksi (
  id_transaksi    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_transaksi    VARCHAR(20)  NOT NULL COMMENT 'format TRX-YYYYMMDD-NNNN',
  id_pengguna     INT UNSIGNED NOT NULL,
  waktu_transaksi DATETIME     NOT NULL,
  total_belanja   INT UNSIGNED NOT NULL,
  uang_dibayar    INT UNSIGNED NOT NULL,
  kembalian       INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_transaksi),
  UNIQUE KEY uk_transaksi_no (no_transaksi),
  KEY idx_transaksi_waktu (waktu_transaksi),
  CONSTRAINT fk_transaksi_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabel detail_transaksi (kelas DetailTransaksi, komposisi dari Transaksi)
-- harga_jual = harga saat transaksi (NFR-23)
-- ---------------------------------------------------------------------
CREATE TABLE detail_transaksi (
  id_detail     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_transaksi  INT UNSIGNED NOT NULL,
  id_produk     INT UNSIGNED NOT NULL,
  harga_jual    INT UNSIGNED NOT NULL,
  jumlah        INT UNSIGNED NOT NULL,
  subtotal      INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_detail),
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi)
    REFERENCES transaksi (id_transaksi) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_detail_produk FOREIGN KEY (id_produk)
    REFERENCES produk (id_produk) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DATA AWAL
-- Akun Pemilik dibuat sekali saat instalasi (SRS 2.7 c).
-- Password awal (WAJIB diganti melalui Reset Password / phpMyAdmin
-- sebelum dipakai di warung):
--   pemilik / pemilik123     siti / pegawai123     rizky / pegawai123
-- Nama dan data produk adalah DATA CONTOH (fiktif), sama dengan OD-01
-- Tugas 6. Ganti dengan data warung sebenarnya.
-- =====================================================================
INSERT INTO pengguna (nama, username, password, peran) VALUES
('Abdul Rohman',  'pemilik', '$2y$10$d21JGqE4UlCSdhRDQlLikuJFPZN9bwfnOIb36vIL7vHFpBYcqMxXq', 'Pemilik'),
('Siti Aminah',   'siti',    '$2y$10$iHjAV4uqn4VeAYfkGMHgDOZI5S7c0/bMzrATCTUxx7f7IQ2M65uFO', 'Pegawai'),
('Rizky Maulana', 'rizky',   '$2y$10$iHjAV4uqn4VeAYfkGMHgDOZI5S7c0/bMzrATCTUxx7f7IQ2M65uFO', 'Pegawai');

INSERT INTO produk (kode_produk, nama_produk, satuan, harga_jual, stok, stok_minimum) VALUES
('BRG001', 'Beras Premium 5 kg',        'karung',  78000, 10,  3),
('BRG002', 'Minyak Goreng 1 L',         'botol',   19000,  6,  5),
('BRG003', 'Mi Instan Goreng',          'bungkus',  3500,  5, 10),
('BRG004', 'Gula Pasir 1 kg',           'bungkus', 17500, 25,  5),
('BRG005', 'Telur Ayam',                'kg',      29000, 12,  4),
('BRG006', 'Air Mineral 600 ml',        'botol',    4000, 48, 12),
('BRG007', 'Kopi Sachet',               'saset',    1500, 30, 20),
('BRG008', 'Sabun Cuci Piring 400 ml',  'pouch',    9500, 15,  5),
('BRG009', 'Teh Celup isi 25',          'kotak',    7000, 10,  4),
('BRG010', 'Kecap Manis 220 ml',        'botol',    9000,  9,  3);
