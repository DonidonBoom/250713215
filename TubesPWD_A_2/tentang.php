<?php
require __DIR__ . '/functions.php';
$pdo = db();
$totalKost = (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status='aktif'")->fetchColumn();
$totalKota = (int) $pdo->query("SELECT COUNT(DISTINCT kota) FROM kost WHERE status='aktif'")->fetchColumn();
$totalUser = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('pencari','pemilik')")->fetchColumn();
$totalOwner = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='pemilik'")->fetchColumn();
$email = 'psdonix4@gmail.com';
$phone = setting('contact_phone', '+62 812 3456 7890');
$about = setting('about', 'Kost.In membantu mahasiswa dan pekerja menemukan kost yang nyaman, transparan, dan terverifikasi.');
$wa = wa_link($phone, 'Halo Kost.In, saya ingin tahu lebih lanjut.');

$pageTitle = 'Tentang Kami - Kost.In';
$active = 'tentang';
include __DIR__ . '/header.php';
?>
<div class="about-hero">
  <div class="container about-hero-grid">
    <div>
      <span class="pill-badge">Tentang Kost.In</span>
      <h1>Rumah yang tepat dimulai dari <em>pencarian yang tenang.</em></h1>
      <p class="lead"><?= e($about) ?> Kami percaya proses mencari kost tidak harus membingungkan, penuh foto palsu, atau penuh biaya tersembunyi.</p>
      <div class="about-actions">
        <a class="btn btn-primary" href="<?= e(url('cari.php')) ?>">Mulai Cari Kost</a>
        <a class="btn btn-soft" href="<?= e(url('daftar.php?role=pemilik')) ?>">Daftarkan Kost Anda</a>
      </div>
    </div>
    <div class="about-art">
      <div class="about-art-card"><?= room_div(0) ?></div>
      <div class="about-float"><b><?= number_format($totalKost, 0, ',', '.') ?>+</b><span>kost aktif</span></div>
      <div class="about-float second"><b><?= $totalKota ?></b><span>kota</span></div>
    </div>
  </div>
</div>

<div class="container">
  <div class="stats-strip about-stats">
    <div class="stats-strip-item"><b><?= number_format($totalKost, 0, ',', '.') ?>+</b><span>Kost terverifikasi</span></div>
    <div class="stats-strip-item"><b><?= number_format($totalOwner, 0, ',', '.') ?>+</b><span>Pemilik terdaftar</span></div>
    <div class="stats-strip-item"><b><?= number_format($totalUser, 0, ',', '.') ?>+</b><span>Pengguna aktif</span></div>
    <div class="stats-strip-item"><b><?= $totalKota ?></b><span>Kota terjangkau</span></div>
  </div>
</div>

<?php readfile(__DIR__ . '/xhtml/tentang-isi.xhtml'); ?>

<div class="section section-tint" id="faq">
  <div class="container about-two">
    <div>
      <span class="eyebrow">Pusat Bantuan</span>
      <h2>Pertanyaan yang sering diajukan.</h2>
      <p class="muted">Belum menemukan jawaban? Tim kami siap membantu melalui email atau WhatsApp.</p>
      <div class="about-actions">
        <a class="btn btn-soft" href="<?= e('mailto:' . $email) ?>">Email Kami</a>
        <?php if ($wa !== ''): ?><a class="btn btn-success" href="<?= e($wa) ?>" target="_blank" rel="noopener">Chat WhatsApp</a><?php endif; ?>
      </div>
    </div>
    <div class="faq-list">
      <div class="faq-item"><h3>Apakah booking langsung mengurangi kuota kamar?</h3><p>Kuota kamar berkurang setelah pemilik menyetujui pengajuan, sehingga tidak ada double booking.</p></div>
      <div class="faq-item"><h3>Bagaimana cara membayar?</h3><p>Setelah disetujui, Anda akan melihat nomor rekening atau e-money sesuai metode yang dipilih, plus batas waktu pembayaran. Unggah bukti transfer untuk diverifikasi.</p></div>
      <div class="faq-item"><h3>Apakah saya bisa membatalkan?</h3><p>Ya, selama status masih "Menunggu Konfirmasi" Anda dapat menekan Batalkan Pengajuan. Setelah pemilik menyetujui, booking akan otomatis batal jika pembayaran melewati batas waktu.</p></div>
      <div class="faq-item"><h3>Apakah data pemilik aman?</h3><p>Kontak pemilik hanya ditampilkan untuk kebutuhan koordinasi kost. Password seluruh pengguna disimpan dengan enkripsi bcrypt.</p></div>
    </div>
  </div>
</div>

<div class="container">
  <div class="cta-band about-cta">
    <div>
      <span class="pill-badge">Siap memulai?</span>
      <h2>Temukan kamar yang terasa seperti rumah.</h2>
      <p>Ribuan pilihan kost menanti. Bandingkan dengan tenang, booking dengan percaya diri.</p>
    </div>
    <div class="cta-actions">
      <a class="btn btn-accent" href="<?= e(url('cari.php')) ?>">Cari Kost Sekarang</a>
      <a class="btn btn-ghost-light" href="<?= e(url('daftar.php')) ?>">Buat Akun</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
