<?php
// header.php -> bagian atas semua halaman (navbar)
// Setiap halaman mengisi $judul dan $aktif sebelum include file ini.
$judul = isset($judul) ? $judul : 'KostIn';
$aktif = isset($aktif) ? $aktif : '';
$user  = isset($_SESSION['user']) ? $_SESSION['user'] : null;

function on($nama) {
    global $aktif;
    return $aktif == $nama ? ' class="on"' : '';
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="id" lang="id">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= e($judul) ?> - KostIn</title>
<link rel="stylesheet" type="text/css" href="style.css" />
</head>
<body>
<div class="nav"><div class="in">
  <a class="logo" href="index.php">Kost<b>In</b></a>
  <div class="links">
    <a href="index.php"<?= on('home') ?>>Home</a>
    <a href="cari.php"<?= on('cari') ?>>Cari Kost</a>
    <a href="favorit.php"<?= on('favorit') ?>>Favorit</a>
    <a href="pesanan.php"<?= on('pesanan') ?>>Pesanan</a>
    <a href="index.php#tentang">Tentang Kami</a>
  </div>
  <div class="auth">
<?php if ($user) { ?>
    <span class="mut">Halo, <?= e($user['nama']) ?></span>
    <a class="btn o sm" href="logout.php">Logout</a>
<?php } else { ?>
    <a class="btn o sm" href="login.php">Login</a>
    <a class="btn sm" href="daftar.php">Daftar</a>
<?php } ?>
  </div>
  <a class="prof" href="<?= $user ? 'pesanan.php' : 'login.php' ?>">Profil</a>
</div></div>
