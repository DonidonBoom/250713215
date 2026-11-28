<?php
if (!defined('KOSTIN')) { http_response_code(403); exit('Forbidden'); }
$u         = current_user();
$siteName  = setting('site_name', APP_NAME);
$pageTitle = isset($pageTitle) ? $pageTitle : $siteName;
$active    = isset($active) ? $active : '';
$bodyClass = isset($bodyClass) ? $bodyClass : '';
$dashUrl   = $u && $u['role'] === 'admin' ? 'admin.php' : ($u && $u['role'] === 'pemilik' ? 'pemilik.php' : 'pesanan.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="csrf" content="<?= e(csrf_token()) ?>" />
<meta name="description" content="Kost.In - cari, bandingkan, dan booking kost nyaman di Indonesia." />
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
<link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&amp;display=swap" />
<link rel="stylesheet" type="text/css" href="<?= e(url('css/style.css')) ?>" />
</head>
<body class="public-body <?= e($bodyClass) ?>" data-page="<?= e($active) ?>" data-base="<?= e(BASE_URL) ?>">
<div class="site-nav">
  <div class="container nav-inner">
    <a class="logo" href="<?= e(url('index.php')) ?>">Kost<span>.In</span></a>
    <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu">&#9776;</button>
    <div class="nav-links" id="navLinks">
      <a href="<?= e(url('index.php')) ?>"<?= on_cls('home', $active) ?>>Home</a>
      <a href="<?= e(url('cari.php')) ?>"<?= on_cls('cari', $active) ?>>Cari Kost</a>
      <a href="<?= e(url('favorit.php')) ?>"<?= on_cls('favorit', $active) ?>>Favorit</a>
      <a href="<?= e(url('tentang.php')) ?>"<?= on_cls('tentang', $active) ?>>Tentang Kami</a>
    </div>
    <div class="nav-auth">
      <?php if ($u): ?>
        <?php $unread = unread_notifications((int) $u['id']); ?>
        <a class="nav-bell" href="<?= e(url('notifikasi.php')) ?>" title="Notifikasi"><span class="bell-glyph">&#128276;</span><?php if ($unread > 0): ?><span class="nav-bell-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></a>
        <a class="btn btn-soft btn-sm nav-dash" href="<?= e(url($dashUrl)) ?>"><?= $u['role'] === 'pencari' ? 'Pesanan' : 'Dashboard' ?></a>
        <a class="nav-avatar" href="<?= e(url('profil.php')) ?>" title="Profil <?= e($u['nama']) ?>"><?= avatar_html($u, 'av av-sm') ?></a>
        <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form" onsubmit="return confirm('Apakah Anda yakin ingin keluar dari akun?');"><?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Logout</button></form>
      <?php else: ?>
        <a class="btn btn-outline btn-sm" href="<?= e(url('login.php')) ?>">Login</a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('daftar.php')) ?>">Daftar</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php flash_show(); ?>
