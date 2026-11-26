<?php
require 'koneksi.php';
login_wajib();

$daftar = q('SELECT b.*, k.nama AS nama_kost, k.kota FROM booking b JOIN kost k ON k.id = b.kost_id WHERE b.user_id = ? ORDER BY b.id DESC',
            array($_SESSION['user']['id']))->fetchAll();

$judul = 'Pesanan Saya';
$aktif = 'pesanan';
include 'header.php';
?>
<div class="in pad">
  <div class="rh">
    <h2>Pesanan Saya</h2>
    <a class="btn g sm" href="logout.php">Logout</a>
  </div>
<?php if (!$daftar) { ?>
  <p class="mut">Belum ada pesanan. <a href="cari.php"><b>Cari kost sekarang</b></a>.</p>
<?php } ?>
  <div class="grid g2">
<?php foreach ($daftar as $b) { ?>
    <div class="box">
      <h3><?= e($b['nama_kost']) ?></h3>
      <p class="mut"><?= e($b['kota']) ?></p>
      <div class="row"><span>Kode booking</span><b><?= kode_booking($b['id']) ?></b></div>
      <div class="row"><span>Mulai tinggal</span><b><?= date('d/m/Y', strtotime($b['tgl_checkin'])) ?></b></div>
      <div class="row"><span>Durasi</span><b><?= (int)$b['durasi'] ?> bulan</b></div>
      <div class="row"><span>Status</span><b class="<?= $b['status'] == 'dikonfirmasi' ? 'ok' : ($b['status'] == 'dibatalkan' ? 'no' : '') ?>"><?= ucfirst($b['status']) ?></b></div>
      <div class="row tot"><span>Total</span><span><?= rp($b['total']) ?></span></div>
    </div>
<?php } ?>
  </div>
</div>
<?php include 'footer.php'; ?>
