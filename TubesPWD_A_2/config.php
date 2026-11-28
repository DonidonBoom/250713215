<?php
/**
 * Konfigurasi Aplikasi Kost.In
 * ------------------------------------------------------------
 * Sesuaikan dengan server MySQL / XAMPP Anda.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'kostin');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'Kost.In');
define('APP_DEBUG', false);                 // true = tampilkan detail error database
define('BIAYA_LAYANAN', 50000);             // biaya layanan default per booking (Rp)

define('UPLOAD_DIR', __DIR__ . '/uploads'); // folder penyimpanan foto
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // maksimal 2 MB per foto

// Biasanya tidak perlu diisi. Isi manual jika aplikasi berada di subfolder
// dan deteksi otomatis BASE_URL tidak sesuai, contoh: '/final'
// define('BASE_URL', '/final');
