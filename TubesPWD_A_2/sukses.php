<?php
require __DIR__ . '/functions.php';
$kode = (string) get('kode');
require_login('sukses.php?kode=' . urlencode($kode));
$u = current_user();

$s = db()->prepare('SELECT b.*, k.nama AS kost_nama, k.area, k.kota FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE b.kode = ?');
$s->execute([$kode]);
$b = $s->fetch();
if (!$b || ((int) $b['user_id'] !== (int) $u['id'] && $u['role'] !== 'admin')) {
    not_found('Booking tidak ditemukan.');
}

$pageTitle = 'Booking Berhasil - Kost.In';
$active    = 'cari';
$hideFooter = true;
include __DIR__ . '/header.php';
?>
<div class="container section">
  <div class="success-card panel">
    <div class="success-check">&#10003;</div>
    <h1>Booking Berhasil Diajukan!</h1>
    <p class="muted">Pemilik akan mengecek ketersediaan kamar. Pantau terus status booking di halaman Pesanan.</p>
    <div class="success-steps">
      <div class="success-step active"><span>1</span><b>Menunggu Konfirmasi</b><small>Pemilik mengecek kamar</small></div>
      <div class="success-step"><span>2</span><b>Pembayaran</b><small>Instruksi &amp; batas waktu</small></div>
      <div class="success-step"><span>3</span><b>Verifikasi</b><small>Bukti bayar divalidasi</small></div>
      <div class="success-step"><span>4</span><b>Lunas</b><small>E-Invoice &amp; check-in</small></div>
    </div>
    <div class="success-list">
      <div class="summary-row"><span>Kode booking</span><b><?= e($b['kode']) ?></b></div>
      <div class="summary-row"><span>Nama kost</span><b><?= e($b['kost_nama']) ?></b></div>
      <div class="summary-row"><span>Lokasi</span><b><?= e($b['area']) ?>, <?= e($b['kota']) ?></b></div>
      <div class="summary-row"><span>Mulai tinggal</span><b><?= e(tgl_id($b['tgl_checkin'])) ?></b></div>
      <div class="summary-row"><span>Durasi</span><b><?= (int) $b['durasi'] ?> bulan</b></div>
      <div class="summary-row"><span>Status</span><?= status_badge($b['status']) ?></div>
      <div class="summary-row total"><span>Total pembayaran</span><span><?= rp($b['total']) ?></span></div>
    </div>
    <a class="btn btn-primary btn-block" href="<?= e(url('pesanan.php')) ?>">Lihat Pesanan</a>
    <a class="btn btn-soft btn-block" href="<?= e(url('index.php')) ?>">Kembali ke Beranda</a>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
