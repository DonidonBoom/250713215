<?php
require __DIR__ . '/functions.php';
require_admin();
$pdo = db();
$me = current_user();
expire_bookings();

if (is_post()) {
    csrf_check();
    $bid = (int) post('id');
    $aksi = (string) post('aksi');
    $s = $pdo->prepare('SELECT kode, status FROM bookings WHERE id = ?');
    $s->execute([$bid]);
    $b = $s->fetch();
    if (!$b) {
        flash('err', 'Booking tidak ditemukan.');
    } elseif ($aksi === 'batal' && !in_array($b['status'], ['dibatalkan', 'selesai'], true)) {
        $r = set_booking_status($bid, 'dibatalkan', ['reason' => 'Dibatalkan oleh admin Kost.In.', 'actor_id' => (int) $me['id']]);
        if ($r === true) {
            log_activity('Admin membatalkan booking ' . $b['kode'], 'booking', $bid);
            flash('ok', 'Booking ' . $b['kode'] . ' dibatalkan dan kuota kamar dikembalikan.');
        } else {
            flash('err', $r);
        }
    } else {
        flash('err', 'Aksi tidak dapat dilakukan untuk status booking ini.');
    }
    redirect('admin-booking.php' . (get('status') ? '?status=' . urlencode(get('status')) : ''));
}

$status = isset(STATUS[get('status')]) ? get('status') : '';
$q = trim((string) get('q'));
$where = ['1=1'];
$params = [];
if ($status !== '') { $where[] = 'b.status = ?'; $params[] = $status; }
if ($q !== '') {
    $where[] = '(b.kode LIKE ? OR b.nama LIKE ? OR k.nama LIKE ? OR u.nama LIKE ?)';
    $like = '%' . $q . '%';
    for ($i = 0; $i < 4; $i++) { $params[] = $like; }
}
$s = $pdo->prepare('SELECT b.*, k.nama AS kost_nama, k.area, k.kota, u.nama AS penyewa, o.nama AS owner_nama
                    FROM bookings b JOIN kost k ON k.id = b.kost_id
                    LEFT JOIN users u ON u.id = b.user_id
                    LEFT JOIN users o ON o.id = k.owner_id
                    WHERE ' . implode(' AND ', $where) . ' ORDER BY b.created_at DESC, b.id DESC LIMIT 500');
$s->execute($params);
$rows = $s->fetchAll();

$totalBooking = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$totalPaid = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('lunas','selesai')")->fetchColumn();
$revenue = (int) $pdo->query("SELECT COALESCE(SUM(total),0) FROM bookings WHERE status IN ('lunas','selesai')")->fetchColumn();
$activeCount = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','menunggu_pembayaran','menunggu_verifikasi')")->fetchColumn();

$pageTitle = 'Data Booking';
$pageHeading = 'Data Booking';
$pageSub = 'Pantau seluruh transaksi booking di platform';
$active = 'admin-booking.php';
include __DIR__ . '/dash-header.php';
?>
<div class="stat-grid four">
  <div class="stat-card"><span>Total booking</span><b><?= number_format($totalBooking, 0, ',', '.') ?></b><small class="delta up">semua transaksi</small></div>
  <div class="stat-card"><span>Booking lunas</span><b><?= number_format($totalPaid, 0, ',', '.') ?></b><small class="delta up">pembayaran terverifikasi</small></div>
  <div class="stat-card"><span>Pendapatan</span><b><?= rp_ringkas($revenue) ?></b><small class="delta up">akumulasi lunas</small></div>
  <div class="stat-card"><span>Sedang berjalan</span><b><?= number_format($activeCount, 0, ',', '.') ?></b><small class="delta warn">menunggu proses</small></div>
</div>

<div class="toolbar-row">
  <form class="search-inline" method="get" action="<?= e(url('admin-booking.php')) ?>">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>" /><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kode, penyewa, kost, atau pemilik" />
    <button type="submit" class="btn btn-soft btn-sm">Cari</button>
  </form>
</div>

<div class="tabs-row">
  <a class="tab <?= $status === '' ? 'active' : '' ?>" href="<?= e(url('admin-booking.php')) ?>">Semua</a>
  <?php foreach (STATUS as $key => $label): ?>
  <a class="tab <?= $status === $key ? 'active' : '' ?>" href="<?= e(url('admin-booking.php?status=' . $key)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<div class="panel table-panel">
  <?php if (!$rows): ?>
  <div class="empty-state"><div class="empty-icon">&#128197;</div><h3>Tidak ada booking</h3><p class="muted">Belum ada transaksi yang cocok dengan filter.</p></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kode</th><th>Penyewa</th><th>Kost / Pemilik</th><th>Check-in</th><th>Total</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $b): ?>
        <tr>
          <td><b><?= e($b['kode']) ?></b><div class="muted small"><?= e(tgl_id($b['created_at'])) ?></div></td>
          <td><b><?= e($b['penyewa'] ?: $b['nama']) ?></b><div class="muted small"><?= e($b['telepon']) ?></div></td>
          <td><?= e($b['kost_nama']) ?><div class="muted small"><?= e($b['owner_nama'] ?: '-') ?> &middot; <?= e($b['area']) ?></div></td>
          <td><?= e(tgl_id($b['tgl_checkin'])) ?><div class="muted small"><?= (int) $b['durasi'] ?> bulan</div></td>
          <td><b class="text-primary"><?= rp($b['total']) ?></b><div class="muted small"><?= e(METODE[$b['metode']] ?? $b['metode']) ?></div></td>
          <td><?= $b['bukti'] !== '' ? '<a class="link small" href="' . e(url('uploads/' . $b['bukti'])) . '" target="_blank" rel="noopener">Lihat</a>' : '<span class="muted small">-</span>' ?></td>
          <td><?= status_badge($b['status']) ?><?php if ($b['cancel_reason'] !== ''): ?><div class="muted small"><?= e($b['cancel_reason']) ?></div><?php endif; ?></td>
          <td class="nowrap">
            <a class="btn btn-soft btn-xs" href="<?= e(url('invoice.php?kode=' . urlencode($b['kode']))) ?>" target="_blank" rel="noopener">Invoice</a>
            <?php if (!in_array($b['status'], ['dibatalkan', 'selesai'], true)): ?>
            <form method="post" action="<?= e(url('admin-booking.php')) ?>" class="inline-form" onsubmit="return confirm('Batalkan booking ini? Kuota kamar akan dikembalikan.')"><?= csrf_field() ?>
              <input type="hidden" name="aksi" value="batal" /><input type="hidden" name="id" value="<?= (int) $b['id'] ?>" />
              <button type="submit" class="btn btn-outline-danger btn-xs">Batalkan</button>
            </form>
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
