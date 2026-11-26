<?php
require 'koneksi.php';
$id = (int)ambil_get('id');
$k  = q('SELECT * FROM kost WHERE id = ?', array($id))->fetch();
if (!$k) { header('Location: cari.php'); exit; }

$ulasan    = q('SELECT * FROM ulasan WHERE kost_id = ? ORDER BY id DESC', array($id))->fetchAll();
$fasilitas = array_map('trim', explode(',', $k['fasilitas']));
$tersedia  = $k['kamar_tersedia'] > 0;

$judul     = 'Detail ' . $k['nama'];
$aktif     = 'cari';
$tanpa_bn  = true;
include 'header.php';
?>
<div class="in">
  <p class="back"><a href="cari.php">&#8592; Kembali ke pencarian</a></p>
  <div class="gal">
    <div><div class="room <?= warna($id) ?>"></div></div>
    <div><div class="room <?= warna($id + 1) ?>"></div></div>
    <div><div class="room <?= warna($id + 2) ?>"></div></div>
  </div>

  <div class="dg">
    <div>
      <div class="mut"><?= ucfirst($k['tipe']) ?> - <?= e($k['alamat']) ?>, <?= e($k['kota']) ?></div>
      <h1><?= e($k['nama']) ?></h1>
      <div class="rt">&#9733; <?= number_format($k['rating'], 1, ',', '.') ?> <span class="mut">(<?= (int)$k['jumlah_ulasan'] ?> ulasan)</span></div>

      <div class="box"><h3>Deskripsi</h3><p class="mut"><?= e($k['deskripsi']) ?></p></div>

      <div class="box"><h3>Fasilitas</h3>
        <div class="fc big"><?php foreach ($fasilitas as $f) { ?><span><?= e($f) ?></span><?php } ?></div>
      </div>

      <div class="box">
        <div class="row"><span>Tipe kamar</span><b><?= e($k['ukuran_kamar']) ?></b></div>
        <div class="row"><span>Ketersediaan</span><?php if ($tersedia) { ?><b class="ok"><?= (int)$k['kamar_tersedia'] ?> kamar tersedia</b><?php } else { ?><b class="no">Penuh</b><?php } ?></div>
        <div class="row"><span>Pemilik</span><b><?= e($k['pemilik']) ?></b></div>
      </div>

      <div class="box"><h3>Lokasi</h3>
        <div class="map"><span class="pin"></span></div>
        <p class="mut"><?= e($k['alamat']) ?>, <?= e($k['kota']) ?></p>
      </div>

      <div class="box"><h3>Ulasan penghuni</h3>
<?php if (!$ulasan) { ?>
        <p class="mut">Belum ada ulasan.</p>
<?php } ?>
<?php foreach ($ulasan as $u) { ?>
        <div class="rv"><b><?= e($u['nama']) ?></b> &#9733; <?= (int)$u['bintang'] ?><p class="mut"><?= e($u['isi']) ?></p></div>
<?php } ?>
      </div>
    </div>

    <div class="box side">
      <div class="pr big"><?= rp($k['harga']) ?><small> /bulan</small></div>
      <p class="mut">Pilih durasi dan tanggal pada halaman booking.</p>
<?php if ($tersedia) { ?>
      <a class="btn ac w" href="booking.php?id=<?= $id ?>">Booking Sekarang</a>
      <p class="mut ctr">Belum ada biaya sampai dikonfirmasi</p>
<?php } else { ?>
      <span class="btn off w">Kamar Penuh</span>
<?php } ?>
    </div>
  </div>
</div>
<div class="bar">
  <div class="pr"><?= rp($k['harga']) ?><small> /bln</small></div>
<?php if ($tersedia) { ?>
  <a class="btn ac" href="booking.php?id=<?= $id ?>">Booking Sekarang</a>
<?php } else { ?>
  <span class="btn off">Kamar Penuh</span>
<?php } ?>
</div>
<?php include 'footer.php'; ?>
