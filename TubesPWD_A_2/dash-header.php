<?php
if (!defined('KOSTIN')) { http_response_code(403); exit('Forbidden'); }
require_staff();
$u          = current_user();
$role       = $u['role'];
$siteName   = setting('site_name', APP_NAME);
$pageTitle  = isset($pageTitle) ? $pageTitle : $siteName;
$active     = isset($active) ? $active : '';
$pageHeading = isset($pageHeading) ? $pageHeading : $pageTitle;
$pageSub    = isset($pageSub) ? $pageSub : '';
$notif      = notif_count($u);
$notifUrl   = 'notifikasi.php';

if ($role === 'admin') {
    $navItems = [
        ['admin.php', 'dashboard', 'Dashboard'],
        ['admin-verifikasi.php', 'verify', 'Verifikasi Kost'],
        ['admin-booking.php', 'calendar', 'Data Booking'],
        ['notifikasi.php', 'bell', 'Notifikasi'],
        ['admin-pengguna.php', 'users', 'Kelola Pengguna'],
        ['admin-ulasan.php', 'star', 'Review Ulasan'],
        ['admin-pengaturan.php', 'settings', 'Pengaturan'],
    ];
} else {
    $navItems = [
        ['pemilik.php', 'dashboard', 'Dashboard'],
        ['kost-saya.php', 'home', 'Kost Saya'],
        ['booking-masuk.php', 'calendar', 'Booking Masuk'],
        ['ulasan.php', 'star', 'Ulasan'],
        ['notifikasi.php', 'bell', 'Notifikasi'],
        ['profil.php', 'user', 'Profil'],
    ];
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="csrf" content="<?= e(csrf_token()) ?>" />
<title><?= e($pageTitle) ?> - <?= e($siteName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
<link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&amp;display=swap" />
<link rel="stylesheet" type="text/css" href="<?= e(url('css/style.css')) ?>" />
</head>
<body class="dash-body" data-base="<?= e(BASE_URL) ?>">
<div class="dash">
  <div class="side">
    <div class="side-brand">
      <a class="logo" href="<?= e(url('index.php')) ?>">Kost<span>.In</span></a>
      <span class="role-pill"><?= e(ROLE[$role]) ?></span>
    </div>
    <div class="side-nav">
      <?php foreach ($navItems as $it): ?>
      <a href="<?= e(url($it[0])) ?>" class="<?= $active === $it[0] ? 'active' : '' ?>"><?= svg_icon($it[1]) ?><span><?= e($it[2]) ?></span></a>
      <?php endforeach; ?>
    </div>
    <a class="side-user" href="<?= e(url('profil.php')) ?>">
      <?= avatar_html($u, 'av av-md') ?>
      <span class="side-user-text"><b><?= e($u['nama']) ?></b><small><?= e(ROLE[$role]) ?></small></span>
    </a>
    <form method="post" action="<?= e(url('logout.php')) ?>" class="side-logout" onsubmit="return confirm('Apakah Anda yakin ingin keluar dari akun?');"><?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm btn-block">Logout</button></form>
  </div>

  <div class="main">
    <div class="dash-top">
      <div class="dash-title">
        <h1><?= e($pageHeading) ?></h1>
        <?php if ($pageSub !== ''): ?><p><?= e($pageSub) ?></p><?php endif; ?>
      </div>
      <div class="dash-actions">
        <a class="icon-btn" href="<?= e(url($notifUrl)) ?>" title="Notifikasi"><?= svg_icon('bell', 20) ?><?php if ($notif > 0): ?><span class="notif-dot"></span><?php endif; ?></a>
        <a class="dash-avatar" href="<?= e(url('profil.php')) ?>" title="Profil"><?= avatar_html($u, 'av av-md') ?></a>
      </div>
    </div>
    <?php flash_show(); ?>
