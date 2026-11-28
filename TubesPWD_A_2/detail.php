<?php
require __DIR__ . '/functions.php';
$pdo = db();
$id  = (int) (get('id') !== '' ? get('id') : post('id', 0));
$k   = get_kost($id);
if (!$k) { not_found('Kost tidak ditemukan.'); }

$u   = current_user();
$tgl = valid_date(get('tgl'));

/* ---- Kirim ulasan ---- */
if (is_post()) {
    csrf_check();
    require_login('detail.php?id=' . $id);
    $u = current_user();
    $rt  = (int) post('rating', 0);
    $msg = trim((string) post('komentar'));
    $len = mb_strlen($msg);

    $s = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND kost_id = ? AND status <> 'dibatalkan'");
    $s->execute([$u['id'], $id]);
    $punyaBooking = $s->fetchColumn() > 0;
    $s = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = ? AND kost_id = ?');
    $s->execute([$u['id'], $id]);
    $sudah = $s->fetchColumn() > 0;

    if (!$punyaBooking)             { flash('err', 'Hanya penghuni yang pernah booking yang dapat memberi ulasan.'); }
    elseif ($sudah)                 { flash('err', 'Anda sudah memberi ulasan untuk kost ini.'); }
    elseif ($rt < 1 || $rt > 5)     { flash('err', 'Pilih rating 1 sampai 5.'); }
    elseif ($len < 3 || $len > 500) { flash('err', 'Ulasan harus 3 sampai 500 karakter.'); }
    else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO reviews (kost_id, user_id, nama, rating, komentar) VALUES (?,?,?,?,?)')
                ->execute([$id, $u['id'], $u['nama'], $rt, $msg]);
            $pdo->prepare('UPDATE kost SET rating = ROUND((rating * jumlah_ulasan + ?) / (jumlah_ulasan + 1), 2), jumlah_ulasan = jumlah_ulasan + 1 WHERE id = ?')
                ->execute([$rt, $id]);
            $pdo->commit();
            log_activity($u['nama'] . ' memberi ulasan untuk ' . $k['nama'], 'review', (int) $pdo->lastInsertId());
            flash('ok', 'Terima kasih, ulasan Anda tersimpan.');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash('err', 'Ulasan gagal disimpan. Silakan coba lagi.');
        }
    }
    redirect('detail.php?id=' . $id);
}

$s = $pdo->prepare("SELECT * FROM reviews WHERE kost_id = ? AND status = 'tampil' ORDER BY created_at DESC, id DESC LIMIT 20");
$s->execute([$id]);
$reviews = $s->fetchAll();

$bisaUlas = false;
if ($u) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND kost_id = ? AND status <> 'dibatalkan'");
    $s->execute([$u['id'], $id]);
    $punyaBooking = (int) $s->fetchColumn();
    $s = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = ? AND kost_id = ?');
    $s->execute([$u['id'], $id]);
    $sudahUlas = (int) $s->fetchColumn();
    $bisaUlas = $punyaBooking > 0 && $sudahUlas === 0;
}

$photos   = kost_photos($id);
$fotoUtama = kost_foto_url($k);
$w        = (int) $k['warna'];
$tersedia = (int) $k['kamar_tersedia'] > 0;
$bolehBooking = !$u || (int) $u['id'] !== (int) $k['owner_id'];

/* Bangun minimal 5 slide galeri: foto asli lebih dulu, lalu ilustrasi. */
$slides = [];
$seen = [];
foreach ($photos as $p) {
    $rel = str_replace('\\', '/', (string) $p['file']);
    if ($rel !== '' && !isset($seen[$rel]) && is_file(UPLOAD_DIR . '/' . $rel)) {
        $slides[] = ['type' => 'img', 'src' => url('uploads/' . $rel), 'label' => 'Foto ' . (count($slides) + 1)];
        $seen[$rel] = true;
    }
}
if (!empty($k['foto'])) {
    $rel = str_replace('\\', '/', (string) $k['foto']);
    if (!isset($seen[$rel]) && is_file(UPLOAD_DIR . '/' . $rel)) {
        array_unshift($slides, ['type' => 'img', 'src' => url('uploads/' . $rel), 'label' => 'Foto utama']);
    }
}
$rilis = count($slides);
for ($i = $rilis; $i < 5; $i++) {
    $slides[] = ['type' => 'room', 'warna' => $w + $i, 'label' => 'Ilustrasi ' . ($i - $rilis + 1)];
}
$ownerStats = $k['owner_id'] ? owner_stats((int) $k['owner_id']) : ['kost' => 0, 'rating' => 0, 'ulasan' => 0];
$ownerWa    = wa_link($k['owner_telepon'], 'Halo ' . ($k['owner_nama'] ?: 'pemilik') . ', saya tertarik dengan ' . $k['nama'] . ' di Kost.In.');

$pageTitle = $k['nama'] . ' - Kost.In';
$active    = 'cari';
include __DIR__ . '/header.php';
?>
<div class="container">
  <div class="breadcrumb">
    <a href="<?= e(url('index.php')) ?>">Home</a><span>/</span><a href="<?= e(url('cari.php')) ?>">Cari Kost</a><span>/</span><b><?= e($k['nama']) ?></b>
  </div>

  <div class="gallery-slider" id="gallerySlider" data-count="<?= count($slides) ?>">
    <div class="gallery-stage">
      <?php foreach ($slides as $i => $sl): ?>
      <div class="gallery-slide<?= $i === 0 ? ' active' : '' ?>" data-index="<?= $i ?>">
        <?php if ($sl['type'] === 'img'): ?><img src="<?= e($sl['src']) ?>" alt="<?= e($k['nama']) ?> - <?= e($sl['label']) ?>" />
        <?php else: ?><?= room_div((int) $sl['warna']) ?><?php endif; ?>
      </div>
      <?php endforeach; ?>
      <span class="gallery-count"><b id="galleryCurrent">1</b> / <?= count($slides) ?></span>
      <button type="button" class="gallery-nav prev" onclick="gallerySlide(-1)" aria-label="Foto sebelumnya">&#8249;</button>
      <button type="button" class="gallery-nav next" onclick="gallerySlide(1)" aria-label="Foto berikutnya">&#8250;</button>
      <button type="button" class="gallery-expand" onclick="openLightbox()">&#43; Perbesar</button>
    </div>
    <div class="gallery-thumbs" id="galleryThumbs">
      <?php foreach ($slides as $i => $sl): ?>
      <button type="button" class="gallery-thumb<?= $i === 0 ? ' active' : '' ?>" onclick="galleryGo(<?= $i ?>)" aria-label="<?= e($sl['label']) ?>">
        <?php if ($sl['type'] === 'img'): ?><img src="<?= e($sl['src']) ?>" alt="" />
        <?php else: ?><span class="thumb-room c<?= ((int) $sl['warna']) % 6 ?>"></span><?php endif; ?>
      </button>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="lightbox" id="lightbox" aria-hidden="true" role="dialog" aria-label="Galeri foto">
    <button type="button" class="lightbox-close" onclick="closeLightbox()" aria-label="Tutup">&#10005;</button>
    <button type="button" class="gallery-nav prev" onclick="gallerySlide(-1)" aria-label="Sebelumnya">&#8249;</button>
    <div class="lightbox-stage" id="lightboxStage"></div>
    <button type="button" class="gallery-nav next" onclick="gallerySlide(1)" aria-label="Berikutnya">&#8250;</button>
  </div>

  <div class="detail-layout">
    <div class="detail-main">
      <div class="muted small"><?= e(TIPE[$k['tipe']] ?? $k['tipe']) ?> &middot; <?= e($k['kota']) ?></div>
      <h1 class="detail-title"><?= e($k['nama']) ?></h1>
      <div class="detail-rating">&#9733; <?= rating_fmt($k['rating']) ?> <span class="muted">(<?= (int) $k['jumlah_ulasan'] ?> ulasan)</span> &middot; <?= e($k['alamat'] ?: $k['area'] . ', ' . $k['kota']) ?></div>

      <div class="panel detail-panel">
        <h3>Deskripsi</h3>
        <p class="muted"><?= nl2br(e($k['deskripsi'])) ?></p>
      </div>

      <div class="panel detail-panel">
        <h3>Fasilitas</h3>
        <div class="facility-chips big"><?php foreach (fas_list($k['fasilitas']) as $f): ?><span><?= e($f) ?></span><?php endforeach; ?></div>
      </div>

      <div class="panel detail-panel">
        <div class="meta-row"><span>Tipe kamar</span><b><?= e($k['ukuran_kamar']) ?></b></div>
        <div class="meta-row"><span>Ketersediaan</span><?php if ($tersedia): ?><b class="text-success"><?= (int) $k['kamar_tersedia'] ?> kamar tersedia</b><?php else: ?><b class="text-danger">Penuh</b><?php endif; ?></div>
        <div class="meta-row"><span>Pemilik</span><b><?= e($k['owner_nama'] ?: 'Pengelola Kost.In') ?></b></div>
        <div class="meta-row"><span>Total kamar</span><b><?= (int) $k['kamar_total'] ?> kamar</b></div>
      </div>

      <div class="panel detail-panel">
        <h3>Lokasi</h3>
        <?php if ($k['lat'] !== null && $k['lng'] !== null): ?>
        <div class="map-wrap">
          <iframe class="map-frame" title="Lokasi <?= e($k['nama']) ?>" src="<?= e(osm_embed_url($k['lat'], $k['lng'])) ?>" loading="lazy"></iframe>
        </div>
        <p class="muted small"><?= e($k['alamat'] ?: $k['area'] . ', ' . $k['kota']) ?></p>
        <a class="btn btn-soft btn-sm" href="<?= e('https://www.google.com/maps/search/?api=1&query=' . rawurlencode((float) $k['lat'] . ',' . (float) $k['lng'])) ?>" target="_blank" rel="noopener">Buka di Google Maps</a>
        <?php else: ?>
        <div class="map-placeholder"><span class="map-pin"></span><p>Lokasi belum ditambahkan oleh pemilik.</p></div>
        <?php endif; ?>
      </div>

      <div class="panel detail-panel">
        <h3>Ulasan penghuni</h3>
        <?php if (!$reviews): ?><p class="muted">Belum ada ulasan.</p><?php endif; ?>
        <?php foreach ($reviews as $r): ?>
        <div class="review-item">
          <div class="review-head"><b><?= e($r['nama']) ?></b><span class="stars"><?= str_repeat('&#9733;', (int) $r['rating']) ?><span class="muted"><?= str_repeat('&#9734;', 5 - (int) $r['rating']) ?></span></span></div>
          <p class="muted"><?= e($r['komentar']) ?></p>
          <?php if ($r['balasan'] !== ''): ?><div class="review-reply"><b>Balasan pemilik:</b> <?= e($r['balasan']) ?></div><?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if ($bisaUlas): ?>
        <form method="post" action="<?= e(url('detail.php?id=' . $id)) ?>" class="review-form"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $id ?>" />
          <h4>Tulis ulasan</h4>
          <div class="form-row">
            <div class="field"><label for="rating">Rating</label>
              <select id="rating" name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>">&#9733; <?= $i ?></option><?php endfor; ?></select>
            </div>
            <div class="field"><label for="komentar">Ulasan</label><textarea id="komentar" name="komentar" rows="3" maxlength="500"></textarea></div>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Kirim Ulasan</button>
        </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="detail-side">
      <div class="panel booking-card">
        <div class="price big"><?= rp($k['harga']) ?><small> /bulan</small></div>
        <form method="get" action="<?= e(url('booking.php')) ?>" class="booking-mini">
          <input type="hidden" name="id" value="<?= $id ?>" />
          <div class="field"><label for="durasi">Durasi sewa</label>
            <select id="durasi" name="durasi"><?php foreach (DURASI as $d): ?><option value="<?= $d ?>"<?= $d === 6 ? ' selected="selected"' : '' ?>><?= $d ?> bulan</option><?php endforeach; ?></select>
          </div>
          <div class="field"><label for="tgl">Tanggal mulai tinggal</label>
            <input type="date" id="tgl" name="tgl" value="<?= e($tgl ?: date('Y-m-d', strtotime('+7 days'))) ?>" min="<?= date('Y-m-d') ?>" />
          </div>
          <?php if ($tersedia && $bolehBooking): ?><button type="submit" class="btn btn-accent btn-block">Booking Sekarang</button>
          <?php elseif (!$tersedia): ?><span class="btn btn-disabled btn-block">Kamar penuh</span>
          <?php else: ?><p class="muted small center">Ini adalah kost milik Anda.</p>
          <?php endif; ?>
        </form>
        <p class="muted small center">Belum ada biaya sampai dikonfirmasi.</p>
      </div>

      <div class="panel owner-card">
        <div class="panel-head"><h2>Informasi Pemilik</h2><span class="verified-chip">Terverifikasi</span></div>
        <div class="owner-head">
          <?= avatar_html(['nama' => $k['owner_nama'] ?: 'Pengelola Kost.In', 'foto' => $k['owner_foto']], 'av av-lg') ?>
          <div>
            <b><?= e($k['owner_nama'] ?: 'Pengelola Kost.In') ?></b>
            <small class="muted">@<?= e($k['owner_username'] ?: 'kostin') ?> &middot; bergabung <?= e(tgl_id($k['owner_since'], false)) ?></small>
          </div>
        </div>
        <div class="owner-stats">
          <div><b><?= (int) $ownerStats['kost'] ?></b><span>Kost aktif</span></div>
          <div><b>&#9733; <?= rating_fmt($ownerStats['rating']) ?></b><span><?= (int) $ownerStats['ulasan'] ?> ulasan</span></div>
          <div><b>24/7</b><span>Respon cepat</span></div>
        </div>
        <div class="owner-contact">
          <div class="meta-row"><span>Telepon</span><b><?= e($k['owner_telepon'] ?: '-') ?></b></div>
          <div class="meta-row"><span>Email</span><b class="break"><?= e($k['owner_email'] ?: '-') ?></b></div>
          <div class="meta-row"><span>Alamat</span><b><?= e($k['alamat'] ?: $k['area'] . ', ' . $k['kota']) ?></b></div>
        </div>
        <?php if ($ownerWa !== ''): ?>
        <a class="btn btn-success btn-block btn-sm" href="<?= e($ownerWa) ?>" target="_blank" rel="noopener">&#128172; WhatsApp Pemilik</a>
        <?php endif; ?>
        <div class="owner-btns">
          <?php if (!empty($k['owner_telepon'])): ?><a class="btn btn-soft btn-sm" href="<?= e('tel:' . preg_replace('/\s+/', '', $k['owner_telepon'])) ?>">Telepon</a><?php endif; ?>
          <?php if (!empty($k['owner_email'])): ?><a class="btn btn-outline btn-sm" href="<?= e('mailto:' . $k['owner_email']) ?>">Email</a><?php endif; ?>
        </div>
        <p class="muted small center">Hubungi pemilik hanya untuk pertanyaan seputar kost ini.</p>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
