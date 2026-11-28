<?php
require __DIR__ . '/functions.php';
require_admin();
$pdo = db();

$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('pencari','pemilik')")->fetchColumn();
$totalKost  = (int) $pdo->query('SELECT COUNT(*) FROM kost')->fetchColumn();
$bookingsMonth = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();
$paidTotal  = (int) $pdo->query("SELECT COALESCE(SUM(total),0) FROM bookings WHERE status IN ('lunas','selesai')")->fetchColumn();

$newUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('pencari','pemilik') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$newKost  = (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$lastMonthBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m')")->fetchColumn();
$bookGrowth = $lastMonthBookings > 0 ? (int) round((($bookingsMonth - $lastMonthBookings) / $lastMonthBookings) * 100) : ($bookingsMonth > 0 ? 100 : 0);
$paidMonth = (int) $pdo->query("SELECT COALESCE(SUM(total),0) FROM bookings WHERE status IN ('lunas','selesai') AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();
$paidPrev  = (int) $pdo->query("SELECT COALESCE(SUM(total),0) FROM bookings WHERE status IN ('lunas','selesai') AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m')")->fetchColumn();
$revGrowth = $paidPrev > 0 ? (int) round((($paidMonth - $paidPrev) / $paidPrev) * 100) : ($paidMonth > 0 ? 100 : 0);

$months = last_months(6);
$counts = [];
foreach ($pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS c FROM bookings WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m") as $r) {
    $counts[$r['m']] = (int) $r['c'];
}
$chart = [];
foreach ($months as $m) { $chart[] = ['label' => $m['label'], 'value' => $counts[$m['key']] ?? 0]; }
$maxBar = 1;
foreach ($chart as $c) { if ($c['value'] > $maxBar) { $maxBar = $c['value']; } }

$pendingKost = (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status = 'menunggu'")->fetchColumn();
$reportedReviews = (int) $pdo->query('SELECT COUNT(*) FROM reviews WHERE reported = 1')->fetchColumn();
$newOwners = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pemilik' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();

$activities = $pdo->query('SELECT a.*, u.nama FROM activities a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC, a.id DESC LIMIT 6')->fetchAll();

$pageTitle = 'Dashboard Admin';
$pageHeading = 'Dashboard Admin';
$pageSub = 'Pantauan seluruh platform Kost.In';
$active = 'admin.php';
include __DIR__ . '/dash-header.php';
?>
<div class="stat-grid four">
  <div class="stat-card">
    <span>Total pengguna</span>
    <b><?= number_format($totalUsers, 0, ',', '.') ?></b>
    <small class="delta up">+<?= $newUsers ?> minggu ini</small>
  </div>
  <div class="stat-card">
    <span>Total kost</span>
    <b><?= number_format($totalKost, 0, ',', '.') ?></b>
    <small class="delta up">+<?= $newKost ?> minggu ini</small>
  </div>
  <div class="stat-card">
    <span>Booking bulan ini</span>
    <b><?= number_format($bookingsMonth, 0, ',', '.') ?></b>
    <small class="delta <?= $bookGrowth >= 0 ? 'up' : 'down' ?>"><?= $bookGrowth >= 0 ? '+' : '' ?><?= $bookGrowth ?>%</small>
  </div>
  <div class="stat-card">
    <span>Transaksi lunas</span>
    <b><?= rp_ringkas($paidTotal) ?></b>
    <small class="delta <?= $revGrowth >= 0 ? 'up' : 'down' ?>"><?= $revGrowth >= 0 ? '+' : '' ?><?= $revGrowth ?>% bulan ini</small>
  </div>
</div>

<div class="dash-grid main-side">
  <div class="panel chart-panel">
    <div class="panel-head"><div><h2>Booking per bulan</h2><p class="muted small">Jumlah booking masuk dalam 6 bulan terakhir</p></div></div>
    <div class="bar-chart">
      <?php foreach ($chart as $i => $c): $h = max(8, (int) round(($c['value'] / $maxBar) * 210)); ?>
      <div class="bar-col">
        <div class="bar-track"><span class="bar<?= $i === count($chart) - 1 ? ' active' : '' ?>" style="height:<?= $h ?>px"><em><?= $c['value'] ?></em></span></div>
        <small><?= e($c['label']) ?></small>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Perlu tindakan</h2></div>
    <div class="action-list">
      <a class="action-item" href="<?= e(url('admin-verifikasi.php')) ?>"><b><?= $pendingKost ?> kost menunggu verifikasi</b><span>Verifikasi sekarang</span></a>
      <a class="action-item" href="<?= e(url('admin-ulasan.php')) ?>"><b><?= $reportedReviews ?> ulasan dilaporkan</b><span>Tinjau ulasan</span></a>
      <a class="action-item" href="<?= e(url('admin-pengguna.php?role=pemilik')) ?>"><b><?= $newOwners ?> pengguna baru pemilik</b><span>Periksa data</span></a>
    </div>
  </div>
</div>

<div class="panel activity-panel">
  <div class="panel-head"><h2>Aktivitas terbaru</h2><a class="link small" href="<?= e(url('admin-pengguna.php')) ?>">Lihat pengguna</a></div>
  <div class="activity-list">
    <?php if (!$activities): ?><p class="muted">Belum ada aktivitas.</p><?php endif; ?>
    <?php foreach ($activities as $a): ?>
    <div class="activity-item">
      <span class="activity-dot"></span>
      <span class="activity-text"><?= e($a['aksi']) ?></span>
      <span class="activity-time"><?= e(time_ago($a['created_at'])) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
