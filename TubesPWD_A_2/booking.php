<?php
require __DIR__ . '/functions.php';
$pdo = db();
$id  = (int) (get('id') !== '' ? get('id') : post('id', 0));
$k   = get_kost($id);
if (!$k) { not_found('Kost tidak ditemukan.'); }

$tglQ = valid_date(get('tgl'));
require_login('booking.php?id=' . $id . ($tglQ ? '&tgl=' . $tglQ : ''));
$u = current_user();

if ($k['status'] !== 'aktif') {
    flash('err', 'Kost ini belum aktif atau sedang menunggu verifikasi.');
    redirect('detail.php?id=' . $id);
}
if ((int) $k['owner_id'] === (int) $u['id']) {
    flash('err', 'Anda tidak dapat membooking kost milik sendiri.');
    redirect('detail.php?id=' . $id);
}
if ((int) $k['kamar_tersedia'] < 1) {
    flash('err', 'Maaf, kamar di kost ini sudah penuh.');
    redirect('detail.php?id=' . $id);
}

$durQ = (int) get('durasi', 6);
$f = [
    'nama'    => $u['nama'],
    'telepon' => $u['telepon'],
    'tgl'     => $tglQ ?: date('Y-m-d', strtotime('+7 days')),
    'durasi'  => in_array($durQ, DURASI, true) ? $durQ : 6,
    'metode'  => 'bank',
    'catatan' => '',
];
$err = [];

if (is_post()) {
    csrf_check();
    $f['nama']    = trim((string) post('nama'));
    $f['telepon'] = trim((string) post('telepon'));
    $f['tgl']     = (string) post('tgl');
    $f['durasi']  = (int) post('durasi', 0);
    $f['metode']  = (string) post('metode', 'bank');
    $f['catatan'] = trim((string) post('catatan'));

    if (mb_strlen($f['nama']) < 2 || mb_strlen($f['nama']) > 100) { $err[] = 'Nama harus 2 sampai 100 karakter.'; }
    if (!preg_match('/^[0-9+\-\s()]{8,25}$/', $f['telepon']))     { $err[] = 'Nomor telepon tidak valid.'; }
    if (!valid_date($f['tgl']) || $f['tgl'] < date('Y-m-d'))      { $err[] = 'Tanggal check-in tidak valid (tidak boleh sebelum hari ini).'; }
    if (!in_array($f['durasi'], DURASI, true))                     { $err[] = 'Durasi sewa tidak valid.'; }
    if (!isset(METODE[$f['metode']]))                              { $err[] = 'Metode pembayaran tidak valid.'; }
    if (mb_strlen($f['catatan']) > 500)                            { $err[] = 'Catatan maksimal 500 karakter.'; }

    if (!$err) {
        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare("SELECT harga, kamar_tersedia, owner_id, nama FROM kost WHERE id = ? AND status = 'aktif' FOR UPDATE");
            $s->execute([$id]);
            $row = $s->fetch();
            $d = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND kost_id = ? AND status IN ('pending','menunggu_pembayaran','menunggu_verifikasi','lunas')");
            $d->execute([$u['id'], $id]);

            if (!$row) {
                $pdo->rollBack();
                $err[] = 'Kost tidak tersedia untuk dibooking.';
            } elseif ((int) $row['kamar_tersedia'] < 1) {
                $pdo->rollBack();
                $err[] = 'Maaf, kamar baru saja penuh.';
            } elseif ($d->fetchColumn() > 0) {
                $pdo->rollBack();
                $err[] = 'Anda masih memiliki booking aktif di kost ini. Lihat di halaman Pesanan.';
            } else {
                $sewa  = (int) $row['harga'] * $f['durasi'];
                $fee   = service_fee();
                $total = $sewa + $fee;
                $kode  = 'KST-' . random_int(100000, 999999);
                $pdo->prepare('INSERT INTO bookings (kode, user_id, kost_id, nama, telepon, tgl_checkin, durasi, harga_sewa, biaya_layanan, total, metode, catatan, status)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$kode, $u['id'], $id, $f['nama'], $f['telepon'], $f['tgl'], $f['durasi'], $sewa, $fee, $total, $f['metode'], $f['catatan'], 'pending']);
                $bid = (int) $pdo->lastInsertId();
                // Kuota kamar baru dikurangi setelah pemilik menyetujui booking.
                $pdo->commit();
                log_activity($u['nama'] . ' membuat booking di ' . $row['nama'], 'booking', $bid);
                notify((int) $row['owner_id'], 'Booking baru ' . $kode . ' dari ' . $u['nama'] . ' menunggu konfirmasi Anda.', 'booking-masuk.php?id=' . $bid);
                redirect('sukses.php?kode=' . urlencode($kode));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err[] = 'Terjadi kesalahan saat menyimpan booking, silakan coba lagi.' . (APP_DEBUG ? ' ' . $e->getMessage() : '');
        }
    }
}

$sewaNow   = (int) $k['harga'] * $f['durasi'];
$feeNow    = service_fee();
$foto      = kost_foto_url($k);
$pageTitle = 'Booking ' . $k['nama'] . ' - Kost.In';
$active    = 'cari';
include __DIR__ . '/header.php';
?>
<div class="container section">
  <div class="page-heading">
    <h1>Konfirmasi Booking</h1>
    <p class="muted">Lengkapi data penyewa, lalu konfirmasi booking Anda.</p>
  </div>

  <?php foreach ($err as $m): ?><div class="flash err"><?= e($m) ?></div><?php endforeach; ?>

  <form action="<?= e(url('booking.php?id=' . $id)) ?>" method="post" id="bookingForm">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>" />
    <div class="booking-layout">
      <div class="panel booking-form-panel">
        <h2>Data Booking</h2>
        <div class="form-grid two">
          <div class="field"><label for="nm">Nama pengguna</label><input type="text" id="nm" name="nama" value="<?= e($f['nama']) ?>" required="required" /></div>
          <div class="field"><label for="tl">Nomor telepon</label><input type="text" id="tl" name="telepon" value="<?= e($f['telepon']) ?>" required="required" /></div>
          <div class="field"><label for="tgl">Tanggal check-in</label><input type="date" id="tgl" name="tgl" value="<?= e($f['tgl']) ?>" min="<?= date('Y-m-d') ?>" required="required" /></div>
          <div class="field"><label for="dur">Durasi sewa</label>
            <select id="dur" name="durasi" onchange="hitung()">
              <?php foreach (DURASI as $d): ?><option value="<?= $d ?>"<?= $d === $f['durasi'] ? ' selected="selected"' : '' ?>><?= $d ?> bulan</option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field"><label for="metode">Metode pembayaran</label>
          <select id="metode" name="metode">
            <?php foreach (METODE as $key => $label): ?><option value="<?= e($key) ?>"<?= $key === $f['metode'] ? ' selected="selected"' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="catatan">Catatan untuk pemilik (opsional)</label><textarea id="catatan" name="catatan" rows="4" maxlength="500" placeholder="Contoh: mohon kamar lantai bawah bila tersedia."><?= e($f['catatan']) ?></textarea></div>
      </div>

      <div class="panel booking-summary">
        <div class="summary-photo">
          <?php if ($foto): ?><img src="<?= e($foto) ?>" alt="<?= e($k['nama']) ?>" /><?php else: ?><?= room_div($k['warna']) ?><?php endif; ?>
        </div>
        <h3><?= e($k['nama']) ?></h3>
        <p class="muted small"><?= e($k['alamat'] ?: $k['area'] . ', ' . $k['kota']) ?></p>
        <div class="summary-row"><span id="lbl">Sewa <?= $f['durasi'] ?> bulan</span><span id="sw" data-harga="<?= (int) $k['harga'] ?>"><?= rp($sewaNow) ?></span></div>
        <div class="summary-row"><span>Biaya layanan</span><span id="fee" data-fee="<?= $feeNow ?>"><?= rp($feeNow) ?></span></div>
        <div class="summary-row total"><span>Total pembayaran</span><span id="tot"><?= rp($sewaNow + $feeNow) ?></span></div>
        <button type="submit" class="btn btn-accent btn-block">Konfirmasi Booking</button>
        <a class="btn btn-soft btn-block" href="<?= e(url('index.php')) ?>">Kembali ke Beranda</a>
        <p class="muted small center">Pembayaran dilakukan setelah pemilik mengonfirmasi.</p>
      </div>
    </div>
  </form>
</div>
<?php include __DIR__ . '/footer.php'; ?>
