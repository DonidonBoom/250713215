<?php
require __DIR__ . '/functions.php';
require_login('pesanan.php');
$u = current_user();
$kode = (string) get('kode');

$s = db()->prepare('SELECT b.*, k.nama AS kost_nama, k.area, k.kota, k.alamat, k.owner_id,
                           t.nama AS penyewa, t.email AS penyewa_email, t.telepon AS penyewa_telepon,
                           o.nama AS owner_nama, o.telepon AS owner_telepon
                    FROM bookings b
                    JOIN kost k ON k.id = b.kost_id
                    LEFT JOIN users t ON t.id = b.user_id
                    LEFT JOIN users o ON o.id = k.owner_id
                    WHERE b.kode = ?');
$s->execute([$kode]);
$b = $s->fetch();
if (!$b) { not_found('Invoice booking tidak ditemukan.'); }
$boleh = $u['role'] === 'admin' || (int) $b['user_id'] === (int) $u['id'] || (int) $b['owner_id'] === (int) $u['id'];
if (!$boleh) { not_found('Anda tidak memiliki akses ke invoice ini.'); }

$lunas = in_array($b['status'], ['lunas', 'selesai'], true);
$site  = setting('site_name', APP_NAME);
$email = setting('contact_email', 'psdonix4@gmail.com');
$phone = setting('contact_phone', '+62 812 3456 7890');
$pay   = payment_info($b['metode']);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>E-Invoice <?= e($b['kode']) ?> - <?= e($site) ?></title>
<link rel="stylesheet" type="text/css" href="<?= e(url('css/style.css')) ?>" />
</head>
<body class="invoice-body">
<div class="invoice-toolbar no-print">
  <a class="btn btn-soft btn-sm" href="<?= e(url('pesanan.php#booking-' . (int) $b['id'])) ?>">&larr; Kembali ke Pesanan</a>
  <div>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>
</div>

<div class="invoice-sheet">
  <div class="invoice-head">
    <div>
      <a class="logo" href="<?= e(url('index.php')) ?>">Kost<span>.In</span></a>
      <p class="muted small"><?= e(setting('address', 'Yogyakarta, Indonesia')) ?><br /><?= e($email) ?> &middot; <?= e($phone) ?></p>
    </div>
    <div class="invoice-title">
      <h1>E-INVOICE</h1>
      <p>Bukti Booking Kost</p>
      <span class="invoice-code"><?= e($b['kode']) ?></span>
    </div>
  </div>

  <div class="invoice-stamp <?= $lunas ? 'paid' : 'unpaid' ?>"><?= $lunas ? 'LUNAS' : strtoupper(STATUS[$b['status']] ?? $b['status']) ?></div>

  <div class="invoice-grid">
    <div>
      <h4>Ditagihkan kepada</h4>
      <b><?= e($b['penyewa'] ?: $b['nama']) ?></b>
      <p class="muted small"><?= e($b['penyewa_email'] ?: '-') ?><br /><?= e($b['telepon']) ?></p>
    </div>
    <div>
      <h4>Properti</h4>
      <b><?= e($b['kost_nama']) ?></b>
      <p class="muted small"><?= e($b['alamat'] ?: $b['area'] . ', ' . $b['kota']) ?></p>
    </div>
    <div>
      <h4>Pemilik / Pengelola</h4>
      <b><?= e($b['owner_nama'] ?: 'Pengelola Kost.In') ?></b>
      <p class="muted small"><?= e($b['owner_telepon'] ?: '-') ?></p>
    </div>
  </div>

  <table class="invoice-table">
    <thead><tr><th>Deskripsi</th><th>Periode</th><th class="right">Jumlah</th></tr></thead>
    <tbody>
      <tr>
        <td><b>Sewa kamar <?= e($b['kost_nama']) ?></b><br /><span class="muted small"><?= (int) $b['durasi'] ?> bulan &middot; <?= e($b['kode']) ?></span></td>
        <td><?= e(tgl_id($b['tgl_checkin'])) ?> &ndash; <?= e(tgl_id(date('Y-m-d', strtotime($b['tgl_checkin'] . ' +' . (int) $b['durasi'] . ' months')))) ?></td>
        <td class="right"><?= rp($b['harga_sewa']) ?></td>
      </tr>
      <tr>
        <td>Biaya layanan platform</td>
        <td>Sekali bayar</td>
        <td class="right"><?= rp($b['biaya_layanan']) ?></td>
      </tr>
    </tbody>
    <tfoot>
      <tr><td colspan="2" class="right"><b>Total pembayaran</b></td><td class="right"><b><?= rp($b['total']) ?></b></td></tr>
    </tfoot>
  </table>

  <div class="invoice-grid two">
    <div>
      <h4>Informasi pembayaran</h4>
      <p class="muted small">Metode: <b><?= e(METODE[$b['metode']] ?? $b['metode']) ?></b></p>
      <?php foreach ($pay['baris'] as $row): ?><p class="muted small"><?= e($row[0]) ?>: <b><?= e($row[1]) ?></b></p><?php endforeach; ?>
      <?php if ($b['paid_at']): ?><p class="muted small">Dibayar: <b><?= e(tgl_id($b['paid_at'], false)) ?> <?= e(date('H:i', strtotime($b['paid_at']))) ?> WIB</b></p><?php endif; ?>
      <?php if ($b['verified_at']): ?><p class="muted small">Diverifikasi: <b><?= e(tgl_id($b['verified_at'], false)) ?> <?= e(date('H:i', strtotime($b['verified_at']))) ?> WIB</b></p><?php endif; ?>
    </div>
    <div>
      <h4>Status booking</h4>
      <p><?= status_badge($b['status']) ?></p>
      <p class="muted small">Tanggal terbit: <?= e(tgl_id(date('Y-m-d'), false)) ?></p>
      <?php if (!$lunas): ?><p class="muted small text-danger">Invoice ini belum lunas. Simpan sebagai bukti pengajuan booking.</p><?php endif; ?>
    </div>
  </div>

  <div class="invoice-note">
    <b>Catatan:</b> E-Invoice ini dibuat otomatis oleh sistem <?= e($site) ?> dan sah sebagai bukti booking.
    Tunjukkan dokumen ini kepada pemilik saat check-in. Untuk pertanyaan, hubungi <?= e($email) ?>.
  </div>

  <div class="invoice-foot">
    <span>Terima kasih telah menggunakan <?= e($site) ?>.</span>
    <span><?= e($b['kode']) ?></span>
  </div>
</div>

<?php if (get('print') !== ''): ?>
<script type="text/javascript" src="<?= e(url('js/invoice-print.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
