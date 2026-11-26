<?php
require 'koneksi.php';
login_wajib();

// JOIN: ambil data kost yang id-nya ada di tabel favorit milik user ini
$hasil = q('SELECT k.* FROM kost k JOIN favorit f ON f.kost_id = k.id WHERE f.user_id = ? ORDER BY f.kost_id DESC',
           array($_SESSION['user']['id']))->fetchAll();
$favs  = daftar_favorit();

$judul = 'Favorit';
$aktif = 'favorit';
include 'header.php';
?>
<div class="in pad">
  <h2>Kost Favorit</h2>
<?php if (!$hasil) { ?>
  <p class="mut">Belum ada favorit. Klik ikon hati pada kost yang kamu suka.</p>
<?php } ?>
  <div class="grid" id="grid">
<?php foreach ($hasil as $k) { kartu($k, $favs); } ?>
  </div>
</div>
<?php include 'footer.php'; ?>
