<?php
require 'koneksi.php';
$judul = 'Home';
$aktif = 'home';

$favs        = daftar_favorit();
$daftar_kota = q('SELECT DISTINCT kota FROM kost ORDER BY kota')->fetchAll();

// Kost Populer = ulasan terbanyak
$populer = q('SELECT * FROM kost ORDER BY jumlah_ulasan DESC LIMIT 3')->fetchAll();

// Kost Terbaru = data yang paling baru di-input ke MySQL (selain yang sudah tampil di Populer)
$sudah   = array_map('intval', array_column($populer, 'id'));
$sudah[] = 0;
$terbaru = q('SELECT * FROM kost WHERE id NOT IN (' . implode(',', $sudah) . ') ORDER BY id DESC LIMIT 3')->fetchAll();

// Jumlah kost per tipe, contoh hasil: ['putra' => 2, 'putri' => 2, ...]
$jumlah = array_column(q('SELECT tipe, COUNT(*) AS n FROM kost GROUP BY tipe')->fetchAll(), 'n', 'tipe');
$top    = isset($populer[0]) ? $populer[0] : null;

include 'header.php';
?>
<div class="hero"><div class="in hg">
  <div>
    <span class="badge">Platform booking kost Indonesia</span>
    <h1>Temukan Kost Nyaman, <em>Mulai Cerita Barumu.</em></h1>
    <p class="lead">Cari, bandingkan, dan booking kost impianmu dalam hitungan menit. Harga transparan, foto jelas, tanpa ribet.</p>
    <form class="sp" action="cari.php" method="get">
      <div>
        <label for="kota">Lokasi</label>
        <select id="kota" name="kota">
          <option value="">Semua kota</option>
<?php foreach ($daftar_kota as $r) { ?>
          <option value="<?= e($r['kota']) ?>"><?= e($r['kota']) ?></option>
<?php } ?>
        </select>
      </div>
      <div>
        <label for="max">Budget per bulan</label>
        <select id="max" name="max">
          <option value="">Semua</option>
          <option value="1000000">s/d Rp 1 juta</option>
          <option value="1500000">s/d Rp 1,5 juta</option>
          <option value="2000000">s/d Rp 2 juta</option>
        </select>
      </div>
      <button class="btn" type="submit">Cari Kost</button>
    </form>
  </div>
  <div class="art">
    <div class="rm"><div class="room c0"></div></div>
<?php if ($top) { ?>
    <span class="fl f1">&#9733; <?= number_format($top['rating'], 1, ',', '.') ?> rating pengguna</span>
    <span class="fl f2"><?= rp($top['harga']) ?> / bln</span>
<?php } ?>
    <span class="orb o1"></span><span class="orb o2"></span>
  </div>
</div></div>

<div class="sec"><div class="in">
  <h2>Kategori Kost</h2>
  <p class="sub">Pilih tipe yang sesuai dengan kebutuhanmu.</p>
  <div class="cats">
<?php foreach (array('putra', 'putri', 'campur', 'eksklusif') as $t) { ?>
    <a class="cat" href="cari.php?tipe=<?= $t ?>"><i><?= strtoupper($t[0]) ?></i><b><?= ucfirst($t) ?></b><small><?= isset($jumlah[$t]) ? (int)$jumlah[$t] : 0 ?> kost</small></a>
<?php } ?>
  </div>
</div></div>

<div class="sec"><div class="in">
  <h2>Kost Populer</h2>
  <p class="sub">Paling banyak diulas penghuni.</p>
<?php if (!$populer) { ?>
  <p class="mut">Belum ada data kost. Tambahkan lewat tabel <b>kost</b> di MySQL.</p>
<?php } ?>
  <div class="grid">
<?php foreach ($populer as $k) { kartu($k, $favs); } ?>
  </div>
</div></div>

<?php if ($terbaru) { ?>
<div class="sec"><div class="in">
  <h2>Kost Terbaru</h2>
  <p class="sub">Baru ditambahkan ke Kostly.</p>
  <div class="grid">
<?php foreach ($terbaru as $k) { kartu($k, $favs); } ?>
  </div>
</div></div>
<?php } ?>

<div class="sec"><div class="in">
  <h2>Kenapa Kostly?</h2>
  <p class="sub">Booking kost jadi lebih tenang.</p>
  <div class="why">
    <div><h3>Terverifikasi</h3><p class="mut">Setiap kost dicek tim sebelum tampil.</p></div>
    <div><h3>Harga transparan</h3><p class="mut">Rincian biaya jelas, tanpa biaya tersembunyi.</p></div>
    <div><h3>Booking cepat</h3><p class="mut">Pilih, isi data, konfirmasi. Selesai.</p></div>
  </div>
</div></div>

<div class="foot" id="tentang"><div class="in">
  <div><span class="logo">Kost<b>ly</b></span><p>Platform mencari, membandingkan, dan booking kost di Indonesia.</p></div>
  <div><b>Kontak</b><p>kostAditBebas@gmail.com<br />+62 851 6362 5356</p></div>
  <div><b>Tentang Kami</b><p>Karir<br />Syarat dan Ketentuan</p></div>
</div></div>
<?php include 'footer.php'; ?>
