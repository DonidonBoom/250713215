<?php
require 'koneksi.php';
login_wajib();

// Hanya boleh melihat booking milik sendiri (user_id harus cocok)
$b = q('SELECT b.*, k.nama AS nama_kost FROM booking b JOIN kost k ON k.id = b.kost_id WHERE b.id = ? AND b.user_id = ?',
       array((int)ambil_get('id'), $_SESSION['user']['id']))->fetch();
if (!$b) { header('Location: pesanan.php'); exit; }

$judul    = 'Booking Berhasil';
$aktif    = 'pesanan';
$tanpa_bn = true;
include 'header.php';
?>
<div class="in"><div class="box cen ctr">
  <div class="okc">&#10003;</div>
  <h2>Booking Berhasil!</h2>
  <p class="mut">Pemilik akan segera menghubungi Anda.</p>
  <div class="lst">
    <div class="row"><span>Kode booking</span><b><?= kode_booking($b['id']) ?></b></div>
    <div class="row"><span>Nama kost</span><b><?= e($b['nama_kost']) ?></b></div>
    <div class="row"><span>Mulai tinggal</span><b><?= date('d/m/Y', strtotime($b['tgl_checkin'])) ?></b></div>
    <div class="row"><span>Durasi</span><b><?= (int)$b['durasi'] ?> bulan</b></div>
    <div class="row tot"><span>Total pembayaran</span><span><?= rp($b['total']) ?></span></div>
  </div>
  <a class="btn w" href="pesanan.php">Lihat Pesanan</a>
  <a class="btn g w" href="index.php">Kembali ke Beranda</a>
</div></div>
<?php include 'footer.php'; ?>
