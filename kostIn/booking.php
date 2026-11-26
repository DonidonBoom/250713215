<?php
require 'koneksi.php';
login_wajib();                       // wajib login dulu

$id = (int)ambil_get('id');
$k  = q('SELECT * FROM kost WHERE id = ?', array($id))->fetch();
if (!$k) { header('Location: cari.php'); exit; }

$tersedia = $k['kamar_tersedia'] > 0;
$error    = '';

// Nilai awal form (nama & telepon diambil dari akun yang login)
$nama    = $_SESSION['user']['nama'];
$telepon = $_SESSION['user']['telepon'];
$tgl     = date('d/m/Y', strtotime('+7 days'));
$durasi  = 6;

// Form dikirim -> validasi, lalu simpan ke MySQL
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $tersedia) {
    $nama    = isset($_POST['nama'])    ? trim($_POST['nama'])    : '';
    $telepon = isset($_POST['telepon']) ? trim($_POST['telepon']) : '';
    $tgl     = isset($_POST['tgl'])     ? trim($_POST['tgl'])     : '';
    $durasi  = isset($_POST['durasi'])  ? (int)$_POST['durasi']   : 0;

    $tanggal = DateTime::createFromFormat('!d/m/Y', $tgl);

    if ($nama == '' || $telepon == '') {
        $error = 'Nama dan nomor telepon wajib diisi.';
    } elseif (!$tanggal || $tanggal->format('d/m/Y') != $tgl) {
        $error = 'Tanggal check-in harus berformat dd/mm/yyyy, contoh 23/11/2026.';
    } elseif ($tanggal < new DateTime('today')) {
        $error = 'Tanggal check-in tidak boleh sebelum hari ini.';
    } elseif (!in_array($durasi, array(1, 3, 6, 12))) {
        $error = 'Durasi sewa tidak valid.';
    } else {
        // Total dihitung ulang di server (bukan dari browser)
        $total = $k['harga'] * $durasi + BIAYA_LAYANAN;

        // Transaksi: kurangi kamar + simpan booking harus berhasil bersamaan
        $db->beginTransaction();
        $kurangi = q('UPDATE kost SET kamar_tersedia = kamar_tersedia - 1 WHERE id = ? AND kamar_tersedia > 0', array($id));
        if ($kurangi->rowCount() == 0) {
            $db->rollBack();
            $error = 'Maaf, kamar baru saja penuh.';
        } else {
            q('INSERT INTO booking (user_id, kost_id, nama, telepon, tgl_checkin, durasi, total) VALUES (?, ?, ?, ?, ?, ?, ?)',
              array($_SESSION['user']['id'], $id, $nama, $telepon, $tanggal->format('Y-m-d'), $durasi, $total));
            $booking_id = $db->lastInsertId();
            $db->commit();
            header('Location: sukses.php?id=' . $booking_id);
            exit;
        }
    }
}
if (!in_array($durasi, array(1, 3, 6, 12))) { $durasi = 6; }

$judul    = 'Booking ' . $k['nama'];
$aktif    = 'cari';
$tanpa_bn = true;
include 'header.php';
?>
<div class="in dg bk">
  <div class="box">
    <h2>Data Booking</h2>
<?php if ($error) { ?>
    <div class="alert"><?= e($error) ?></div>
<?php } ?>
<?php if (!$tersedia) { ?>
    <p class="mut">Maaf, kamar di kost ini sedang penuh.</p>
    <a class="btn g w" href="cari.php">Cari kost lain</a>
<?php } else { ?>
    <form action="booking.php?id=<?= $id ?>" method="post">
      <div class="fm">
        <div><label for="nm">Nama pengguna</label><input type="text" id="nm" name="nama" value="<?= e($nama) ?>" /></div>
        <div><label for="tl">Nomor telepon</label><input type="text" id="tl" name="telepon" value="<?= e($telepon) ?>" /></div>
        <div><label for="tgl">Tanggal check-in (dd/mm/yyyy)</label><input type="text" id="tgl" name="tgl" value="<?= e($tgl) ?>" /></div>
        <div>
          <label for="dur">Durasi sewa</label>
          <select id="dur" name="durasi" onchange="hitung()">
<?php foreach (array(1, 3, 6, 12) as $d) { ?>
            <option value="<?= $d ?>"<?= $durasi == $d ? ' selected="selected"' : '' ?>><?= $d ?> bulan</option>
<?php } ?>
          </select>
        </div>
      </div>
      <button type="submit" class="btn ac w">Konfirmasi Booking</button>
    </form>
<?php } ?>
  </div>

  <div class="box">
    <div class="rm2"><div class="room <?= warna($id) ?>"></div></div>
    <h3><?= e($k['nama']) ?></h3>
    <p class="mut"><?= e($k['alamat']) ?>, <?= e($k['kota']) ?></p>
    <div class="row"><span id="lbl">Sewa <?= $durasi ?> bulan</span><span id="sw" title="<?= (int)$k['harga'] ?>"><?= rp($k['harga'] * $durasi) ?></span></div>
    <div class="row"><span>Biaya layanan</span><span id="biaya" title="<?= BIAYA_LAYANAN ?>"><?= rp(BIAYA_LAYANAN) ?></span></div>
    <div class="row tot"><span>Total pembayaran</span><span id="tot"><?= rp($k['harga'] * $durasi + BIAYA_LAYANAN) ?></span></div>
  </div>
</div>
<?php include 'footer.php'; ?>
