<?php
require __DIR__ . '/functions.php';
require_admin();
$pdo = db();

if (is_post()) {
    csrf_check();
    $site  = trim((string) post('site_name'));
    $email = trim((string) post('contact_email'));
    $phone = trim((string) post('contact_phone'));
    $fee   = num_param(post('service_fee'));
    $addr  = trim((string) post('address'));
    $about = trim((string) post('about'));
    $err = [];

    if ($site === '' || mb_strlen($site) > 60)               { $err[] = 'Nama situs wajib diisi (maks. 60 karakter).'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))           { $err[] = 'Email kontak tidak valid.'; }
    if (!preg_match('/^[0-9+\-\s()]{8,25}$/', $phone))        { $err[] = 'Nomor telepon kontak tidak valid.'; }
    if ($fee < 0 || $fee > 10000000)                          { $err[] = 'Biaya layanan tidak valid.'; }
    if (mb_strlen($addr) > 255)                               { $err[] = 'Alamat terlalu panjang.'; }
    if (mb_strlen($about) > 1000)                             { $err[] = 'Tentang aplikasi maksimal 1000 karakter.'; }

    if ($err) {
        foreach ($err as $m) { flash('err', $m); }
    } else {
        $stmt = $pdo->prepare('INSERT INTO settings (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
        $stmt->execute(['site_name', $site]);
        $stmt->execute(['contact_email', $email]);
        $stmt->execute(['contact_phone', $phone]);
        $stmt->execute(['service_fee', (string) $fee]);
        $stmt->execute(['address', $addr]);
        $stmt->execute(['about', $about]);
        log_activity('Admin memperbarui pengaturan aplikasi', 'setting', 0);
        flash('ok', 'Pengaturan berhasil disimpan.');
    }
    redirect('admin-pengaturan.php');
}

$pageTitle = 'Pengaturan';
$pageHeading = 'Pengaturan';
$pageSub = 'Kelola informasi platform dan biaya layanan';
$active = 'admin-pengaturan.php';
include __DIR__ . '/dash-header.php';
?>
<div class="dash-grid content-side">
  <div class="panel form-panel">
    <div class="panel-head"><h2>Informasi Platform</h2><span class="muted small">Tampil di halaman publik dan footer.</span></div>
    <form method="post" action="<?= e(url('admin-pengaturan.php')) ?>" class="form-grid two"><?= csrf_field() ?>
      <div class="field"><label for="site_name">Nama situs</label><input type="text" id="site_name" name="site_name" value="<?= e(setting('site_name', APP_NAME)) ?>" required="required" /></div>
      <div class="field"><label for="service_fee">Biaya layanan per booking (Rp)</label><input type="text" inputmode="numeric" id="service_fee" name="service_fee" value="<?= e(setting('service_fee', (string) BIAYA_LAYANAN)) ?>" required="required" /></div>
      <div class="field"><label for="contact_email">Email kontak</label><input type="email" id="contact_email" name="contact_email" value="<?= e(setting('contact_email', 'psdonix4@gmail.com')) ?>" required="required" /></div>
      <div class="field"><label for="contact_phone">Telepon kontak</label><input type="text" id="contact_phone" name="contact_phone" value="<?= e(setting('contact_phone', '+62 812 3456 7890')) ?>" required="required" /></div>
      <div class="field full"><label for="address">Alamat kantor</label><input type="text" id="address" name="address" value="<?= e(setting('address', 'Yogyakarta, Indonesia')) ?>" /></div>
      <div class="field full"><label for="about">Tentang aplikasi</label><textarea id="about" name="about" rows="4"><?= e(setting('about', '')) ?></textarea></div>
      <div class="field full"><button type="submit" class="btn btn-primary">Simpan Pengaturan</button></div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Informasi Sistem</h2></div>
    <div class="summary-row"><span>Versi PHP</span><b><?= e(PHP_VERSION) ?></b></div>
    <div class="summary-row"><span>Database</span><b><?= e(DB_NAME) ?></b></div>
    <div class="summary-row"><span>Zona waktu</span><b>Asia/Jakarta</b></div>
    <div class="summary-row"><span>Enkripsi password</span><b>bcrypt (password_hash)</b></div>
    <div class="summary-row"><span>Folder upload</span><b>uploads/</b></div>
    <div class="info-box"><b>Keamanan:</b> PDO prepared statements, CSRF token, validasi upload gambar, dan escaping output XHTML.</div>
    <a class="btn btn-soft btn-block btn-sm" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Buka Halaman Publik</a>
  </div>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
