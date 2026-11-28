<?php
require __DIR__ . '/functions.php';
require_pemilik();
$pdo = db();
$u = current_user();

$totalKost = (int) $pdo->query('SELECT COUNT(*) FROM kost WHERE owner_id = ' . (int) $u['id'])->fetchColumn();
$pendingKost = (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE owner_id = " . (int) $u['id'] . " AND status = 'menunggu'")->fetchColumn();
$s = $pdo->prepare('SELECT COALESCE(SUM(kamar_tersedia),0) AS tersedia, COALESCE(SUM(kamar_total),0) AS total FROM kost WHERE owner_id = ?');
$s->execute([$u['id']]);
$rooms = $s->fetch();
$newBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE k.owner_id = " . (int) $u['id'] . " AND b.status = 'pending'")->fetchColumn();
$todayBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE k.owner_id = " . (int) $u['id'] . " AND DATE(b.created_at) = CURDATE()")->fetchColumn();
$incomeMonth = (int) $pdo->query("SELECT COALESCE(SUM(b.total),0) FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE k.owner_id = " . (int) $u['id'] . " AND b.status IN ('lunas','selesai') AND DATE_FORMAT(COALESCE(b.paid_at, b.verified_at, b.confirmed_at, b.created_at), '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();
$incomePrev = (int) $pdo->query("SELECT COALESCE(SUM(b.total),0) FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE k.owner_id = " . (int) $u['id'] . " AND b.status IN ('lunas','selesai') AND DATE_FORMAT(COALESCE(b.paid_at, b.verified_at, b.confirmed_at, b.created_at), '%Y-%m') = DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m')")->fetchColumn();
$incomeGrowth = $incomePrev > 0 ? (int) round((($incomeMonth - $incomePrev) / $incomePrev) * 100) : ($incomeMonth > 0 ? 100 : 0);

$months = last_months(6);
$incomeByMonth = [];
$s = $pdo->prepare("SELECT DATE_FORMAT(COALESCE(b.paid_at, b.verified_at, b.confirmed_at, b.created_at), '%Y-%m') AS m, COALESCE(SUM(b.total),0) AS total
                    FROM bookings b JOIN kost k ON k.id = b.kost_id
                    WHERE k.owner_id = ? AND b.status IN ('lunas','selesai') AND COALESCE(b.paid_at, b.verified_at, b.confirmed_at, b.created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                    GROUP BY m");
$s->execute([$u['id']]);
foreach ($s->fetchAll() as $r) { $incomeByMonth[$r['m']] = (int) $r['total']; }
$chart = [];
$maxBar = 1;
foreach ($months as $m) {
    $v = $incomeByMonth[$m['key']] ?? 0;
    if ($v > $maxBar) { $maxBar = $v; }
    $chart[] = ['label' => $m['label'], 'value' => $v];
}

$s = $pdo->prepare("SELECT k.id, k.nama, COALESCE(SUM(CASE WHEN b.status IN ('lunas','selesai') THEN b.total ELSE 0 END),0) AS total
                    FROM kost k LEFT JOIN bookings b ON b.kost_id = k.id
                    WHERE k.owner_id = ? GROUP BY k.id, k.nama ORDER BY total DESC LIMIT 5");
$s->execute([$u['id']]);
$perKost = $s->fetchAll();
$maxKostIncome = 1;
foreach ($perKost as $pk) { if ((int) $pk['total'] > $maxKostIncome) { $maxKostIncome = (int) $pk['total']; } }

$s = $pdo->prepare('SELECT b.*, k.nama AS kost_nama, k.warna, u.nama AS penyewa
                    FROM bookings b JOIN kost k ON k.id = b.kost_id LEFT JOIN users u ON u.id = b.user_id
                    WHERE k.owner_id = ? ORDER BY b.created_at DESC, b.id DESC LIMIT 5');
$s->execute([$u['id']]);
$recent = $s->fetchAll();

$pageTitle = 'Dashboard Pemilik';
$pageHeading = 'Dashboard Pemilik';
$pageSub = 'Ringkasan kost dan booking Anda';
$active = 'pemilik.php';
include __DIR__ . '/dash-header.php';
?>
<div class="stat-grid four">
  <div class="stat-card">
    <span>Total kost</span>
    <b><?= $totalKost ?></b>
    <small class="delta <?= $pendingKost ? 'warn' : 'up' ?>"><?= $pendingKost ?> menunggu verifikasi</small>
  </div>
  <div class="stat-card">
    <span>Kamar tersedia</span>
    <b><?= (int) $rooms['tersedia'] ?> / <?= (int) $rooms['total'] ?></b>
    <small class="delta up">+<?= (int) $rooms['tersedia'] ?> kamar siap disewa</small>
  </div>
  <div class="stat-card">
    <span>Booking baru</span>
    <b><?= $newBookings ?></b>
    <small class="delta up">+<?= $todayBookings ?> hari ini</small>
  </div>
  <div class="stat-card">
    <span>Pendapatan bulan ini</span>
    <b><?= rp_ringkas($incomeMonth) ?></b>
    <small class="delta <?= $incomeGrowth >= 0 ? 'up' : 'down' ?>"><?= $incomeGrowth >= 0 ? '+' : '' ?><?= $incomeGrowth ?>% dari bulan lalu</small>
  </div>
</div>

<div class="dash-grid main-side">
  <div class="panel chart-panel">
    <div class="panel-head"><div><h2>Pendapatan 6 bulan terakhir</h2><p class="muted small">dalam rupiah</p></div></div>
    <div class="bar-chart">
      <?php foreach ($chart as $i => $c): $h = max(8, (int) round(($c['value'] / $maxBar) * 210)); ?>
      <div class="bar-col">
        <div class="bar-track"><span class="bar<?= $i === count($chart) - 1 ? ' active' : '' ?>" style="height:<?= $h ?>px"><em><?= $c['value'] > 0 ? rp_ringkas($c['value']) : '' ?></em></span></div>
        <small><?= e($c['label']) ?></small>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Pendapatan per kost</h2></div>
    <div class="progress-list">
      <?php if (!$perKost): ?><p class="muted">Belum ada data kost.</p><?php endif; ?>
      <?php foreach ($perKost as $pk): $pct = (int) round(((int) $pk['total'] / $maxKostIncome) * 100); ?>
      <div class="progress-item">
        <div class="progress-head"><span><?= e($pk['nama']) ?></span><b><?= $pct ?>%</b></div>
        <div class="progress-bar"><span style="width:<?= max(2, $pct) ?>%"></span></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="panel table-panel">
  <div class="panel-head"><h2>Booking terbaru</h2><a class="btn btn-soft btn-xs" href="<?= e(url('booking-masuk.php')) ?>">Lihat semua</a></div>
  <?php if (!$recent): ?>
  <p class="muted">Belum ada booking masuk.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Penyewa</th><th>Kost</th><th>Masuk</th><th>Metode</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $b): ?>
        <tr>
          <td><div class="table-user"><?= avatar_html(['nama' => $b['penyewa'] ?: $b['nama'], 'foto' => ''], 'av av-sm') ?><span><b><?= e($b['penyewa'] ?: $b['nama']) ?></b></span></div></td>
          <td><?= e($b['kost_nama']) ?></td>
          <td><?= e(tgl_id($b['created_at'])) ?></td>
          <td><?= e(METODE[$b['metode']] ?? $b['metode']) ?></td>
          <td><?= status_badge($b['status']) ?></td>
          <td><a class="link small" href="<?= e(url('booking-masuk.php?id=' . (int) $b['id'])) ?>">Detail</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
