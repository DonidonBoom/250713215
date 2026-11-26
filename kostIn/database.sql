-- ============================================================
-- database.sql  -  Database Kostly
-- Cara pakai: buka phpMyAdmin > tab "Import" > pilih file ini > Go
-- (import SATU KALI saja, supaya data contoh tidak dobel)
-- ============================================================

CREATE DATABASE IF NOT EXISTS kostly CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kostly;

-- 1. Pengguna (diisi otomatis lewat halaman Daftar)
CREATE TABLE IF NOT EXISTS users (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  nama     VARCHAR(100) NOT NULL,
  email    VARCHAR(100) NOT NULL UNIQUE,
  telepon  VARCHAR(20)  NOT NULL,
  password VARCHAR(255) NOT NULL,
  dibuat   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Data kost (INI yang kamu input lewat MySQL / phpMyAdmin)
CREATE TABLE IF NOT EXISTS kost (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  nama            VARCHAR(100) NOT NULL,
  tipe            ENUM('putra','putri','campur','eksklusif') NOT NULL,
  alamat          VARCHAR(100) NOT NULL,            -- daerah, contoh: Babarsari
  kota            VARCHAR(50)  NOT NULL,            -- contoh: Yogyakarta
  harga           INT NOT NULL,                     -- rupiah per bulan
  rating          DECIMAL(2,1) NOT NULL DEFAULT 0,  -- contoh: 4.8
  jumlah_ulasan   INT NOT NULL DEFAULT 0,
  fasilitas       VARCHAR(255) NOT NULL,            -- pisahkan koma TANPA spasi: WiFi,AC,Parkir
  deskripsi       TEXT,
  ukuran_kamar    VARCHAR(100) NOT NULL DEFAULT '3 x 4 m, kasur dan lemari',
  kamar_tersedia  INT NOT NULL DEFAULT 1,           -- 0 = penuh
  pemilik         VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 3. Ulasan penghuni
CREATE TABLE IF NOT EXISTS ulasan (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  kost_id  INT NOT NULL,
  nama     VARCHAR(100) NOT NULL,
  bintang  TINYINT NOT NULL,
  isi      VARCHAR(255) NOT NULL,
  FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Favorit (1 pengguna boleh menyukai banyak kost)
CREATE TABLE IF NOT EXISTS favorit (
  user_id  INT NOT NULL,
  kost_id  INT NOT NULL,
  PRIMARY KEY (user_id, kost_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (kost_id) REFERENCES kost(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Booking
CREATE TABLE IF NOT EXISTS booking (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  kost_id      INT NOT NULL,
  nama         VARCHAR(100) NOT NULL,
  telepon      VARCHAR(20)  NOT NULL,
  tgl_checkin  DATE NOT NULL,
  durasi       INT NOT NULL,                        -- bulan
  total        INT NOT NULL,                        -- rupiah
  status       ENUM('menunggu','dikonfirmasi','dibatalkan') NOT NULL DEFAULT 'menunggu',
  dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (kost_id) REFERENCES kost(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Data contoh (boleh dihapus / diganti dengan data kamu sendiri)
-- ------------------------------------------------------------
INSERT INTO kost (nama, tipe, alamat, kota, harga, rating, jumlah_ulasan, fasilitas, deskripsi, kamar_tersedia, pemilik) VALUES
('Kost Melati Residence', 'putri',     'Babarsari',  'Yogyakarta', 1200000, 4.9, 128, 'WiFi,AC,Kamar mandi dalam,CCTV,Laundry', 'Kost nyaman dan bersih, dekat kampus dan pusat kuliner. Lingkungan aman, akses 24 jam, pengelola responsif.', 3, 'Bu Sari'),
('Kost Garuda Prime',     'putra',     'Affandi',    'Yogyakarta',  950000, 4.7,  96, 'WiFi,Parkir,Dapur,CCTV,Laundry',     'Kost nyaman dan bersih, dekat kampus dan pusat kuliner. Lingkungan aman, akses 24 jam, pengelola responsif.', 5, 'Pak Budi'),
('Kost Mawar Eksklusif',  'eksklusif', 'Kaliurang',  'Yogyakarta', 1800000, 4.8,  74, 'WiFi,AC,Parkir,CCTV,Laundry',        'Kost nyaman dan bersih, dekat kampus dan pusat kuliner. Lingkungan aman, akses 24 jam, pengelola responsif.', 2, 'Bu Ratna'),
('Kost Harmoni',          'campur',    'Dago',       'Bandung',    1500000, 4.6,  58, 'WiFi,AC,Dapur,CCTV,Laundry',         'Kost nyaman dan bersih, dekat kampus dan pusat kuliner. Lingkungan aman, akses 24 jam, pengelola responsif.', 0, 'Pak Hendra'),
('Kost Anggrek Putri',    'putri',     'Tebet',      'Jakarta',    2100000, 4.8, 151, 'WiFi,AC,Dapur,CCTV,Laundry',         'Kost nyaman dan bersih, dekat kampus dan pusat kuliner. Lingkungan aman, akses 24 jam, pengelola responsif.', 4, 'Bu Dewi'),
('Kost Nusantara',        'putra',     'Cihampelas', 'Bandung',     850000, 4.5,  83, 'WiFi,Parkir,CCTV,Laundry',           'Kost nyaman dan bersih, dekat kampus dan pusat kuliner. Lingkungan aman, akses 24 jam, pengelola responsif.', 6, 'Pak Joko');

INSERT INTO ulasan (kost_id, nama, bintang, isi) SELECT id, 'Rina', 5, 'Bersih, aman, dan dekat kampus.'    FROM kost;
INSERT INTO ulasan (kost_id, nama, bintang, isi) SELECT id, 'Budi', 4, 'Harga sebanding dengan fasilitas.' FROM kost;
