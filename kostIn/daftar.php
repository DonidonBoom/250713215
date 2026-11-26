<?php
require 'koneksi.php';

$error   = '';
$nama    = '';
$email   = '';
$telepon = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama    = isset($_POST['nama'])    ? trim($_POST['nama'])    : '';
    $email   = isset($_POST['email'])   ? trim($_POST['email'])   : '';
    $telepon = isset($_POST['telepon']) ? trim($_POST['telepon']) : '';
    $pw      = isset($_POST['pw'])      ? $_POST['pw']            : '';
    $pw2     = isset($_POST['pw2'])     ? $_POST['pw2']           : '';

    if ($nama == '' || $email == '' || $telepon == '' || $pw == '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($pw) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($pw != $pw2) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif (q('SELECT 1 FROM users WHERE email = ?', array($email))->fetch()) {
        $error = 'Email sudah terdaftar. Silakan login.';
    } else {
        // Password TIDAK disimpan apa adanya, tapi di-hash dulu
        q('INSERT INTO users (nama, email, telepon, password) VALUES (?, ?, ?, ?)',
          array($nama, $email, $telepon, password_hash($pw, PASSWORD_DEFAULT)));
        header('Location: login.php?baru=1');
        exit;
    }
}

$judul = 'Daftar';
$aktif = 'profil';
include 'header.php';
?>
<div class="in"><div class="box cen">
  <h2>Buat Akun Kostly</h2>
<?php if ($error) { ?>
  <div class="alert"><?= e($error) ?></div>
<?php } ?>
  <form action="daftar.php" method="post" class="fm">
    <div><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($nama) ?>" /></div>
    <div><label for="email">Email</label><input type="text" id="email" name="email" value="<?= e($email) ?>" /></div>
    <div><label for="tel">Nomor telepon</label><input type="text" id="tel" name="telepon" value="<?= e($telepon) ?>" /></div>
    <div><label for="pw">Password</label><input type="password" id="pw" name="pw" /></div>
    <div><label for="pw2">Konfirmasi password</label><input type="password" id="pw2" name="pw2" /></div>
    <button type="submit" class="btn w">Buat Akun</button>
    <p class="mut ctr">Sudah punya akun? <a href="login.php">Login</a></p>
  </form>
</div></div>
<?php include 'footer.php'; ?>
