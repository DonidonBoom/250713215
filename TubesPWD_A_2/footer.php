<?php
if (!defined('KOSTIN')) { http_response_code(403); exit('Forbidden'); }
$hideFooter = isset($hideFooter) ? $hideFooter : false;
if (!$hideFooter):
    $siteName = setting('site_name', APP_NAME);
    $email    = setting('contact_email', 'psdonix4@gmail.com');
    $phone    = setting('contact_phone', '+62 812 3456 7890');
?>
<div class="site-footer" id="tentang">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="logo logo-light" href="<?= e(url('index.php')) ?>">Kost<span>.In</span></a>
      <p>Platform mencari, membandingkan, dan booking kost di Indonesia. Harga transparan, kost terverifikasi, dan proses booking yang tenang.</p>
    </div>
    <div>
      <h4>Jelajahi</h4>
      <p><a href="<?= e(url('cari.php')) ?>">Cari Kost</a><br /><a href="<?= e(url('favorit.php')) ?>">Kost Favorit</a><br /><a href="<?= e(url('pesanan.php')) ?>">Pesanan Saya</a><br /><a href="<?= e(url('tentang.php')) ?>">Tentang Kami</a></p>
    </div>
    <div>
      <h4>Kontak</h4>
      <p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><br /><a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a><br /><a href="<?= e(wa_link($phone, 'Halo Kost.In, saya ingin bertanya.')) ?>" target="_blank" rel="noopener">Chat WhatsApp</a></p>
    </div>
    <div>
      <h4>Untuk Pemilik</h4>
      <p><a href="<?= e(url('daftar.php?role=pemilik')) ?>">Daftarkan Kost</a><br /><a href="<?= e(url('login.php')) ?>">Masuk Dashboard</a><br /><a href="<?= e(url('tentang.php#faq')) ?>">Pusat Bantuan</a></p>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>&copy; <?= date('Y') ?> <?= e($siteName) ?>. Semua hak dilindungi.</span>
    <span>Dibuat dengan PHP, XHTML, CSS, dan JavaScript.</span>
  </div>
</div>
<?php endif; ?>
<script type="text/javascript" src="<?= e(url('js/app.js')) ?>"></script>
</body>
</html>
