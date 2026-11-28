<?php
require __DIR__ . '/functions.php';
require_login('notifikasi.php');
$u = current_user();
$rows = notifications_for((int) $u['id'], 50);
mark_notifications_read((int) $u['id']);

$task = ['a' => 0, 'b' => 0, 'c' => 0];
if ($u['role'] === 'admin') {
    $task['a'] = (int) db()->query("SELECT COUNT(*) FROM kost WHERE status='menunggu'")->fetchColumn();
    $task['b'] = (int) db()->query('SELECT COUNT(*) FROM reviews WHERE reported=1')->fetchColumn();
    $task['c'] = (int) db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
} elseif ($u['role'] === 'pemilik') {
    $s = db()->prepare("SELECT COUNT(*) FROM bookings b JOIN kost k ON k.id=b.kost_id WHERE k.owner_id=? AND b.status='pending'"); $s->execute([$u['id']]); $task['a'] = (int) $s->fetchColumn();
    $s = db()->prepare("SELECT COUNT(*) FROM bookings b JOIN kost k ON k.id=b.kost_id WHERE k.owner_id=? AND b.status='menunggu_verifikasi'"); $s->execute([$u['id']]); $task['b'] = (int) $s->fetchColumn();
    $s = db()->prepare("SELECT COUNT(*) FROM kost WHERE owner_id=? AND status='aktif'"); $s->execute([$u['id']]); $task['c'] = (int) $s->fetchColumn();
}

$isStaff = in_array($u['role'], ['admin', 'pemilik'], true);
$pageTitle = 'Notifikasi - Kost.In';
$active = 'notifikasi.php';
if ($isStaff) {
    $pageHeading = 'Notifikasi';
    $pageSub = 'Pemberitahuan dan tugas terbaru untuk Anda';
    include __DIR__ . '/dash-header.php';
} else {
    $active = 'profil';
    include __DIR__ . '/header.php';
}
?>
<div class="<?= $isStaff ? '' : 'container section' ?>">
  <?php if (!$isStaff): ?><div class="page-heading"><h1>Notifikasi</h1><p class="muted">Pembaruan status booking dan aktivitas akun Anda.</p></div><?php endif; ?>

  <?php if ($isStaff): ?>
  <div class="stat-mini-grid three">
    <?php if ($u['role'] === 'admin'): ?>
    <a class="stat-mini" href="<?= e(url('admin-verifikasi.php')) ?>"><span>Kost menunggu verifikasi</span><b><?= (int) $task['a'] ?></b></a>
    <a class="stat-mini" href="<?= e(url('admin-ulasan.php')) ?>"><span>Ulasan dilaporkan</span><b><?= (int) $task['b'] ?></b></a>
    <a class="stat-mini" href="<?= e(url('admin-booking.php')) ?>"><span>Total booking</span><b><?= (int) $task['c'] ?></b></a>
    <?php else: ?>
    <a class="stat-mini" href="<?= e(url('booking-masuk.php?tab=pending')) ?>"><span>Booking menunggu konfirmasi</span><b><?= (int) $task['a'] ?></b></a>
    <a class="stat-mini" href="<?= e(url('booking-masuk.php?tab=menunggu_verifikasi')) ?>"><span>Bukti menunggu verifikasi</span><b><?= (int) $task['b'] ?></b></a>
    <a class="stat-mini" href="<?= e(url('kost-saya.php')) ?>"><span>Kost aktif</span><b><?= (int) $task['c'] ?></b></a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="panel notification-panel">
    <div class="panel-head"><h2>Riwayat Pemberitahuan</h2><span class="muted small"><?= count($rows) ?> notifikasi</span></div>
    <?php if (!$rows): ?>
    <div class="empty-state"><div class="empty-icon">&#128276;</div><h3>Belum ada notifikasi</h3><p class="muted">Pemberitahuan status booking akan muncul di sini.</p></div>
    <?php else: ?>
    <div class="notification-list">
      <?php foreach ($rows as $n): ?>
      <a class="notification-item<?= (int) $n['dibaca'] === 0 ? ' unread' : '' ?>" href="<?= e($n['link'] !== '' ? url($n['link']) : 'javascript:void(0)') ?>">
        <span class="notif-icon">&#128276;</span>
        <span class="notif-body"><b><?= e($n['pesan']) ?></b><small><?= e(time_ago($n['created_at'])) ?></small></span>
        <?php if ((int) $n['dibaca'] === 0): ?><span class="notif-new">Baru</span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/' . ($isStaff ? 'dash-footer.php' : 'footer.php'); ?>
