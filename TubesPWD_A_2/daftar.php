<?php
require __DIR__ . '/functions.php';
$next = safe_next(get('next') !== '' ? get('next') : post('next'));
if (current_user()) { redirect($next ?: 'index.php'); }

$f = ['nama' => '', 'username' => '', 'email' => '', 'telepon' => '', 'role' => 'pencari'];
if (is_post()) {
    csrf_check();
    $f['nama']     = trim((string) post('nama'));
    $f['username'] = strtolower(trim((string) post('username')));
    $f['email']    = strtolower(trim((string) post('email')));
    $f['telepon']  = trim((string) post('telepon'));
    $f['role']     = post('role') === 'pemilik' ? 'pemilik' : 'pencari';
    $pw  = (string) post('pw');
    $pw2 = (string) post('pw2');

    $err = [];
    if (mb_strlen($f['nama']) < 2 || mb_strlen($f['nama']) > 100) {
        $err[] = 'Nama harus 2 sampai 100 karakter.';
    }
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $f['username'])) {
        $err[] = 'Username harus 3-30 karakter, hanya huruf kecil, angka, dan garis bawah.';
    }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 150) {
        $err[] = 'Format email tidak valid.';
    }
    if (!preg_match('/^[0-9+\-\s()]{8,25}$/', $f['telepon'])) {
        $err[] = 'Nomor telepon tidak valid.';
    }
    if (strlen($pw) < 8) {
        $err[] = 'Password minimal 8 karakter.';
    }
    if ($pw !== $pw2) {
        $err[] = 'Konfirmasi password tidak sama.';
    }

    if (!$err) {
        $s = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $s->execute([$f['username']]);
        if ((int) $s->fetchColumn() > 0) {
            $err[] = 'Username sudah dipakai. Silakan pilih username lain.';
        }
        $s = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $s->execute([$f['email']]);
        if ((int) $s->fetchColumn() > 0) {
            $err[] = 'Email sudah terdaftar. Silakan login atau gunakan email lain.';
        }
    }

    if (!$err) {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        db()->prepare('INSERT INTO users (nama, username, email, telepon, password, role) VALUES (?,?,?,?,?,?)')
            ->execute([$f['nama'], $f['username'], $f['email'], $f['telepon'], $hash, $f['role']]);
        $uid = (int) db()->lastInsertId();
        login_user($uid);
        log_activity($f['nama'] . ' mendaftar sebagai ' . ROLE[$f['role']], 'user', $uid, $uid);
        flash('ok', 'Akun berhasil dibuat. Selamat datang di Kost.In!');
        if ($next) { redirect($next); }
        redirect($f['role'] === 'pemilik' ? 'pemilik.php' : 'index.php');
    }
    foreach ($err as $m) { flash('err', $m); }
}

$pageTitle = 'Daftar - Kost.In';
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
      <div class="auth-illustration"><?= room_div(2) ?></div>
    </div>
    <span class="auth-orb"></span>
  </div>
  <div class="auth-right">
    <div class="auth-card panel">
      <h1>Buat Akun Kost.In</h1>
      <p class="muted">Daftar gratis untuk mulai mencari atau memasarkan kost.</p>
      <form method="post" action="<?= e(url('daftar.php')) ?>" class="auth-form" id="regForm" data-check-url="<?= e(url('check.php')) ?>"><?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>" />
        <div class="field"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($f['nama']) ?>" placeholder="Nama lengkap" required="required" /></div>
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" value="<?= e($f['username']) ?>" placeholder="username_kamu" required="required" data-check="username" autocomplete="username" />
          <span class="field-hint" id="hint-username"></span>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($f['email']) ?>" placeholder="nama@email.com" required="required" data-check="email" autocomplete="email" />
          <span class="field-hint" id="hint-email"></span>
        </div>
        <div class="field"><label for="tel">Nomor telepon</label><input type="text" id="tel" name="telepon" value="<?= e($f['telepon']) ?>" placeholder="0812 xxxx xxxx" required="required" /></div>
        <div class="field"><label for="pw">Password</label><input type="password" id="pw" name="pw" placeholder="Minimal 8 karakter" required="required" autocomplete="new-password" /><span class="field-hint" id="hint-pw"></span></div>
        <div class="field"><label for="pw2">Konfirmasi password</label><input type="password" id="pw2" name="pw2" placeholder="Ulangi password" required="required" autocomplete="new-password" /></div>
        <div class="field">
          <label>Daftar sebagai</label>
          <div class="role-choice">
            <label class="chip"><input type="radio" name="role" value="pencari"<?= $f['role'] === 'pencari' ? ' checked="checked"' : '' ?> /><span>Pencari Kost</span></label>
            <label class="chip"><input type="radio" name="role" value="pemilik"<?= $f['role'] === 'pemilik' ? ' checked="checked"' : '' ?> /><span>Pemilik Kost</span></label>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block" id="regSubmit">Buat Akun</button>
        <p class="center muted">Sudah punya akun? <a class="link" href="<?= e(url('login.php' . ($next ? '?next=' . urlencode($next) : ''))) ?>">Login</a></p>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
