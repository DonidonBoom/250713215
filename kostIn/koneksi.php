<?php
// ============================================================
// koneksi.php  -> dipanggil di SEMUA halaman: require 'koneksi.php';
// Isi: setting database, session login, dan fungsi bantu.
// ============================================================

// --- 1. Pengaturan database (sesuaikan dengan MySQL kamu) ---
$DB_HOST = 'localhost';
$DB_NAMA = 'kostly';
$DB_USER = 'root';
$DB_PASS = '';            // XAMPP / Laragon: biasanya kosong

date_default_timezone_set('Asia/Jakarta');
session_start();                  // dipakai untuk menyimpan status login
define('BIAYA_LAYANAN', 50000);   // biaya layanan per booking

// --- 2. Koneksi ke MySQL memakai PDO ---
try {
    $db = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAMA;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Koneksi database gagal. Periksa pengaturan di koneksi.php dan pastikan database sudah di-import.');
}

// --- 3. Fungsi bantu ---

// Menjalankan query yang aman dari SQL Injection (prepared statement)
// Contoh: q('SELECT * FROM kost WHERE id = ?', [3])->fetch();
function q($sql, $param = []) {
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($param);
    return $stmt;
}

// Menampilkan teks dengan aman di HTML (mencegah XSS)
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// 1200000 -> "Rp 1.200.000"
function rp($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Warna ilustrasi kamar (c0 - c5) berdasarkan id kost
function warna($id) {
    return 'c' . (($id - 1) % 6);
}

// Kode booking dibuat dari id: 1 -> KST-100001
function kode_booking($id) {
    return 'KST-' . (100000 + $id);
}

// Ambil nilai GET berupa teks biasa (kosong jika tidak ada)
function ambil_get($nama) {
    return (isset($_GET[$nama]) && is_string($_GET[$nama])) ? trim($_GET[$nama]) : '';
}

// Halaman yang wajib login. Jika belum login -> ke login.php
function login_wajib() {
    if (!isset($_SESSION['user'])) {
        $tujuan = basename($_SERVER['SCRIPT_NAME']);
        if (!empty($_SERVER['QUERY_STRING'])) {
            $tujuan .= '?' . $_SERVER['QUERY_STRING'];
        }
        header('Location: login.php?next=' . urlencode($tujuan));
        exit;
    }
}

// Daftar id kost favorit milik pengguna yang sedang login
function daftar_favorit() {
    if (!isset($_SESSION['user'])) {
        return [];
    }
    $baris = q('SELECT kost_id FROM favorit WHERE user_id = ?', [$_SESSION['user']['id']])->fetchAll();
    return array_column($baris, 'kost_id');
}

// Menampilkan 1 kartu kost (dipakai di Home, Cari, dan Favorit)
function kartu($k, $favs) {
    $fas = array_slice(array_map('trim', explode(',', $k['fasilitas'])), 0, 3);
    $on  = in_array($k['id'], $favs) ? ' on' : '';
    ?>
<div class="card">
  <div class="ph">
    <div class="room <?= warna($k['id']) ?>"></div>
    <span class="tag"><?= e(ucfirst($k['tipe'])) ?></span>
    <form method="post" action="favorit_toggle.php">
      <input type="hidden" name="id" value="<?= (int)$k['id'] ?>" />
      <button type="submit" class="hb<?= $on ?>" title="Favorit">&#9829;</button>
    </form>
  </div>
  <div class="cb">
    <h3><?= e($k['nama']) ?></h3>
    <div class="mut"><?= e($k['alamat']) ?>, <?= e($k['kota']) ?><?php if ($k['kamar_tersedia'] < 1) { ?> - <b class="no">Penuh</b><?php } ?></div>
    <div class="rt">&#9733; <?= number_format($k['rating'], 1, ',', '.') ?> <span class="mut">(<?= (int)$k['jumlah_ulasan'] ?> ulasan)</span></div>
    <div class="fc"><?php foreach ($fas as $f) { ?><span><?= e($f) ?></span><?php } ?></div>
    <div class="cf"><div class="pr"><?= rp($k['harga']) ?><small> /bln</small></div><a class="btn sm" href="detail.php?id=<?= (int)$k['id'] ?>">Lihat Detail</a></div>
  </div>
</div>
<?php
}
