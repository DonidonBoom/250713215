<?php
require __DIR__ . '/functions.php';
$pdo  = db();
$favs = fav_ids();

$cnt = [];
foreach ($pdo->query("SELECT tipe, COUNT(*) AS c FROM kost WHERE status = 'aktif' GROUP BY tipe") as $r) {
    $cnt[$r['tipe']] = (int) $r['c'];
}
$populer = $pdo->query("SELECT * FROM kost WHERE status = 'aktif' ORDER BY jumlah_ulasan DESC, id LIMIT 3")->fetchAll();
$ids = array_map(function ($k) { return (int) $k['id']; }, $populer);
$ph  = implode(',', array_fill(0, max(1, count($ids)), '?'));
$s   = $pdo->prepare("SELECT * FROM kost WHERE status = 'aktif' AND id NOT IN ($ph) ORDER BY rating DESC, id LIMIT 3");
$s->execute($ids ?: [0]);
$rekom = $s->fetchAll();
$top   = $populer ? $populer[0] : null;

$heroSlides = $pdo->query("SELECT * FROM kost WHERE status = 'aktif' ORDER BY rating DESC, jumlah_ulasan DESC, id LIMIT 6")->fetchAll();
$showcase   = $pdo->query("SELECT * FROM kost WHERE status = 'aktif' ORDER BY jumlah_ulasan DESC, id LIMIT 12")->fetchAll();
$totalKost  = (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status = 'aktif'")->fetchColumn();
$totalKota  = (int) $pdo->query("SELECT COUNT(DISTINCT kota) FROM kost WHERE status = 'aktif'")->fetchColumn();
$totalUser  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('pencari','pemilik')")->fetchColumn();

$pageTitle = 'Kost.In - Temukan Kost Nyaman';
$active    = 'home';
include __DIR__ . '/header.php';
?>
<div class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="pill-badge">Platform booking kost Indonesia</span>
      <h1>Temukan Kost Nyaman,<br /><em>Mulai Cerita Barumu.</em></h1>
      <p class="lead">Cari, bandingkan, dan booking kost impianmu dalam hitungan menit. Harga transparan, foto jelas, tanpa ribet.</p>
      <form class="search-card" action="<?= e(url('cari.php')) ?>" method="get">
        <div class="search-field">
          <label for="lok">Lokasi</label>
          <select id="lok" name="lok">
            <option value="">Semua kota</option>
            <?php foreach (kota_list() as $kota): ?><option value="<?= e($kota) ?>"><?= e($kota) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="search-field">
          <label for="tgl">Mulai tinggal</label>
          <input type="date" id="tgl" name="tgl" min="<?= date('Y-m-d') ?>" />
        </div>
        <div class="search-field">
          <label for="max">Budget per bulan</label>
          <select id="max" name="max">
            <option value="">Semua</option>
            <option value="1000000">s/d Rp 1 juta</option>
            <option value="1500000">s/d Rp 1,5 juta</option>
            <option value="2000000">s/d Rp 2 juta</option>
            <option value="2500000">s/d Rp 2,5 juta</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Cari Kost</button>
      </form>
    </div>
    <div class="hero-art">
      <div class="hero-slider" id="heroSlider">
        <?php foreach ($heroSlides as $i => $hs): $hf = kost_foto_url($hs); ?>
        <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>">
          <div class="hero-slide-media">
            <?php if ($hf !== ''): ?><img src="<?= e($hf) ?>" alt="<?= e($hs['nama']) ?>" /><?php else: ?><?= room_div($hs['warna']) ?><?php endif; ?>
          </div>
          <a class="hero-slide-card" href="<?= e(url('detail.php?id=' . (int) $hs['id'])) ?>">
            <span class="mini-type"><?= e(TIPE[$hs['tipe']] ?? $hs['tipe']) ?></span>
            <b><?= e($hs['nama']) ?></b>
            <small><?= e($hs['area']) ?>, <?= e($hs['kota']) ?> &middot; &#9733; <?= rating_fmt($hs['rating']) ?></small>
            <span class="mini-price"><?= rp($hs['harga']) ?> <em>/bln</em></span>
          </a>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="hero-controls">
        <button type="button" class="hero-arrow" onclick="heroSlide(-1)" aria-label="Kost sebelumnya">&#8249;</button>
        <div class="hero-dots" id="heroDots">
          <?php foreach ($heroSlides as $i => $hs): ?><button type="button" class="<?= $i === 0 ? 'active' : '' ?>" onclick="heroGo(<?= $i ?>)" aria-label="Kost <?= $i + 1 ?>"></button><?php endforeach; ?>
        </div>
        <button type="button" class="hero-arrow" onclick="heroSlide(1)" aria-label="Kost berikutnya">&#8250;</button>
      </div>
      <div class="float-badge fb-price">&#9889; Booking instan</div>
      <div class="float-badge fb-rating">&#128205; <?= $totalKota ?> kota di Indonesia</div>
      <span class="hero-orb orb-1"></span>
      <span class="hero-orb orb-2"></span>
    </div>
  </div>
</div>

<div class="showcase-band" aria-label="Galeri kost Kost.In">
  <div class="showcase-track">
    <?php for ($rep = 0; $rep < 2; $rep++): ?>
      <?php foreach ($showcase as $sc): $sf = kost_foto_url($sc); ?>
      <a class="showcase-item" href="<?= e(url('detail.php?id=' . (int) $sc['id'])) ?>"<?= $rep === 1 ? ' tabindex="-1" aria-hidden="true"' : '' ?>>
        <span class="showcase-thumb"><?php if ($sf !== ''): ?><img src="<?= e($sf) ?>" alt="" /><?php else: ?><?= room_div($sc['warna']) ?><?php endif; ?></span>
        <span class="showcase-info"><b><?= e($sc['nama']) ?></b><small><?= e($sc['area']) ?> &middot; <?= rp_ringkas($sc['harga']) ?>/bln</small></span>
      </a>
      <?php endforeach; ?>
    <?php endfor; ?>
  </div>
</div>

<div class="container">
  <div class="stats-strip">
    <div class="stats-strip-item"><b><?= number_format($totalKost, 0, ',', '.') ?>+</b><span>Kost terverifikasi</span></div>
    <div class="stats-strip-item"><b><?= $totalKota ?></b><span>Kota terjangkau</span></div>
    <div class="stats-strip-item"><b><?= number_format($totalUser, 0, ',', '.') ?>+</b><span>Pengguna aktif</span></div>
    <div class="stats-strip-item"><b>4,9/5</b><span>Rating kepuasan</span></div>
  </div>
</div>

<div class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Kategori Kost</h2><p>Pilih tipe yang sesuai dengan kebutuhanmu.</p></div>
    </div>
    <div class="category-grid">
      <?php foreach (TIPE as $key => $label): ?>
      <a class="category-card" href="<?= e(url('cari.php?tipe[]=' . $key)) ?>">
        <span class="category-icon"><?= e(mb_substr($label, 0, 1)) ?></span>
        <span class="category-text"><b><?= e($label) ?></b><small><?= (int) ($cnt[$key] ?? 0) ?> kost</small></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="section section-tight">
  <div class="container">
    <div class="section-head">
      <div><h2>Kost Populer</h2><p>Paling banyak dilihat dan dipesan minggu ini.</p></div>
    </div>
    <div class="card-grid"><?php foreach ($populer as $k) { render_card($k, $favs); } ?></div>
  </div>
</div>

<div class="section section-tight">
  <div class="container">
    <div class="section-head">
      <div><h2>Rekomendasi Kost Terbaik</h2><p>Dipilih berdasarkan rating tertinggi.</p></div>
    </div>
    <div class="card-grid"><?php foreach ($rekom as $k) { render_card($k, $favs); } ?></div>
  </div>
</div>

<div class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Cara Kerja</h2><p>Tiga langkah sederhana menuju kamar barumu.</p></div>
    </div>
    <div class="steps-grid">
      <div class="step-card"><span class="step-num">01</span><h3>Cari &amp; bandingkan</h3><p>Filter sesuai lokasi, budget, dan fasilitas. Lihat foto serta peta sebelum memutuskan.</p></div>
      <div class="step-card"><span class="step-num">02</span><h3>Ajukan booking</h3><p>Pilih tanggal masuk dan durasi. Pemilik akan mengonfirmasi ketersediaan kamar.</p></div>
      <div class="step-card"><span class="step-num">03</span><h3>Bayar &amp; check-in</h3><p>Ikuti instruksi pembayaran, unggah bukti, lalu tunjukkan E-Invoice saat check-in.</p></div>
    </div>
  </div>
</div>
<div class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Kenapa Kost.In?</h2><p>Booking kost jadi lebih tenang.</p></div>
      <a class="link small" href="<?= e(url('tentang.php')) ?>">Cerita kami &rarr;</a>
    </div>
    <div class="why-grid">
      <div class="why-card"><span class="why-dot"></span><h3>Terverifikasi</h3><p>Setiap kost dicek tim sebelum tampil di pencarian.</p></div>
      <div class="why-card"><span class="why-dot"></span><h3>Harga transparan</h3><p>Rincian biaya jelas, tanpa biaya tersembunyi.</p></div>
      <div class="why-card"><span class="why-dot"></span><h3>Booking cepat</h3><p>Pilih, isi data, konfirmasi. Selesai.</p></div>
    </div>
  </div>
</div>

<div class="container">
  <div class="cta-band">
    <div>
      <span class="pill-badge">Untuk pemilik kost</span>
      <h2>Punya kost? Isi kamar lebih cepat bersama Kost.In.</h2>
      <p>Pasang listing gratis, kelola booking, dan pantau pendapatan dalam satu dashboard.</p>
    </div>
    <div class="cta-actions">
      <a class="btn btn-accent" href="<?= e(url('daftar.php?role=pemilik')) ?>">Daftarkan Kost</a>
      <a class="btn btn-ghost-light" href="<?= e(url('tentang.php')) ?>">Pelajari</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
