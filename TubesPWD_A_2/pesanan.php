<?php
require __DIR__ . '/functions.php';
require_login('pesanan.php');
$u = current_user();
expire_bookings();

/* Endpoint ringan untuk menyegarkan status booking di halaman penyewa. */
if (get('status_check') === '1' && !is_post()) {
    header('Content-Type: application/json; charset=utf-8');
    $check = db()->prepare('SELECT id, status, updated_at FROM bookings WHERE user_id = ? ORDER BY id');
    $check->execute([$u['id']]);
    echo json_encode($check->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

if (is_post()) {
    csrf_check();
    $bid  = (int) post('id');
    $aksi = (string) post('aksi');

    $s = db()->prepare('SELECT b.*, k.nama AS kost_nama, k.owner_id, u.nama AS owner_nama, u.telepon AS owner_telepon
                        FROM bookings b JOIN kost k ON k.id = b.kost_id LEFT JOIN users u ON u.id = k.owner_id
                        WHERE b.id = ? AND b.user_id = ?');
    $s->execute([$bid, $u['id']]);
    $b = $s->fetch();

    if (!$b) {
        flash('err', 'Booking tidak ditemukan.');
        redirect('pesanan.php');
    }

    if ($aksi === 'batal') {
        if ($b['status'] !== 'pending') {
            flash('err', 'Pengajuan hanya dapat dibatalkan selama masih menunggu konfirmasi pemilik.');
        } else {
            $r = set_booking_status($bid, 'dibatalkan', ['reason' => 'Dibatalkan oleh penyewa sebelum dikonfirmasi.']);
            if ($r === true) {
                log_activity($u['nama'] . ' membatalkan pengajuan booking ' . $b['kode'], 'booking', $bid);
                notify((int) $b['owner_id'], 'Penyewa ' . $u['nama'] . ' membatalkan pengajuan booking ' . $b['kode'] . '.', 'booking-masuk.php?tab=pending');
                flash('ok', 'Pengajuan booking ' . $b['kode'] . ' berhasil dibatalkan.');
            } else {
                flash('err', $r);
            }
        }
        redirect('pesanan.php');
    }

    if ($aksi === 'bukti') {
        if ($b['status'] !== 'menunggu_pembayaran' || $b['metode'] === 'cod') {
            flash('err', 'Bukti pembayaran tidak diperlukan untuk status/metode ini.');
            redirect('pesanan.php#booking-' . $bid);
        }
        $file = isset($_FILES['bukti']) ? $_FILES['bukti'] : null;
        if (!$file || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            flash('err', 'Pilih foto bukti transfer terlebih dahulu.');
            redirect('pesanan.php#booking-' . $bid);
        }
        list($rel, $upErr) = upload_image($file, 'bukti', 'bukti');
        if ($upErr) {
            flash('err', $upErr);
        } else {
            if ((string) $b['bukti'] !== '') { delete_upload($b['bukti']); }
            db()->prepare('UPDATE bookings SET bukti = ? WHERE id = ?')->execute([$rel, $bid]);
            $r = set_booking_status($bid, 'menunggu_verifikasi', ['actor_id' => (int) $u['id']]);
            if ($r === true) {
                log_activity($u['nama'] . ' mengunggah bukti pembayaran ' . $b['kode'], 'booking', $bid);
                notify((int) $b['owner_id'], 'Penyewa ' . $u['nama'] . ' mengunggah bukti pembayaran untuk booking ' . $b['kode'] . '. Mohon verifikasi.', 'booking-masuk.php?tab=menunggu_verifikasi&id=' . $bid);
                flash('ok', 'Bukti pembayaran terkirim. Menunggu verifikasi pemilik/admin.');
            } else {
                flash('err', $r);
            }
        }
        redirect('pesanan.php#booking-' . $bid);
    }

    redirect('pesanan.php');
}

$s = db()->prepare('SELECT b.*, k.nama AS kost_nama, k.area, k.kota, k.warna, k.foto, k.alamat,
                           k.owner_id, u.nama AS owner_nama, u.telepon AS owner_telepon, u.email AS owner_email, u.foto AS owner_foto
                    FROM bookings b JOIN kost k ON k.id = b.kost_id LEFT JOIN users u ON u.id = k.owner_id
                    WHERE b.user_id = ? ORDER BY b.created_at DESC, b.id DESC');
$s->execute([$u['id']]);
$rows = $s->fetchAll();

$counts = ['pending' => 0, 'menunggu_pembayaran' => 0, 'menunggu_verifikasi' => 0, 'lunas' => 0, 'selesai' => 0, 'dibatalkan' => 0];
foreach ($rows as $r) { if (isset($counts[$r['status']])) { $counts[$r['status']]++; } }
$filter = in_array(get('status'), array_keys($counts), true) ? get('status') : '';
$visible = $filter === '' ? $rows : array_values(array_filter($rows, function ($r) use ($filter) { return $r['status'] === $filter; }));

$pageTitle = 'Pesanan Saya - Kost.In';
$active    = 'profil';
include __DIR__ . '/header.php';
?>
<div class="container section booking-page">
  <div class="page-heading page-heading-row">
    <div>
      <h1>Pesanan Saya</h1>
      <p class="muted">Pantau setiap tahap booking, dari konfirmasi pemilik sampai check-in.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('cari.php')) ?>">+ Booking Kost Baru</a>
  </div>

  <div class="stat-mini-grid six">
    <a class="stat-mini<?= $filter === 'pending' ? ' active' : '' ?>" href="<?= e(url('pesanan.php?status=pending')) ?>"><span>Menunggu Konfirmasi</span><b><?= $counts['pending'] ?></b></a>
    <a class="stat-mini<?= $filter === 'menunggu_pembayaran' ? ' active' : '' ?>" href="<?= e(url('pesanan.php?status=menunggu_pembayaran')) ?>"><span>Menunggu Pembayaran</span><b><?= $counts['menunggu_pembayaran'] ?></b></a>
    <a class="stat-mini<?= $filter === 'menunggu_verifikasi' ? ' active' : '' ?>" href="<?= e(url('pesanan.php?status=menunggu_verifikasi')) ?>"><span>Menunggu Verifikasi</span><b><?= $counts['menunggu_verifikasi'] ?></b></a>
    <a class="stat-mini<?= $filter === 'lunas' ? ' active' : '' ?>" href="<?= e(url('pesanan.php?status=lunas')) ?>"><span>Lunas / Aktif</span><b><?= $counts['lunas'] ?></b></a>
    <a class="stat-mini<?= $filter === 'selesai' ? ' active' : '' ?>" href="<?= e(url('pesanan.php?status=selesai')) ?>"><span>Selesai</span><b><?= $counts['selesai'] ?></b></a>
    <a class="stat-mini<?= $filter === 'dibatalkan' ? ' active' : '' ?>" href="<?= e(url('pesanan.php?status=dibatalkan')) ?>"><span>Dibatalkan</span><b><?= $counts['dibatalkan'] ?></b></a>
  </div>
  <?php if ($filter !== ''): ?>
  <div class="filter-note">Menampilkan: <b><?= e(STATUS[$filter]) ?></b> &middot; <a class="link" href="<?= e(url('pesanan.php')) ?>">Lihat semua pesanan</a></div>
  <?php endif; ?>

  <?php if (!$rows): ?>
  <div class="panel empty-state">
    <div class="empty-icon">&#128196;</div>
    <h3>Belum ada pesanan</h3>
    <p class="muted">Yuk cari kost yang cocok dan lakukan booking pertamamu.</p>
    <a class="btn btn-primary" href="<?= e(url('cari.php')) ?>">Cari Kost</a>
  </div>
  <?php elseif (!$visible): ?>
  <div class="panel empty-state"><div class="empty-icon">&#128269;</div><h3>Tidak ada pesanan pada status ini</h3><p class="muted">Pilih status lain atau lihat semua pesanan.</p><a class="btn btn-soft" href="<?= e(url('pesanan.php')) ?>">Lihat Semua</a></div>
  <?php endif; ?>

  <div class="booking-list">
    <?php foreach ($visible as $b):
        $stat = $b['status'];
        $stepIndex = array_search($stat, STATUS_STEPS, true);
        if ($stat === 'selesai') { $stepIndex = 4; }
        if ($stat === 'dibatalkan') { $stepIndex = -1; }
        $foto = !empty($b['foto']) && is_file(UPLOAD_DIR . '/' . $b['foto']) ? url('uploads/' . $b['foto']) : '';
        $waOwner = wa_link($b['owner_telepon'], 'Halo ' . ($b['owner_nama'] ?: 'pemilik') . ', saya penyewa booking ' . $b['kode'] . ' di ' . $b['kost_nama'] . '.');
        $remaining = ($stat === 'menunggu_pembayaran' && $b['payment_due']) ? max(0, strtotime($b['payment_due']) - time()) : 0;
    ?>
    <div class="booking-card-lg" id="booking-<?= (int) $b['id'] ?>" data-booking-id="<?= (int) $b['id'] ?>" data-booking-status="<?= e($stat) ?>">
      <div class="booking-card-top">
        <div class="table-kost">
          <span class="table-thumb big"><?php if ($foto !== ''): ?><img src="<?= e($foto) ?>" alt="" /><?php else: ?><?= room_div($b['warna']) ?><?php endif; ?></span>
          <span>
            <b class="bc-title"><?= e($b['kost_nama']) ?></b>
            <small class="muted"><?= e($b['area']) ?>, <?= e($b['kota']) ?> &middot; <?= e($b['kode']) ?></small>
          </span>
        </div>
        <div class="bc-head-right">
          <?= status_badge($stat) ?>
          <b class="bc-total"><?= rp($b['total']) ?></b>
        </div>
      </div>

      <?php if ($stat !== 'dibatalkan'): ?>
      <div class="booking-steps">
        <?php
        $stepLabels = ['Menunggu Konfirmasi', 'Pembayaran', 'Verifikasi', 'Lunas / Aktif'];
        foreach ($stepLabels as $si => $sl):
            $cls = '';
            if ($stepIndex > $si) { $cls = 'done'; }
            elseif ($stepIndex === $si) { $cls = 'current'; }
        ?>
        <div class="booking-step <?= $cls ?>">
          <span class="step-dot"><?= $stepIndex > $si ? '&#10003;' : ($si + 1) ?></span>
          <span class="step-label"><?= e($sl) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="booking-meta-grid">
        <div><span>Check-in</span><b><?= e(tgl_id($b['tgl_checkin'])) ?></b></div>
        <div><span>Durasi</span><b><?= (int) $b['durasi'] ?> bulan</b></div>
        <div><span>Metode</span><b><?= e(METODE[$b['metode']] ?? $b['metode']) ?></b></div>
        <div><span>Biaya layanan</span><b><?= rp($b['biaya_layanan']) ?></b></div>
      </div>

      <?php if ($stat === 'pending'): ?>
      <div class="booking-status-panel">
        <div>
          <h4>&#9203; Menunggu konfirmasi pemilik</h4>
          <p class="muted small">Pemilik sedang mengecek ketersediaan kamar untuk tanggal <?= e(tgl_id($b['tgl_checkin'])) ?>. Anda bisa membatalkan pengajuan selama tahap ini.</p>
        </div>
        <form method="post" action="<?= e(url('pesanan.php')) ?>" onsubmit="return confirm('Batalkan pengajuan booking ini?')"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $b['id'] ?>" /><input type="hidden" name="aksi" value="batal" />
          <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Pengajuan</button>
        </form>
      </div>

      <?php elseif ($stat === 'menunggu_pembayaran'): ?>
      <?php $pay = payment_info($b['metode']); ?>
      <div class="booking-status-panel column">
        <div class="pay-head">
          <div>
            <h4>&#128179; Menunggu pembayaran</h4>
            <p class="muted small">Selesaikan pembayaran sebelum batas waktu. Booking otomatis dibatalkan jika melewati batas.</p>
          </div>
          <div class="countdown" data-remaining="<?= (int) $remaining ?>" title="Sisa waktu pembayaran">
            <span class="cd-value">--:--:--</span>
            <small>sisa waktu</small>
          </div>
        </div>
        <div class="pay-grid">
          <div class="pay-box">
            <b><?= e($pay['judul']) ?></b>
            <?php foreach ($pay['baris'] as $row): ?>
            <div class="summary-row"><span><?= e($row[0]) ?></span><b><?= e($row[1]) ?></b></div>
            <?php endforeach; ?>
            <div class="summary-row total"><span>Nominal</span><span><?= rp($b['total']) ?></span></div>
            <p class="muted small"><?= e($pay['catatan']) ?></p>
          </div>
          <div class="pay-box">
            <b>Batas waktu</b>
            <div class="summary-row"><span>Bayar sebelum</span><b><?= $b['payment_due'] ? e(tgl_id($b['payment_due'], false)) . ' ' . e(date('H:i', strtotime($b['payment_due']))) : '-' ?></b></div>
            <?php if ($b['metode'] !== 'cod'): ?>
            <form method="post" action="<?= e(url('pesanan.php')) ?>" enctype="multipart/form-data" class="upload-form"><?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>" /><input type="hidden" name="aksi" value="bukti" />
              <label class="upload-box compact" for="bukti-<?= (int) $b['id'] ?>">
                <span class="upload-icon">&#8681;</span>
                <b>Upload Bukti Bayar</b>
                <small>JPG/PNG/WEBP, maks. 2 MB</small>
                <input type="file" id="bukti-<?= (int) $b['id'] ?>" name="bukti" accept="image/*" class="file-hidden" required="required" onchange="tampilNamaFile(this, 'buktiNama-<?= (int) $b['id'] ?>')" />
              </label>
              <span class="file-name" id="buktiNama-<?= (int) $b['id'] ?>"></span>
              <button type="submit" class="btn btn-primary btn-sm btn-block">Kirim Bukti Pembayaran</button>
            </form>
            <?php else: ?>
            <div class="info-box">Metode COD: bayar tunai saat check-in. Pemilik akan menandai lunas setelah pembayaran diterima.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php elseif ($stat === 'menunggu_verifikasi'): ?>
      <div class="booking-status-panel">
        <div>
          <h4>&#8987; Menunggu verifikasi pembayaran</h4>
          <p class="muted small">Bukti pembayaran sudah diterima dan sedang divalidasi oleh pemilik/admin. E-Invoice akan muncul otomatis setelah pembayaran lunas.</p>
          <?php if ($b['bukti'] !== ''): ?><a class="link small" href="<?= e(url('uploads/' . $b['bukti'])) ?>" target="_blank" rel="noopener">Lihat bukti yang diunggah &rarr;</a><?php endif; ?>
        </div>
        <span class="status-orb pulsing">&#10003;</span>
      </div>

      <?php elseif ($stat === 'lunas' || $stat === 'selesai'): ?>
      <div class="booking-status-panel success">
        <div>
          <h4>&#127881; <?= $stat === 'selesai' ? 'Masa sewa selesai' : 'Pembayaran diterima &amp; booking aktif' ?></h4>
          <p class="muted small"><?= $stat === 'selesai' ? 'Terima kasih sudah tinggal bersama Kost.In. Bagikan pengalamanmu dengan menulis ulasan.' : 'Tunjukkan E-Invoice saat check-in. Hubungi pemilik untuk koordinasi serah terima kunci.' ?></p>
        </div>
        <div class="status-actions">
          <a class="btn btn-primary btn-sm" href="<?= e(url('invoice.php?kode=' . urlencode($b['kode']))) ?>" target="_blank" rel="noopener">E-Invoice / Bukti Booking</a>
          <?php if ($waOwner !== ''): ?><a class="btn btn-success btn-sm" href="<?= e($waOwner) ?>" target="_blank" rel="noopener">Hubungi Pemilik</a><?php endif; ?>
          <?php if ($stat === 'selesai'): ?><a class="btn btn-soft btn-sm" href="<?= e(url('detail.php?id=' . (int) $b['kost_id'])) ?>">Tulis Ulasan</a><?php endif; ?>
        </div>
      </div>

      <?php else: ?>
      <div class="booking-status-panel cancelled">
        <div>
          <h4>&#10005; Booking ditolak / dibatalkan</h4>
          <p class="muted small"><?= e($b['cancel_reason'] ?: 'Booking ini sudah tidak aktif.') ?></p>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= e(url('cari.php')) ?>">Cari Kost Lagi</a>
      </div>
      <?php endif; ?>

      <div class="booking-card-foot">
        <span class="muted small">Dibuat <?= e(tgl_id($b['created_at'])) ?> &middot; <?= e(METODE[$b['metode']] ?? $b['metode']) ?></span>
        <a class="link small" href="<?= e(url('detail.php?id=' . (int) $b['kost_id'])) ?>">Lihat Kost &rarr;</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
