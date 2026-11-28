<?php
require __DIR__ . '/functions.php';
require_pemilik();
$pdo = db();
$u = current_user();
expire_bookings();

$tabKeys = array_keys(STATUS_TABS);
$tabReq = get('tab') !== '' ? get('tab') : post('tab');
$tab = in_array($tabReq, $tabKeys, true) ? $tabReq : 'semua';

if (is_post()) {
    csrf_check();
    $bid  = (int) post('id');
    $aksi = (string) post('aksi');
    $alasan = trim((string) post('alasan'));

    $s = $pdo->prepare('SELECT b.*, k.nama AS kost_nama FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE b.id = ? AND k.owner_id = ?');
    $s->execute([$bid, $u['id']]);
    $b = $s->fetch();

    if (!$b) {
        flash('err', 'Booking tidak ditemukan atau bukan untuk kost Anda.');
    } elseif ($aksi === 'setuju') {
        if ($b['status'] !== 'pending') {
            flash('err', 'Booking ini sudah diproses sebelumnya.');
        } else {
            $r = set_booking_status($bid, 'menunggu_pembayaran', ['actor_id' => (int) $u['id']]);
            if ($r === true) {
                log_activity($u['nama'] . ' menyetujui booking ' . $b['kode'], 'booking', $bid);
                flash('ok', 'Booking ' . $b['kode'] . ' disetujui. Kuota kamar berkurang 1 dan penyewa diminta membayar dalam ' . payment_hours() . ' jam.');
            } else {
                flash('err', $r);
            }
        }
    } elseif ($aksi === 'tolak') {
        if (!in_array($b['status'], ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
            flash('err', 'Booking dengan status ini tidak dapat ditolak.');
        } else {
            $reason = $alasan !== '' ? $alasan : 'Ditolak oleh pemilik.';
            $r = set_booking_status($bid, 'dibatalkan', ['reason' => $reason, 'actor_id' => (int) $u['id']]);
            if ($r === true) {
                log_activity($u['nama'] . ' menolak booking ' . $b['kode'], 'booking', $bid);
                flash('ok', 'Booking ' . $b['kode'] . ' ditolak. Kuota kamar dikembalikan otomatis.');
            } else {
                flash('err', $r);
            }
        }
    } elseif ($aksi === 'verifikasi' || $aksi === 'lunas_cod') {
        $okStatus = $aksi === 'verifikasi'
            ? in_array($b['status'], ['menunggu_verifikasi'], true)
            : ($b['status'] === 'menunggu_pembayaran' && $b['metode'] === 'cod');
        if (!$okStatus) {
            flash('err', 'Status booking belum memenuhi syarat untuk dikonfirmasi lunas.');
        } elseif ($aksi === 'verifikasi' && $b['metode'] !== 'cod' && (string) $b['bukti'] === '') {
            flash('err', 'Penyewa belum mengunggah bukti pembayaran. Konfirmasi lunas hanya bisa dilakukan setelah bukti tersedia.');
        } else {
            $r = set_booking_status($bid, 'lunas', ['actor_id' => (int) $u['id']]);
            if ($r === true) {
                log_activity($u['nama'] . ' memverifikasi pembayaran booking ' . $b['kode'], 'booking', $bid);
                flash('ok', 'Pembayaran booking ' . $b['kode'] . ' terverifikasi. E-Invoice dapat dicetak oleh penyewa.');
            } else {
                flash('err', $r);
            }
        }
    } elseif ($aksi === 'selesai') {
        if ($b['status'] !== 'lunas') {
            flash('err', 'Hanya booking lunas yang dapat ditandai selesai.');
        } else {
            $r = set_booking_status($bid, 'selesai', ['actor_id' => (int) $u['id']]);
            if ($r === true) {
                log_activity($u['nama'] . ' menandai booking ' . $b['kode'] . ' selesai (check-out)', 'booking', $bid);
                flash('ok', 'Masa sewa ' . $b['kode'] . ' selesai. Kuota kamar bertambah 1 secara otomatis.');
            } else {
                flash('err', $r);
            }
        }
    } else {
        flash('err', 'Aksi tidak valid.');
    }
    redirect('booking-masuk.php?tab=' . urlencode($tab) . '&id=' . $bid);
}

$where = ['k.owner_id = ?'];
$params = [$u['id']];
if ($tab !== 'semua') { $where[] = 'b.status = ?'; $params[] = $tab; }
$s = $pdo->prepare('SELECT b.*, k.nama AS kost_nama, k.area, k.kota, u.nama AS penyewa, u.foto AS penyewa_foto
                    FROM bookings b JOIN kost k ON k.id = b.kost_id LEFT JOIN users u ON u.id = b.user_id
                    WHERE ' . implode(' AND ', $where) . ' ORDER BY b.created_at DESC, b.id DESC');
$s->execute($params);
$rows = $s->fetchAll();

$counts = ['semua' => 0];
foreach (STATUS_TABS as $k => $v) { if ($k !== 'semua') { $counts[$k] = 0; } }
$s = $pdo->prepare('SELECT b.status, COUNT(*) AS c FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE k.owner_id = ? GROUP BY b.status');
$s->execute([$u['id']]);
foreach ($s->fetchAll() as $r) {
    $counts['semua'] += (int) $r['c'];
    if (isset($counts[$r['status']])) { $counts[$r['status']] = (int) $r['c']; }
}

$detail = null;
$detailId = (int) get('id');
if ($detailId) {
    $s = $pdo->prepare('SELECT b.*, k.nama AS kost_nama, k.area, k.kota, k.alamat, k.warna,
                               u.nama AS penyewa, u.email AS penyewa_email, u.telepon AS penyewa_telepon, u.foto AS penyewa_foto
                        FROM bookings b JOIN kost k ON k.id = b.kost_id LEFT JOIN users u ON u.id = b.user_id
                        WHERE b.id = ? AND k.owner_id = ?');
    $s->execute([$detailId, $u['id']]);
    $detail = $s->fetch() ?: null;
}

$pageTitle = 'Booking Masuk';
$pageHeading = 'Booking Masuk';
$pageSub = 'Kelola persetujuan, pembayaran, dan check-out penyewa';
$active = 'booking-masuk.php';
include __DIR__ . '/dash-header.php';
?>
<?php if ($detail): ?>
<?php
$pay = payment_info($detail['metode']);
$tenantWa = wa_link($detail['telepon'] ?: $detail['penyewa_telepon'], 'Halo ' . ($detail['penyewa'] ?: $detail['nama']) . ', saya pemilik ' . $detail['kost_nama'] . ' di Kost.In. Mari koordinasi check-in booking ' . $detail['kode'] . '.');
$canVerify = $detail['metode'] === 'cod' ? ($detail['status'] === 'menunggu_pembayaran') : ($detail['status'] === 'menunggu_verifikasi' && (string) $detail['bukti'] !== '');
?>
<div class="panel booking-detail">
  <div class="panel-head">
    <div><h2>Detail Booking <?= e($detail['kode']) ?></h2><p class="muted small">Dibuat <?= e(tgl_id($detail['created_at'], false)) ?> <?= e(date('H:i', strtotime($detail['created_at']))) ?> WIB</p></div>
    <a class="link small" href="<?= e(url('booking-masuk.php?tab=' . $tab)) ?>">Tutup</a>
  </div>

  <div class="booking-detail-grid">
    <div>
      <div class="detail-info">
        <span>Penyewa</span><b><?= e($detail['penyewa'] ?: $detail['nama']) ?> &middot; <?= e($detail['telepon']) ?></b>
        <span>Kost</span><b><?= e($detail['kost_nama']) ?> - <?= e($detail['area']) ?>, <?= e($detail['kota']) ?></b>
        <span>Check-in</span><b><?= e(tgl_id($detail['tgl_checkin'])) ?> (<?= (int) $detail['durasi'] ?> bulan)</b>
        <span>Metode</span><b><?= e(METODE[$detail['metode']] ?? $detail['metode']) ?></b>
        <span>Total</span><b class="text-primary"><?= rp($detail['total']) ?></b>
        <span>Status</span><b><?= status_badge($detail['status']) ?></b>
        <?php if ($detail['catatan'] !== ''): ?><span>Catatan penyewa</span><b><?= e($detail['catatan']) ?></b><?php endif; ?>
        <?php if ($detail['confirmed_at']): ?><span>Dikonfirmasi</span><b><?= e(tgl_id($detail['confirmed_at'], false)) ?> <?= e(date('H:i', strtotime($detail['confirmed_at']))) ?></b><?php endif; ?>
        <?php if ($detail['paid_at']): ?><span>Dibayar</span><b><?= e(tgl_id($detail['paid_at'], false)) ?> <?= e(date('H:i', strtotime($detail['paid_at']))) ?></b><?php endif; ?>
        <?php if ($detail['status'] === 'menunggu_pembayaran' && $detail['payment_due']): ?><span>Batas bayar</span><b class="text-danger"><?= e(tgl_id($detail['payment_due'], false)) ?> <?= e(date('H:i', strtotime($detail['payment_due']))) ?> (<?= e(sisa_waktu($detail['payment_due'])) ?>)</b><?php endif; ?>
        <?php if ($detail['cancel_reason'] !== ''): ?><span>Alasan batal</span><b><?= e($detail['cancel_reason']) ?></b><?php endif; ?>
      </div>

      <?php if ($detail['status'] === 'pending'): ?>
      <div class="action-panel">
        <h4>Periksa ketersediaan kamar</h4>
        <p class="muted small">Setelah disetujui, kuota kamar otomatis berkurang 1 dan penyewa mendapat instruksi pembayaran.</p>
        <div class="detail-actions">
          <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" />
            <input type="hidden" name="tab" value="<?= e($tab) ?>" />
            <button type="submit" name="aksi" value="setuju" class="btn btn-success btn-sm">Setujui &amp; Minta Pembayaran</button>
          </form>
          <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="reject-form"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" />
            <input type="hidden" name="tab" value="<?= e($tab) ?>" />
            <input type="text" name="alasan" placeholder="Alasan penolakan (opsional)" maxlength="255" />
            <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm">Tolak Booking</button>
          </form>
        </div>
      </div>

      <?php elseif ($detail['status'] === 'menunggu_pembayaran'): ?>
      <div class="action-panel">
        <h4>Menunggu pembayaran penyewa</h4>
        <?php if ($detail['metode'] === 'cod'): ?>
        <p class="muted small">Metode COD: konfirmasi lunas setelah uang tunai diterima saat check-in.</p>
        <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="inline-form"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
          <button type="submit" name="aksi" value="lunas_cod" class="btn btn-success btn-sm">Konfirmasi Lunas (COD)</button>
        </form>
        <?php elseif ($detail['bukti'] === ''): ?>
        <div class="info-box">Penyewa belum mengunggah bukti transfer. Tombol konfirmasi lunas akan aktif setelah bukti tersedia.</div>
        <button type="button" class="btn btn-disabled btn-sm" disabled="disabled">Menunggu Bukti Pembayaran</button>
        <?php else: ?>
        <a class="link small" href="<?= e(url('uploads/' . $detail['bukti'])) ?>" target="_blank" rel="noopener">Lihat bukti pembayaran &rarr;</a>
        <?php endif; ?>
        <div class="detail-actions">
          <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="reject-form"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
            <input type="text" name="alasan" placeholder="Alasan pembatalan (opsional)" maxlength="255" />
            <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm">Batalkan Booking</button>
          </form>
        </div>
      </div>

      <?php elseif ($detail['status'] === 'menunggu_verifikasi'): ?>
      <div class="action-panel">
        <h4>Bukti pembayaran menunggu verifikasi</h4>
        <p class="muted small">Periksa bukti transfer sebelum menekan konfirmasi lunas. Setelah lunas, penyewa dapat mengunduh E-Invoice.</p>
        <?php if ($detail['bukti'] !== ''): ?>
        <a class="proof-preview" href="<?= e(url('uploads/' . $detail['bukti'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url('uploads/' . $detail['bukti'])) ?>" alt="Bukti pembayaran" /></a>
        <?php endif; ?>
        <div class="detail-actions">
          <?php if ($canVerify): ?>
          <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
            <button type="submit" name="aksi" value="verifikasi" class="btn btn-success btn-sm">Konfirmasi Lunas</button>
          </form>
          <?php endif; ?>
          <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="reject-form"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
            <input type="text" name="alasan" placeholder="Alasan penolakan bukti" maxlength="255" />
            <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm">Tolak</button>
          </form>
        </div>
      </div>

      <?php elseif (in_array($detail['status'], ['lunas', 'selesai'], true)): ?>
      <div class="action-panel success-panel">
        <h4><?= $detail['status'] === 'selesai' ? 'Masa sewa telah selesai' : 'Pembayaran lunas &amp; booking aktif' ?></h4>
        <p class="muted small"><?= $detail['status'] === 'selesai' ? 'Kuota kamar sudah dikembalikan ke listing Anda.' : 'Gunakan tombol berikut untuk koordinasi check-in dan arsip transaksi.' ?></p>
        <div class="detail-actions">
          <?php if ($tenantWa !== ''): ?><a class="btn btn-success btn-sm" href="<?= e($tenantWa) ?>" target="_blank" rel="noopener">&#128172; Hubungi Penyewa</a><?php endif; ?>
          <a class="btn btn-soft btn-sm" href="<?= e(url('invoice.php?kode=' . urlencode($detail['kode']) . '&print=1')) ?>" target="_blank" rel="noopener">Cetak / Unduh Kwitansi</a>
          <?php if ($detail['status'] === 'lunas'): ?>
          <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="inline-form" onsubmit="return confirm('Tandai masa sewa selesai? Kuota kamar akan bertambah 1.')"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
            <button type="submit" name="aksi" value="selesai" class="btn btn-outline btn-sm">Tandai Check-out / Selesai</button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <?php else: ?>
      <div class="action-panel">
        <h4>Booking ditolak / dibatalkan</h4>
        <p class="muted small"><?= e($detail['cancel_reason'] ?: 'Booking ini sudah tidak aktif.') ?> Kuota kamar sudah dikembalikan otomatis.</p>
      </div>
      <?php endif; ?>
    </div>

    <div class="booking-detail-side">
      <div class="panel soft-panel">
        <h4>Detail pembayaran</h4>
        <p class="muted small"><?= e($pay['judul']) ?></p>
        <?php foreach ($pay['baris'] as $row): ?>
        <div class="summary-row"><span><?= e($row[0]) ?></span><b><?= e($row[1]) ?></b></div>
        <?php endforeach; ?>
        <div class="summary-row total"><span>Total</span><span><?= rp($detail['total']) ?></span></div>
        <p class="muted small"><?= e($pay['catatan']) ?></p>
        <?php if ($detail['bukti'] !== ''): ?><a class="btn btn-soft btn-sm btn-block" href="<?= e(url('uploads/' . $detail['bukti'])) ?>" target="_blank" rel="noopener">Lihat Bukti Bayar</a><?php endif; ?>
      </div>
      <div class="panel soft-panel">
        <h4>Kontak penyewa</h4>
        <div class="table-user"><?= avatar_html(['nama' => $detail['penyewa'] ?: $detail['nama'], 'foto' => $detail['penyewa_foto']], 'av av-md') ?><span><b><?= e($detail['penyewa'] ?: $detail['nama']) ?></b><small><?= e($detail['penyewa_email'] ?: '-') ?></small></span></div>
        <div class="meta-row"><span>Telepon</span><b><?= e($detail['telepon']) ?></b></div>
        <?php if ($tenantWa !== ''): ?><a class="btn btn-success btn-block btn-sm" href="<?= e($tenantWa) ?>" target="_blank" rel="noopener">WhatsApp Penyewa</a><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="tabs-row booking-tabs">
  <?php foreach (STATUS_TABS as $key => $label): ?>
  <a class="tab <?= $tab === $key ? 'active' : '' ?>" href="<?= e(url('booking-masuk.php?tab=' . $key)) ?>"><?= e($label) ?> (<?= (int) ($counts[$key] ?? 0) ?>)</a>
  <?php endforeach; ?>
</div>

<div class="panel table-panel">
  <?php if (!$rows): ?>
  <div class="empty-state"><div class="empty-icon">&#128197;</div><h3>Belum ada booking</h3><p class="muted">Booking dari penyewa akan muncul di sini.</p></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Penyewa</th><th>Kost</th><th>Check-in</th><th>Metode</th><th>Bukti</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $b): ?>
        <tr>
          <td><div class="table-user"><?= avatar_html(['nama' => $b['penyewa'] ?: $b['nama'], 'foto' => $b['penyewa_foto']], 'av av-sm') ?><span><b><?= e($b['penyewa'] ?: $b['nama']) ?></b><small><?= e($b['telepon']) ?></small></span></div></td>
          <td><?= e($b['kost_nama']) ?><div class="muted small"><?= e($b['area']) ?></div></td>
          <td><?= e(tgl_id($b['tgl_checkin'])) ?><div class="muted small"><?= (int) $b['durasi'] ?> bulan</div></td>
          <td><?= e(METODE[$b['metode']] ?? $b['metode']) ?></td>
          <td><?= $b['bukti'] !== '' ? '<a class="link small" href="' . e(url('uploads/' . $b['bukti'])) . '" target="_blank" rel="noopener">Lihat</a>' : '<span class="muted small">Belum ada</span>' ?></td>
          <td><b class="text-primary"><?= rp($b['total']) ?></b></td>
          <td><?= status_badge($b['status']) ?></td>
          <td class="nowrap">
            <a class="btn btn-soft btn-xs" href="<?= e(url('booking-masuk.php?tab=' . $tab . '&id=' . (int) $b['id'])) ?>">Detail</a>
            <?php if ($b['status'] === 'pending'): ?>
            <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
              <button type="submit" name="aksi" value="setuju" class="btn btn-success btn-xs">Setujui</button>
            </form>
            <?php elseif ($b['status'] === 'menunggu_verifikasi'): ?>
            <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
              <button type="submit" name="aksi" value="verifikasi" class="btn btn-success btn-xs"<?= $b['metode'] !== 'cod' && $b['bukti'] === '' ? ' disabled="disabled"' : '' ?>>Verifikasi</button>
            </form>
            <?php elseif ($b['status'] === 'menunggu_pembayaran' && $b['metode'] === 'cod'): ?>
            <form method="post" action="<?= e(url('booking-masuk.php')) ?>" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>" /><input type="hidden" name="tab" value="<?= e($tab) ?>" />
              <button type="submit" name="aksi" value="lunas_cod" class="btn btn-success btn-xs">Lunas</button>
            </form>
            <?php elseif ($b['status'] === 'lunas'): ?>
            <a class="btn btn-outline btn-xs" href="<?= e(url('invoice.php?kode=' . urlencode($b['kode']) . '&print=1')) ?>" target="_blank" rel="noopener">Kwitansi</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
