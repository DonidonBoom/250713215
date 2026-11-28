<?php
require __DIR__ . '/functions.php';
$pageTitle = 'Lupa Password - Kost.In';
$active    = '';
$hideFooter = true;
include __DIR__ . '/header.php';
?>
<div class="container section">
  <div class="panel narrow-card">
    <h1>Lupa Password?</h1>
    <p class="muted">Untuk keamanan, reset password dilakukan oleh admin. Hubungi kami dengan menyertakan email akun Anda.</p>
    <div class="info-box">
      <div class="summary-row"><span>Email</span><b><?= e(setting('contact_email', 'psdonix4@gmail.com')) ?></b></div>
      <div class="summary-row"><span>Telepon</span><b><?= e(setting('contact_phone', '+62 812 3456 7890')) ?></b></div>
    </div>
    <a class="btn btn-primary btn-block" href="mailto:<?= e(setting('contact_email', 'psdonix4@gmail.com')) ?>?subject=Reset%20Password%20Kost.In">Hubungi Admin</a>
    <a class="btn btn-soft btn-block" href="<?= e(url('login.php')) ?>">Kembali ke Login</a>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
