<?php
require 'koneksi.php';

$error = '';
$email = '';
$next  = isset($_POST['next']) ? (string)$_POST['next'] : ambil_get('next');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $pw    = isset($_POST['pw']) ? $_POST['pw'] : '';

    $u = q('SELECT * FROM users WHERE email = ?', array($email))->fetch();

    // password_verify membandingkan password dengan hash di database
    if ($u && password_verify($pw, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = array('id' => (int)$u['id'], 'nama' => $u['nama'], 'telepon' => $u['telepon']);

        // Kembali ke halaman tujuan semula (hanya file .php di folder yang sama)
        $aman = preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9=&_%.-]*)?$/', $next);
        header('Location: ' . ($aman ? $next : 'index.php'));
        exit;
    }
    $error = 'Email atau password salah.';
}

$judul = 'Login';
$aktif = 'profil';
include 'header.php';
?>
<div class="in"><div class="box cen">
  <h2>Masuk ke Kostly</h2>
<?php if (isset($_GET['baru'])) { ?>
  <div class="alert ok">Akun berhasil dibuat. Silakan login.</div>
<?php } ?>
<?php if ($error) { ?>
  <div class="alert"><?= e($error) ?></div>
<?php } ?>
  <form action="login.php" method="post" class="fm">
    <input type="hidden" name="next" value="<?= e($next) ?>" />
    <div><label for="email">Email</label><input type="text" id="email" name="email" value="<?= e($email) ?>" /></div>
    <div><label for="pw">Password</label><input type="password" id="pw" name="pw" /></div>
    <button type="submit" class="btn w">Login</button>
    <p class="mut ctr">Belum punya akun? <a href="daftar.php">Daftar</a></p>
  </form>
</div></div>
<?php include 'footer.php'; ?>
