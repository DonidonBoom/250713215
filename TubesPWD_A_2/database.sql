-- ============================================================
-- Kost.In - Database MySQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS kostin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kostin;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activities, reviews, bookings, favorites, kost_photos, kost, settings, notifications, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Pengguna
-- ------------------------------------------------------------
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(40) NOT NULL,
  email VARCHAR(150) NOT NULL,
  telepon VARCHAR(25) NOT NULL DEFAULT '',
  password VARCHAR(255) NOT NULL,
  role ENUM('pencari','pemilik','admin') NOT NULL DEFAULT 'pencari',
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  foto VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_username (username),
  UNIQUE KEY uq_email (email),
  KEY idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Pengaturan aplikasi
-- ------------------------------------------------------------
CREATE TABLE settings (
  kunci VARCHAR(60) NOT NULL PRIMARY KEY,
  nilai TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Kost
-- ------------------------------------------------------------
CREATE TABLE kost (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id INT UNSIGNED NOT NULL,
  nama VARCHAR(120) NOT NULL,
  tipe ENUM('putra','putri','campur','eksklusif') NOT NULL,
  area VARCHAR(80) NOT NULL,
  kota VARCHAR(60) NOT NULL,
  alamat VARCHAR(255) NOT NULL DEFAULT '',
  harga INT UNSIGNED NOT NULL,
  rating DECIMAL(3,2) NOT NULL DEFAULT 0,
  jumlah_ulasan INT UNSIGNED NOT NULL DEFAULT 0,
  fasilitas VARCHAR(255) NOT NULL DEFAULT '',
  deskripsi TEXT NOT NULL,
  ukuran_kamar VARCHAR(120) NOT NULL DEFAULT '3 x 4 m, kasur dan lemari',
  kamar_total INT UNSIGNED NOT NULL DEFAULT 1,
  kamar_tersedia INT UNSIGNED NOT NULL DEFAULT 1,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  warna TINYINT UNSIGNED NOT NULL DEFAULT 0,
  foto VARCHAR(255) NOT NULL DEFAULT '',
  status ENUM('menunggu','aktif','ditolak','nonaktif') NOT NULL DEFAULT 'menunggu',
  catatan_admin VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_owner (owner_id),
  KEY idx_kota (kota),
  KEY idx_tipe (tipe),
  KEY idx_harga (harga),
  KEY idx_status (status),
  CONSTRAINT fk_kost_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Foto kost (galeri)
-- ------------------------------------------------------------
CREATE TABLE kost_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kost_id INT UNSIGNED NOT NULL,
  file VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_kost (kost_id),
  CONSTRAINT fk_photo_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Favorit
-- ------------------------------------------------------------
CREATE TABLE favorites (
  user_id INT UNSIGNED NOT NULL,
  kost_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, kost_id),
  CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Booking
-- ------------------------------------------------------------
CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  kost_id INT UNSIGNED NOT NULL,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(25) NOT NULL,
  tgl_checkin DATE NOT NULL,
  durasi TINYINT UNSIGNED NOT NULL,
  harga_sewa INT UNSIGNED NOT NULL,
  biaya_layanan INT UNSIGNED NOT NULL,
  total INT UNSIGNED NOT NULL,
  metode ENUM('bank','ewallet','cod') NOT NULL DEFAULT 'bank',
  catatan VARCHAR(500) NOT NULL DEFAULT '',
  bukti VARCHAR(255) NOT NULL DEFAULT '',
  status ENUM('pending','menunggu_pembayaran','menunggu_verifikasi','lunas','dibatalkan','selesai') NOT NULL DEFAULT 'pending',
  confirmed_at DATETIME NULL DEFAULT NULL,
  payment_due DATETIME NULL DEFAULT NULL,
  paid_at DATETIME NULL DEFAULT NULL,
  verified_at DATETIME NULL DEFAULT NULL,
  checkout_at DATETIME NULL DEFAULT NULL,
  cancel_reason VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_kode (kode),
  KEY idx_user (user_id),
  KEY idx_kost (kost_id),
  KEY idx_status (status),
  CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Ulasan
-- ------------------------------------------------------------
CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kost_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  nama VARCHAR(100) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  komentar VARCHAR(500) NOT NULL,
  balasan VARCHAR(500) NOT NULL DEFAULT '',
  reported TINYINT UNSIGNED NOT NULL DEFAULT 0,
  alasan_laporan VARCHAR(120) NOT NULL DEFAULT '',
  status ENUM('tampil','disembunyikan') NOT NULL DEFAULT 'tampil',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_kost (user_id, kost_id),
  KEY idx_kost (kost_id),
  KEY idx_reported (reported),
  CONSTRAINT fk_review_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Log aktivitas untuk dashboard admin
-- ------------------------------------------------------------
CREATE TABLE activities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  aksi VARCHAR(180) NOT NULL,
  entitas VARCHAR(40) NOT NULL DEFAULT '',
  entitas_id INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Notifikasi lonceng pengguna
-- ------------------------------------------------------------
CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  pesan VARCHAR(255) NOT NULL,
  link VARCHAR(255) NOT NULL DEFAULT '',
  dibaca TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DATA AWAL
-- Password:
--   admin@kostin.id        -> password
--   akun demo lainnya      -> password
-- ============================================================
INSERT INTO users (id, nama, username, email, telepon, password, role, status, created_at) VALUES
(1,'Administrator','admin','admin@kostin.id','0812 3456 7890','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','aktif','2026-01-01 09:00:00'),
(2,'Pak Satria','satsari','sari@email.com','0812 9876 5432','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemilik','aktif','2026-01-05 10:00:00'),
(3,'Diptuy','diptuy','diptuy@email.com','0812 1111 2222','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pencari','aktif','2026-10-12 14:20:00'),
(4,'Rizky Pratama','risky','risky@email.com','0812 3333 4444','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pencari','aktif','2026-11-18 11:00:00'),
(5,'Pak Hendra','hendra','hendra@email.com','0812 5555 6666','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemilik','aktif','2026-10-21 08:30:00'),
(6,'Salsa Putri','salsa','salsa@email.com','0812 7777 8888','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pencari','aktif','2026-09-09 13:00:00'),
(7,'Bagas Nugraha','bagas','bagas@email.com','0812 9999 0000','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pencari','aktif','2026-08-14 09:40:00'),
(8,'Nadia Rahma','nadia','nadia@email.com','0813 1212 3434','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pencari','aktif','2026-07-22 16:10:00'),
(9,'Bu Wulan','wulan','wulan@email.com','0813 5656 7878','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pemilik','aktif','2026-09-02 10:15:00'),
(10,'Admin Kostly','kostly','admin2@kostin.id','0813 9090 1010','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','aktif','2026-01-02 09:00:00');

INSERT INTO settings (kunci, nilai) VALUES
('site_name','Kost.In'),
('service_fee','50000'),
('contact_email','psdonix4@gmail.com'),
('contact_phone','+62 812 3456 7890'),
('address','Yogyakarta, Indonesia'),
('about','Kost.In membantu mahasiswa dan pekerja menemukan kost yang nyaman, transparan, dan terverifikasi.'),
('bank_name','BCA'),
('bank_account','1234567890'),
('bank_owner','PT Kost.In Indonesia'),
('ewallet_name','GoPay'),
('ewallet_account','0812 3456 7890'),
('ewallet_owner','Kost.In'),
('payment_hours','24'),
('schema_version','2');

INSERT INTO kost (id, owner_id, nama, tipe, area, kota, alamat, harga, rating, jumlah_ulasan, fasilitas, deskripsi, ukuran_kamar, kamar_total, kamar_tersedia, lat, lng, warna, status, created_at) VALUES
(1,2,'Kost Melati Residence','putri','Babarsari','Yogyakarta','Jl. Babarsari No. 12, Caturtunggal, Sleman',1200000,4.90,128,'wifi,ac,kmd,parkir,laundry','Kost nyaman dan bersih, dekat kampus dan pusat kuliner. Lingkungan aman, akses 24 jam, dan pengelola responsif.','3 x 4 m, kasur dan lemari',10,3,-7.7579000,110.4096000,0,'aktif','2026-02-10 09:00:00'),
(2,2,'Aditya Prime','putri','Affandi','Yogyakarta','Jl. Affandi No. 8, Sleman',950000,4.70,96,'wifi,parkir,dapur,ac,laundry','Kost strategis dengan akses mudah ke kampus dan pusat perbelanjaan. Kamar terang, bersih, dan nyaman.','3 x 4 m, kasur, lemari, meja',8,5,-7.7480000,110.3890000,1,'aktif','2026-02-18 09:00:00'),
(3,2,'Mawar Eksklusif','eksklusif','Kaliurang Km 5','Yogyakarta','Jl. Kaliurang Km 5, Sleman',1800000,4.80,74,'wifi,ac,kmd,parkir,laundry','Kost eksklusif dengan kamar mandi dalam, lingkungan tenang, dan fasilitas lengkap untuk tinggal jangka panjang.','4 x 4 m, kasur queen, AC, kamar mandi dalam',4,2,-7.7202000,110.3901000,2,'menunggu','2026-11-10 08:30:00'),
(4,2,'Anggrek Putri','putri','Seturan','Yogyakarta','Jl. Seturan Raya No. 5, Sleman',1350000,4.80,151,'wifi,ac,kmd,cctv,laundry','Kost putri dengan keamanan 24 jam, dekat kampus dan tempat makan. Cocok untuk mahasiswa.','3 x 4 m, kasur dan lemari',6,4,-7.7695000,110.4103000,3,'menunggu','2026-11-12 10:00:00'),
(5,5,'Harmoni','campur','Dago','Bandung','Jl. Dago Asri No. 3, Bandung',1500000,4.60,58,'wifi,ac,dapur,cctv,laundry','Kost campur yang nyaman dengan area bersama luas, dapur, dan parkir motor.','3 x 4 m, kasur dan lemari',12,8,-6.8850000,107.6130000,3,'aktif','2026-03-02 09:00:00'),
(6,5,'Nusantara','putra','Cihampelas','Bandung','Jl. Cihampelas No. 88, Bandung',850000,4.50,83,'wifi,parkir,cctv,laundry','Kost putra hemat dengan lokasi dekat kampus dan akses transportasi umum.','3 x 3 m, kasur dan lemari',10,6,-6.8950000,107.6030000,5,'aktif','2026-03-15 09:00:00'),
(7,5,'Garuda Prime','putra','Affandi','Yogyakarta','Jl. Garuda No. 21, Sleman',950000,4.70,96,'wifi,parkir,dapur,cctv','Kost putra dengan parkir luas, dapur bersama, dan lingkungan aman.','3 x 4 m, kasur dan lemari',8,5,-7.7460000,110.3870000,1,'aktif','2026-04-04 09:00:00'),
(8,2,'Bos Dono','putri','Kaliurang','Yogyakarta','Jl. Kaliurang Km 7, Sleman',2100000,4.80,51,'wifi,ac,kmd,parkir,dapur,laundry','Kost premium dengan kamar luas, desain modern, dan fasilitas lengkap.','4 x 5 m, kasur, AC, kamar mandi dalam',6,4,-7.7180000,110.3920000,4,'aktif','2026-04-20 09:00:00'),
(9,5,'Tuplik','campur','Dago','Bandung','Jl. Tuplik No. 9, Bandung',1500000,4.60,58,'wifi,ac,dapur,parkir','Kost campur dengan suasana asri dan area parkir yang luas.','3 x 4 m, kasur dan lemari',8,5,-6.8870000,107.6170000,3,'aktif','2026-05-11 09:00:00'),
(10,9,'Cempaka Indah','putri','Seturan','Yogyakarta','Jl. Cempaka No. 17, Sleman',1100000,4.40,32,'wifi,ac,kmd,parkir','Kost putri dengan kamar mandi dalam dan lingkungan yang tenang.','3 x 4 m, kasur dan lemari',8,3,-7.7710000,110.4080000,5,'menunggu','2026-11-20 09:00:00'),
(11,9,'Griya Asri','campur','Sagan','Yogyakarta','Jl. Sagan No. 4, Yogyakarta',1250000,4.30,28,'wifi,parkir,dapur,laundry','Kost campur dekat pusat kota dengan akses mudah ke berbagai fasilitas.','3 x 4 m, kasur dan lemari',6,2,-7.7800000,110.3800000,0,'menunggu','2026-11-22 09:00:00');

INSERT INTO favorites (user_id, kost_id) VALUES (3,1),(3,3),(3,8),(4,2);

INSERT INTO bookings (kode, user_id, kost_id, nama, telepon, tgl_checkin, durasi, harga_sewa, biaya_layanan, total, metode, catatan, status, created_at) VALUES
('KST-482901',3,1,'Diptuy','0812 1111 2222','2026-06-05',3,3600000,50000,3650000,'bank','','lunas','2026-06-01 09:00:00'),
('KST-482902',4,2,'Rizky Pratama','0812 3333 4444','2026-06-10',1,950000,50000,1000000,'ewallet','','lunas','2026-06-03 10:00:00'),
('KST-482903',6,5,'Salsa Putri','0812 7777 8888','2026-07-08',6,9000000,50000,9050000,'bank','','lunas','2026-07-01 08:30:00'),
('KST-482904',7,6,'Bagas Nugraha','0812 9999 0000','2026-07-20',3,2550000,50000,2600000,'cod','','lunas','2026-07-10 13:00:00'),
('KST-482905',8,8,'Nadia Rahma','0813 1212 3434','2026-08-15',6,12600000,50000,12650000,'bank','','lunas','2026-08-01 09:10:00'),
('KST-482906',3,2,'Diptuy','0812 1111 2222','2026-08-20',1,950000,50000,1000000,'ewallet','','lunas','2026-08-05 11:00:00'),
('KST-482907',4,7,'Rizky Pratama','0812 3333 4444','2026-09-12',3,2850000,50000,2900000,'bank','','lunas','2026-09-01 09:00:00'),
('KST-482908',6,1,'Salsa Putri','0812 7777 8888','2026-09-25',6,7200000,50000,7250000,'bank','','lunas','2026-09-10 10:00:00'),
('KST-482909',7,5,'Bagas Nugraha','0812 9999 0000','2026-10-05',3,4500000,50000,4550000,'ewallet','','lunas','2026-10-01 09:30:00'),
('KST-482910',8,9,'Nadia Rahma','0813 1212 3434','2026-10-18',6,9000000,50000,9050000,'bank','','lunas','2026-10-05 14:00:00'),
('KST-482911',3,8,'Diptuy','0812 1111 2222','2026-11-02',12,25200000,50000,25250000,'bank','','lunas','2026-11-01 09:00:00'),
('KST-482912',4,1,'Rizky Pratama','0812 3333 4444','2026-11-08',3,3600000,50000,3650000,'ewallet','','lunas','2026-11-03 10:00:00'),
('KST-482913',6,2,'Salsa Putri','0812 7777 8888','2026-11-14',1,950000,50000,1000000,'bank','','lunas','2026-11-05 11:00:00'),
('KST-482914',7,5,'Bagas Nugraha','0812 9999 0000','2026-11-16',6,9000000,50000,9050000,'cod','','lunas','2026-11-07 12:00:00'),
('KST-482915',3,1,'Diptuy','0812 1111 2222','2026-11-23',6,7200000,50000,7250000,'bank','Mohon kamar lantai bawah bila tersedia.','pending','2026-11-23 08:45:00'),
('KST-482916',4,2,'Rizky Pratama','0812 3333 4444','2026-12-01',1,950000,50000,1000000,'ewallet','','lunas','2026-11-20 09:20:00'),
('KST-482917',6,1,'Salsa Putri','0812 7777 8888','2026-12-05',3,3600000,50000,3650000,'cod','','pending','2026-11-18 15:00:00'),
('KST-482918',7,3,'Bagas Nugraha','0812 9999 0000','2026-12-10',6,10800000,50000,10850000,'bank','','dibatalkan','2026-11-15 10:00:00'),
('KST-482919',8,4,'Nadia Rahma','0813 1212 3434','2026-12-15',1,1350000,50000,1400000,'bank','','lunas','2026-11-12 09:00:00');

-- Contoh booking pada tahap menunggu pembayaran & menunggu verifikasi
INSERT INTO bookings (kode, user_id, kost_id, nama, telepon, tgl_checkin, durasi, harga_sewa, biaya_layanan, total, metode, catatan, status, created_at) VALUES
('KST-482920',4,2,'Rizky Pratama','0812 3333 4444','2026-12-18',3,2850000,50000,2900000,'bank','Mohon info nomor rekening.','menunggu_pembayaran',DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('KST-482921',6,1,'Salsa Putri','0812 7777 8888','2026-12-20',6,7200000,50000,7250000,'bank','','menunggu_verifikasi',DATE_SUB(NOW(), INTERVAL 5 HOUR)),
('KST-482922',8,3,'Nadia Rahma','0813 1212 3434','2026-12-22',1,1800000,50000,1850000,'cod','Bayar tunai saat check-in.','menunggu_pembayaran',DATE_SUB(NOW(), INTERVAL 1 HOUR));

UPDATE bookings SET confirmed_at = DATE_SUB(NOW(), INTERVAL 2 HOUR), payment_due = DATE_ADD(NOW(), INTERVAL 22 HOUR) WHERE kode IN ('KST-482920','KST-482922');
UPDATE bookings SET confirmed_at = DATE_SUB(NOW(), INTERVAL 5 HOUR), payment_due = DATE_ADD(NOW(), INTERVAL 19 HOUR), bukti = 'bukti/demo-transfer.png' WHERE kode = 'KST-482921';
UPDATE bookings SET confirmed_at = created_at, paid_at = created_at, verified_at = created_at WHERE status = 'lunas';
UPDATE bookings SET cancel_reason = 'Kamar tidak tersedia pada tanggal yang dipilih.' WHERE status = 'dibatalkan';

INSERT INTO notifications (user_id, pesan, link, dibaca, created_at) VALUES
(3,'Booking KST-482915 masih menunggu konfirmasi pemilik.','pesanan.php',0,DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(6,'Pembayaran booking KST-482921 sedang diverifikasi pemilik.','pesanan.php',0,DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(4,'Booking KST-482920 disetujui. Selesaikan pembayaran dalam 24 jam.','pesanan.php',0,DATE_SUB(NOW(), INTERVAL 2 HOUR));

INSERT INTO reviews (kost_id, user_id, nama, rating, komentar, balasan, reported, alasan_laporan, status, created_at) VALUES
(1,NULL,'Rina',5,'Bersih, aman, dan dekat kampus.','',0,'','tampil','2026-06-20 10:00:00'),
(1,NULL,'Budi',4,'Harga sebanding dengan fasilitas.','',0,'','tampil','2026-07-02 11:00:00'),
(2,NULL,'Rina',5,'Bersih, aman, dan dekat kampus.','',0,'','tampil','2026-07-18 10:00:00'),
(2,NULL,'Budi',4,'Harga sebanding dengan fasilitas.','',0,'','tampil','2026-08-03 11:00:00'),
(3,NULL,'Rina',5,'Bersih, aman, dan dekat kampus.','',0,'','tampil','2026-08-21 10:00:00'),
(3,NULL,'Budi',4,'Harga sebanding dengan fasilitas.','',0,'','tampil','2026-09-04 11:00:00'),
(4,NULL,'Rina',5,'Bersih, aman, dan dekat kampus.','',0,'','tampil','2026-09-18 10:00:00'),
(4,NULL,'Budi',4,'Harga sebanding dengan fasilitas.','',0,'','tampil','2026-10-02 11:00:00'),
(5,NULL,'Rina',5,'Bersih, aman, dan dekat kampus.','',0,'','tampil','2026-10-16 10:00:00'),
(5,NULL,'Budi',4,'Harga sebanding dengan fasilitas.','',0,'','tampil','2026-10-30 11:00:00'),
(6,NULL,'Rina',5,'Bersih, aman, dan dekat kampus.','',0,'','tampil','2026-11-06 10:00:00'),
(6,NULL,'Budi',4,'Harga sebanding dengan fasilitas.','',0,'','tampil','2026-11-08 11:00:00'),
(1,3,'Diptuy',1,'Kost jelek, pemilik penipu!!!','Mohon maaf atas ketidaknyamanannya, kami akan segera menindaklanjuti.',1,'Kata kasar','tampil','2026-11-20 13:00:00'),
(7,4,'Rizky Pratama',2,'Pelayanan buruk sekali, jangan ke sini.','',1,'Spam','tampil','2026-11-19 09:00:00'),
(3,NULL,'Anonim',5,'Bersih dan aman, recommended.','',0,'','tampil','2026-11-21 10:00:00'),
(8,NULL,'Sari',4,'Kamar luas dan fasilitas lengkap.','',0,'','tampil','2026-11-22 10:00:00'),
(9,NULL,'Anonim',3,'Lokasi strategis, tetapi parkir agak sempit.','',0,'','disembunyikan','2026-11-17 10:00:00');

INSERT INTO activities (user_id, aksi, entitas, entitas_id, created_at) VALUES
(2,'Pak Satria mengajukan Kost Anggrek Putri','kost',4,DATE_SUB(NOW(), INTERVAL 10 MINUTE)),
(3,'Diptuy membuat booking di Melati Residence','booking',15,DATE_SUB(NOW(), INTERVAL 32 MINUTE)),
(1,'Admin menyetujui Kost Mawar Eksklusif','kost',3,DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(8,'Pengguna baru mendaftar: Nadia Rahma','user',8,DATE_SUB(NOW(), INTERVAL 2 HOUR));
