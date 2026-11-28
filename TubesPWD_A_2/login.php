<?php
require __DIR__ . '/functions.php';
$next = safe_next(get('next') !== '' ? get('next') : post('next'));
if (current_user()) { redirect($next ?: 'index.php'); }

$as = get('as');
$email = '';
$pwDemo = '';
if ($as === 'admin') { $email = 'admin@kostin.id'; $pwDemo = 'password'; }
if ($as === 'pemilik') { $email = 'sari@email.com'; $pwDemo = 'password'; }
if ($as === 'pencari') { $email = 'diptuy@email.com'; $pwDemo = 'password'; }

if (is_post()) {
    csrf_check();
    $email = trim((string) post('email'));
    $pw    = (string) post('pw');
    $s = db()->prepare('SELECT id, password, role, status FROM users WHERE email = ? OR username = ? LIMIT 1');
    $s->execute([$email, $email]);
    $row = $s->fetch();
    if ($row && $row['status'] === 'aktif' && password_verify($pw, $row['password'])) {
        login_user($row['id'], !empty($_POST['remember']));
        flash('ok', 'Selamat datang kembali!');
        if ($next) { redirect($next); }
        if ($row['role'] === 'admin') { redirect('admin.php'); }
        if ($row['role'] === 'pemilik') { redirect('pemilik.php'); }
        redirect('index.php');
    }
    usleep(300000);
    flash('err', 'Email/username atau password salah, atau akun sedang nonaktif.');
}

$pageTitle = 'Masuk - Kost.In';
$active    = '';
$hideFooter = true;
$bodyClass = 'auth-body';
include __DIR__ . '/header.php';
?>
<div class="auth-split">
  <div class="auth-left">
    <div class="auth-left-inner">
      <div class="auth-brand">Kost<span>.In</span></div>
      <h2>Temukan Kost Nyaman,<br />Mulai Cerita Barumu.</h2>
      <div class="auth-illustration"><img src="uploads/kost/KOST.jpeg" alt="Ilustrasi Kost.In" /></div>
    </div>
    <span class="auth-orb"></span>
  </div>
  <div class="auth-right">
    <div class="auth-card panel">
      <h1>Masuk ke Kost.In</h1>
      <p class="muted">Gunakan email atau username yang terdaftar.</p>
      <form method="post" action="<?= e(url('login.php' . ($next ? '?next=' . urlencode($next) : ''))) ?>" class="auth-form"><?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>" />
        <div class="field"><label for="email">Email atau username</label><input type="text" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com" required="required" autocomplete="username" /></div>
        <div class="field"><label for="pw">Password</label><input type="password" id="pw" name="pw" value="<?= e($pwDemo) ?>" placeholder="Password Anda" required="required" autocomplete="current-password" /></div>
        <div class="auth-row">
          <label class="check-label"><input type="checkbox" name="remember" value="1" /> Remember Me</label>
          <a class="link" href="<?= e(url('lupa.php')) ?>">Lupa Password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Login</button>
        <p class="center muted">Belum punya akun? <a class="link" href="<?= e(url('daftar.php' . ($next ? '?next=' . urlencode($next) : ''))) ?>">Daftar</a></p>
      </form>
      <div class="auth-demo">
        <b>Masuk sebagai?</b>
        <div class="auth-demo-btns">
          <a class="btn btn-outline btn-sm" href="<?= e(url('login.php?as=admin')) ?>">Admin</a>
          <a class="btn btn-outline btn-sm" href="<?= e(url('login.php?as=pemilik')) ?>">Pemilik</a>
          <a class="btn btn-outline btn-sm" href="<?= e(url('login.php?as=pencari')) ?>">Pencari</a>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
