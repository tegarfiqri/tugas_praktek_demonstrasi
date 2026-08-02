-- Sistem Informasi Rumah Sakit (plain PHP)
-- Import: MYSQL_PWD=passwordmysqlnya mysql -u userdbna < database.sql
-- Mengimpor ulang file ini akan MERESET seluruh data.

CREATE DATABASE IF NOT EXISTS rumahsakit_php
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rumahsakit_php;

DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS resep;
DROP TABLE IF EXISTS rekam_medis;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS obat;
DROP TABLE IF EXISTS dokter;
DROP TABLE IF EXISTS pasien;

CREATE TABLE pasien (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  tanggal_lahir DATE NOT NULL,
  alamat        TEXT NOT NULL,
  telepon       VARCHAR(15) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE dokter (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  spesialis  VARCHAR(50) NOT NULL,
  telepon    VARCHAR(15) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- role: admin (superuser), dokter, apoteker, kasir.
-- dokter_id menautkan akun role 'dokter' ke data master dokter.
CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       VARCHAR(15) NOT NULL DEFAULT 'admin',
  dokter_id  INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (dokter_id) REFERENCES dokter(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE obat (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama_obat  VARCHAR(100) NOT NULL,
  harga      INT NOT NULL,
  stok       INT NOT NULL DEFAULT 0,
  satuan     VARCHAR(20) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE rekam_medis (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  pasien_id     INT NOT NULL,
  dokter_id     INT NOT NULL,
  tanggal       DATE NOT NULL,
  keluhan       TEXT NOT NULL,
  diagnosa      TEXT NOT NULL,
  tindakan      TEXT NOT NULL,
  biaya_periksa INT NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pasien_id) REFERENCES pasien(id),
  FOREIGN KEY (dokter_id) REFERENCES dokter(id)
) ENGINE=InnoDB;

-- status: 'diresepkan' (belum diserahkan apoteker, stok belum berkurang)
--         'diserahkan' (obat sudah diserahkan, stok sudah dikurangi)
CREATE TABLE resep (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  rekam_medis_id INT NOT NULL,
  obat_id        INT NOT NULL,
  jumlah         INT NOT NULL,
  aturan_pakai   VARCHAR(100) NOT NULL,
  status         VARCHAR(15) NOT NULL DEFAULT 'diresepkan',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rekam_medis_id) REFERENCES rekam_medis(id),
  FOREIGN KEY (obat_id) REFERENCES obat(id)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  rekam_medis_id INT NOT NULL UNIQUE,
  tanggal        DATE NOT NULL,
  total          INT NOT NULL DEFAULT 0,
  status         VARCHAR(15) NOT NULL DEFAULT 'belum_lunas',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rekam_medis_id) REFERENCES rekam_medis(id)
) ENGINE=InnoDB;

-- ===== Seed data =====

INSERT INTO pasien (nama, jenis_kelamin, tanggal_lahir, alamat, telepon) VALUES
('Budi Santoso',  'L', '1990-05-14', 'Jl. Merdeka No. 12, Bandung',      '081234567001'),
('Siti Aminah',   'P', '1985-11-02', 'Jl. Cihampelas No. 45, Bandung',   '081234567002'),
('Andi Wijaya',   'L', '2001-03-27', 'Jl. Sudirman No. 8, Cimahi',       '081234567003'),
('Dewi Lestari',  'P', '1997-08-19', 'Jl. Dago Asri No. 3, Bandung',     '081234567004');

INSERT INTO dokter (nama, spesialis, telepon) VALUES
('dr. Rina Kartika, Sp.A',      'Anak',           '081298765001'),
('dr. Bambang Sutrisno, Sp.PD', 'Penyakit Dalam', '081298765002'),
('dr. Maya Puspita',            'Umum',           '081298765003');

-- Akun per role. Akun dokter tertaut ke dokter #1 (dr. Rina Kartika).
-- admin@rs.test/admin123, dokter@rs.test/dokter123,
-- apoteker@rs.test/apoteker123, kasir@rs.test/kasir123
INSERT INTO users (name, email, password, role, dokter_id) VALUES
('Administrator RS',       'admin@rs.test',    '$2y$12$3gTspkVXcBC.3CYVeJslY.PEkZiMiEOmb18NrxM7/k/hEGwMgisp.', 'admin',    NULL),
('dr. Rina Kartika, Sp.A', 'dokter@rs.test',   '$2y$12$Q3xDCbeyKyKXLA1GdRsBXOmG.i8fE5M10A82ML.iC3w1BhcSEg8fy', 'dokter',   1),
('Apoteker RS',            'apoteker@rs.test', '$2y$12$N7uzIECVvzgBYtIkZIPoN.F8RBLS0/xUeeD8ngUznu2YlMVV5QEeC', 'apoteker', NULL),
('Kasir RS',               'kasir@rs.test',    '$2y$12$yQ3oeRyH1ZQhg3av5oK02ehz.bPa.36KrgcremKzycfx82ZgCZeFm', 'kasir',    NULL);

INSERT INTO obat (nama_obat, harga, stok, satuan) VALUES
('Paracetamol 500 mg', 2000,  100, 'tablet'),
('Amoxicillin 500 mg', 3000,  80,  'kapsul'),
('OBH Combi Sirup',    15000, 25,  'botol'),
('Vitamin C 250 mg',   1500,  200, 'tablet'),
('Antasida Doen',      4000,  8,   'strip'),
('Betadine 30 ml',     12000, 5,   'botol');

-- Rekam medis contoh
INSERT INTO rekam_medis (pasien_id, dokter_id, tanggal, keluhan, diagnosa, tindakan, biaya_periksa) VALUES
(1, 2, '2026-07-20', 'Demam tinggi 3 hari, batuk berdahak.',
 'ISPA (Infeksi Saluran Pernapasan Akut)',
 'Pemeriksaan fisik, pemberian resep obat, anjuran istirahat.', 50000),
(2, 1, '2026-07-25', 'Anak batuk pilek disertai demam ringan.',
 'Common cold',
 'Pemeriksaan fisik, pemberian sirup obat batuk.', 75000);

-- Resep contoh berstatus 'diserahkan': obatnya sudah diserahkan apoteker,
-- dan stok obat di atas adalah stok SETELAH resep ini dikeluarkan.
INSERT INTO resep (rekam_medis_id, obat_id, jumlah, aturan_pakai, status) VALUES
(1, 1, 10, '3x1 sesudah makan',              'diserahkan'),
(1, 2, 12, '3x1, harus dihabiskan',          'diserahkan'),
(2, 3, 1,  '3x1 sendok takar sesudah makan', 'diserahkan');

-- Pembayaran: total = biaya_periksa + SUM(jumlah * harga obat)
-- RM 1: 50000 + 10*2000 + 12*3000 = 106000 (lunas)
-- RM 2: 75000 + 1*15000           = 90000  (belum lunas)
INSERT INTO pembayaran (rekam_medis_id, tanggal, total, status) VALUES
(1, '2026-07-20', 106000, 'lunas'),
(2, '2026-07-25', 90000,  'belum_lunas');
