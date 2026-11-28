<?php
require __DIR__ . '/functions.php';
require_pemilik();
$pdo = db();
$u = current_user();

$id = (int) get('id');
$k = null;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM kost WHERE id = ? AND owner_id = ?');
    $s->execute([$id, $u['id']]);
    $k = $s->fetch() ?: null;
    if (!$k) {
        flash('err', 'Kost tidak ditemukan atau bukan milik Anda.');
        redirect('kost-saya.php');
    }
}

$form = $k ?: [
    'id' => 0, 'nama' => '', 'tipe' => 'putri', 'area' => '', 'kota' => 'Yogyakarta',
    'alamat' => '', 'harga' => '', 'kamar_total' => 1, 'kamar_tersedia' => 1,
    'ukuran_kamar' => '3 x 4 m, kasur dan lemari', 'deskripsi' => '', 'fasilitas' => 'wifi',
    'lat' => '', 'lng' => '', 'warna' => 0, 'status' => 'menunggu', 'foto' => '', 'catatan_admin' => '',
];
$err = [];

if (is_post()) {
    csrf_check();
    $form['nama']           = trim((string) post('nama'));
    $form['tipe']           = (string) post('tipe');
    $form['area']           = trim((string) post('area'));
    $form['kota']           = trim((string) post('kota'));
    $form['alamat']         = trim((string) post('alamat'));
    $form['harga']          = num_param(post('harga'));
    $form['kamar_total']    = max(1, (int) post('kamar_total'));
    $form['kamar_tersedia'] = max(0, (int) post('kamar_tersedia'));
    $form['ukuran_kamar']   = trim((string) post('ukuran_kamar'));
    $form['deskripsi']      = trim((string) post('deskripsi'));
    $form['fasilitas']      = implode(',', array_values(array_intersect((array) post('fas', []), array_keys(FASILITAS))));
    $form['lat']            = trim((string) post('lat'));
    $form['lng']            = trim((string) post('lng'));
    $form['warna']          = max(0, min(5, (int) post('warna')));

    if (mb_strlen($form['nama']) < 3 || mb_strlen($form['nama']) > 120) { $err[] = 'Nama kost harus 3 sampai 120 karakter.'; }
    if (!isset(TIPE[$form['tipe']]))                                     { $err[] = 'Tipe kost tidak valid.'; }
    if ($form['area'] === '' || $form['kota'] === '' || $form['alamat'] === '') { $err[] = 'Area, kota, dan alamat wajib diisi.'; }
    if ($form['harga'] < 100000)                                         { $err[] = 'Harga per bulan minimal Rp 100.000.'; }
    if ($form['kamar_tersedia'] > $form['kamar_total'])                  { $err[] = 'Kamar tersedia tidak boleh melebihi total kamar.'; }
    if ($form['deskripsi'] === '' || mb_strlen($form['deskripsi']) < 20) { $err[] = 'Deskripsi minimal 20 karakter.'; }
    if ($form['ukuran_kamar'] === '')                                    { $err[] = 'Tipe/ukuran kamar wajib diisi.'; }
    if ($form['lat'] !== '' || $form['lng'] !== '') {
        if (!is_numeric($form['lat']) || !is_numeric($form['lng']))      { $err[] = 'Koordinat lokasi tidak valid.'; }
        elseif ((float) $form['lat'] < -90 || (float) $form['lat'] > 90 || (float) $form['lng'] < -180 || (float) $form['lng'] > 180) { $err[] = 'Koordinat lokasi di luar jangkauan.'; }
    }

    if (!$err) {
        $status = $k ? $k['status'] : 'menunggu';
        if ($status === 'ditolak') { $status = 'menunggu'; }
        $data = [
            'nama' => $form['nama'], 'tipe' => $form['tipe'], 'area' => $form['area'], 'kota' => $form['kota'],
            'alamat' => $form['alamat'], 'harga' => $form['harga'], 'kamar_total' => $form['kamar_total'],
            'kamar_tersedia' => $form['kamar_tersedia'], 'ukuran_kamar' => $form['ukuran_kamar'],
            'deskripsi' => $form['deskripsi'], 'fasilitas' => $form['fasilitas'], 'warna' => $form['warna'],
            'lat' => $form['lat'] === '' ? null : $form['lat'], 'lng' => $form['lng'] === '' ? null : $form['lng'],
            'status' => $status,
        ];
        if ($k) {
            $data['id'] = (int) $k['id'];
            $pdo->prepare('UPDATE kost SET nama=:nama, tipe=:tipe, area=:area, kota=:kota, alamat=:alamat, harga=:harga,
                           kamar_total=:kamar_total, kamar_tersedia=:kamar_tersedia, ukuran_kamar=:ukuran_kamar,
                           deskripsi=:deskripsi, fasilitas=:fasilitas, warna=:warna, lat=:lat, lng=:lng, status=:status
                           WHERE id=:id AND owner_id=' . (int) $u['id'])->execute($data);
            $kostId = (int) $k['id'];
            $mainFoto = (string) $k['foto'];
            log_activity($u['nama'] . ' memperbarui kost ' . $form['nama'], 'kost', $kostId);
        } else {
            $pdo->prepare('INSERT INTO kost (owner_id, nama, tipe, area, kota, alamat, harga, kamar_total, kamar_tersedia,
                           ukuran_kamar, deskripsi, fasilitas, warna, lat, lng, status)
                           VALUES (:owner_id, :nama, :tipe, :area, :kota, :alamat, :harga, :kamar_total, :kamar_tersedia,
                           :ukuran_kamar, :deskripsi, :fasilitas, :warna, :lat, :lng, :status)')
                ->execute(array_merge($data, ['owner_id' => $u['id']]));
            $kostId = (int) $pdo->lastInsertId();
            $mainFoto = '';
            log_activity($u['nama'] . ' mengajukan kost ' . $form['nama'], 'kost', $kostId);
        }

        /* Hapus foto utama jika dicentang */
        if (!empty($_POST['hapus_utama']) && $mainFoto !== '') {
            $pdo->prepare('DELETE FROM kost_photos WHERE kost_id = ? AND file = ?')->execute([$kostId, $mainFoto]);
            delete_upload($mainFoto);
            $mainFoto = '';
        }

        /* Hapus foto galeri yang dicentang */
        $hapusIds = isset($_POST['hapus_foto']) ? (array) $_POST['hapus_foto'] : [];
        foreach ($hapusIds as $pid) {
            $s = $pdo->prepare('SELECT file FROM kost_photos WHERE id = ? AND kost_id = ?');
            $s->execute([(int) $pid, $kostId]);
            $row = $s->fetch();
            if ($row) {
                delete_upload($row['file']);
                $pdo->prepare('DELETE FROM kost_photos WHERE id = ?')->execute([(int) $pid]);
            }
        }

        /* Pastikan foto utama yang tersisa benar-benar ada */
        if ($mainFoto !== '' && !is_file(UPLOAD_DIR . '/' . $mainFoto)) {
            $mainFoto = '';
        }

        /* Upload foto baru (maks. 5). Jika cropper aktif, simpan hasil crop
           agar ukuran dan posisi foto yang dipilih pengguna benar-benar diterapkan. */
        $upErrors = [];
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM kost_photos WHERE kost_id = ?');
        $countStmt->execute([$kostId]);
        $remainingSlots = max(0, 5 - (int) $countStmt->fetchColumn());
        if (!empty($_FILES['foto']['name']) && is_array($_FILES['foto']['name'])) {
            $n = count($_FILES['foto']['name']);
            $done = 0;
            if ($remainingSlots === 0) { $upErrors[] = 'Galeri sudah mencapai batas 5 foto. Hapus foto lama sebelum menambahkan foto baru.'; }
            $cropped = isset($_POST['foto_crop']) && is_array($_POST['foto_crop']) ? $_POST['foto_crop'] : [];
            for ($i = 0; $i < $n && $done < $remainingSlots; $i++) {
                if ((int) $_FILES['foto']['error'][$i] === UPLOAD_ERR_NO_FILE) { continue; }
                $cropData = isset($cropped[$i]) ? (string) $cropped[$i] : '';
                if ((int) $_FILES['foto']['size'][$i] > MAX_UPLOAD_SIZE) {
                    $rel = null;
                    $upErr = 'Ukuran foto maksimal 2 MB per foto.';
                } elseif ($cropData !== '') {
                    list($rel, $upErr) = save_data_image($cropData, 'kost', 'kost');
                } else {
                    $file = [
                        'name' => $_FILES['foto']['name'][$i],
                        'tmp_name' => $_FILES['foto']['tmp_name'][$i],
                        'error' => $_FILES['foto']['error'][$i],
                        'size' => $_FILES['foto']['size'][$i],
                    ];
                    list($rel, $upErr) = upload_image($file, 'kost', 'kost');
                }
                if ($upErr) {
                    $upErrors[] = $upErr;
                } else {
                    $pdo->prepare('INSERT INTO kost_photos (kost_id, file) VALUES (?, ?)')->execute([$kostId, $rel]);
                    if ($mainFoto === '') { $mainFoto = $rel; }
                    $done++;
                }
            }
            if ($n > $remainingSlots && $remainingSlots > 0) { $upErrors[] = 'Jumlah foto kost maksimal 5. Sebagian foto pilihan tidak diproses.'; }
        }

        /* Pastikan foto utama selalu ada jika galeri tersedia */
        if ($mainFoto === '') {
            $s = $pdo->prepare('SELECT file FROM kost_photos WHERE kost_id = ? ORDER BY id LIMIT 1');
            $s->execute([$kostId]);
            $first = $s->fetchColumn();
            if ($first) { $mainFoto = (string) $first; }
        }
        $pdo->prepare('UPDATE kost SET foto = ? WHERE id = ?')->execute([$mainFoto, $kostId]);

        if ($upErrors) { foreach ($upErrors as $m) { flash('err', $m); } }
        flash('ok', $k ? 'Kost berhasil diperbarui.' : 'Kost berhasil ditambahkan dan menunggu verifikasi admin.');
        redirect('kost-saya.php');
    }
}

$photos = $k ? kost_photos($k['id']) : [];
$latVal = $form['lat'];
$lngVal = $form['lng'];
$pageTitle = ($k ? 'Edit Kost' : 'Tambah Kost');
$pageHeading = ($k ? 'Edit Kost' : 'Tambah Kost');
$pageSub = 'Isi data kost dengan lengkap';
$active = 'kost-saya.php';
include __DIR__ . '/dash-header.php';
?>
<?php foreach ($err as $m): ?><div class="flash err"><?= e($m) ?></div><?php endforeach; ?>

<form method="post" action="<?= e(url('kost-form.php' . ($k ? '?id=' . (int) $k['id'] : ''))) ?>" enctype="multipart/form-data" class="kost-form-layout" id="kostForm">
<?= csrf_field() ?>
<div class="panel">
  <div class="panel-head"><h2>Informasi kost</h2><span class="muted small">Tanda <b>*</b> wajib diisi.</span></div>
  <div class="form-grid two">
    <div class="field"><label for="nama">Nama kost *</label><input type="text" id="nama" name="nama" value="<?= e($form['nama']) ?>" placeholder="Kost Melati Residence" required="required" /></div>
    <div class="field"><label for="harga">Harga per bulan *</label><input type="text" inputmode="numeric" id="harga" name="harga" value="<?= e($form['harga']) ?>" placeholder="Rp 1.200.000" required="required" /></div>
    <div class="field">
      <label>Tipe kost *</label>
      <div class="chip-group">
        <?php foreach (TIPE as $key => $label): ?>
        <label class="chip"><input type="radio" name="tipe" value="<?= e($key) ?>"<?= $form['tipe'] === $key ? ' checked="checked"' : '' ?> /><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="field"><label for="kamar_total">Jumlah kamar</label>
      <div class="inline-inputs">
        <input type="number" min="0" id="kamar_tersedia" name="kamar_tersedia" value="<?= (int) $form['kamar_tersedia'] ?>" />
        <span class="muted small">tersedia dari</span>
        <input type="number" min="1" id="kamar_total" name="kamar_total" value="<?= (int) $form['kamar_total'] ?>" />
        <span class="muted small">kamar</span>
      </div>
    </div>
    <div class="field"><label for="area">Area / kecamatan *</label><input type="text" id="area" name="area" value="<?= e($form['area']) ?>" placeholder="Babarsari" required="required" /></div>
    <div class="field"><label for="kota">Kota *</label><input type="text" id="kota" name="kota" value="<?= e($form['kota']) ?>" placeholder="Yogyakarta" required="required" /></div>
    <div class="field full"><label for="alamat">Alamat lengkap *</label><input type="text" id="alamat" name="alamat" value="<?= e($form['alamat']) ?>" placeholder="Jl. Babarsari No. 12, Caturtunggal, Sleman" required="required" /></div>
  </div>

  <div class="field"><label>Fasilitas</label>
    <div class="chip-group">
      <?php $aktif = array_keys(fas_list($form['fasilitas'])); foreach (FASILITAS as $key => $label): ?>
      <label class="chip"><input type="checkbox" name="fas[]" value="<?= e($key) ?>"<?= in_array($key, $aktif, true) ? ' checked="checked"' : '' ?> /><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="field"><label for="ukuran_kamar">Tipe / ukuran kamar</label><input type="text" id="ukuran_kamar" name="ukuran_kamar" value="<?= e($form['ukuran_kamar']) ?>" placeholder="3 x 4 m, kasur dan lemari" /></div>

  <div class="field">
    <label>Lokasi di peta (klik peta untuk menentukan titik kost)</label>
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <div class="map-picker">
      <div id="kostMap" class="kost-leaflet-map" role="application" aria-label="Peta pemilihan lokasi kost"></div>
    </div>
    <div class="geo-locate-row">
      <button type="button" class="btn btn-soft btn-sm" id="manualLocateBtn">&#128205; Gunakan Lokasi Saat Ini</button>
    </div>
    <p class="muted small">Tekan &ldquo;Gunakan Lokasi Saat Ini&rdquo; untuk mengambil posisi perangkat sebagai lokasi kost, atau klik peta dan geser pin untuk menentukan secara manual.</p>
    <div class="form-grid two coords">
      <div class="field"><label for="lat">Latitude</label><input type="text" id="lat" name="lat" value="<?= e($latVal) ?>" placeholder="-7.795600" /></div>
      <div class="field"><label for="lng">Longitude</label><input type="text" id="lng" name="lng" value="<?= e($lngVal) ?>" placeholder="110.369500" /></div>
    </div>
    <p class="muted small" id="geoStatus">Pilih lokasi dengan klik peta atau isi koordinat di atas.</p>
  </div>

  <div class="field"><label for="deskripsi">Deskripsi *</label><textarea id="deskripsi" name="deskripsi" rows="4" placeholder="Kost nyaman dan bersih, dekat kampus dan pusat kuliner..." required="required"><?= e($form['deskripsi']) ?></textarea></div>

  <div class="field"><label for="warna">Warna ilustrasi (jika belum ada foto)</label>
    <select id="warna" name="warna"><?php for ($i = 0; $i < 6; $i++): ?><option value="<?= $i ?>"<?= (int) $form['warna'] === $i ? ' selected="selected"' : '' ?>>Warna <?= $i + 1 ?></option><?php endfor; ?></select>
  </div>

  <div class="form-actions-row">
    <button type="submit" class="btn btn-primary">Simpan Kost</button>
    <a class="btn btn-soft" href="<?= e(url('kost-saya.php')) ?>">Batal</a>
  </div>
</div>

<div class="kost-form-side">
  <div class="panel">
    <div class="panel-head"><h2>Foto kost</h2></div>
    <label class="upload-box" for="fotoInput" id="kostDrop">
      <span class="upload-icon">&#8681;</span>
      <b>Tarik foto ke sini</b>
      <small>atau klik untuk memilih (JPG, PNG, WEBP; maks. 2 MB per foto)</small>
      <input type="file" id="fotoInput" name="foto[]" accept="image/*" multiple="multiple" class="file-hidden" onchange="previewKostPhotos(this)" />
    </label>
    <span class="file-name" id="kostFileNames">Belum ada berkas dipilih</span>
    <div class="photo-grid crop-photo-grid" id="photoPreview"></div>
     <p class="muted small">Atur pembesaran dengan slider dan geser foto untuk memilih posisi sebelum menyimpan.</p>

    <?php if ($photos || ($k && $k['foto'])): ?>
    <div class="existing-photos">
      <?php if ($k && $k['foto'] && is_file(UPLOAD_DIR . '/' . $k['foto'])): ?>
      <div class="photo-item main-photo">
        <img src="<?= e(url('uploads/' . $k['foto'])) ?>" alt="Foto utama" />
        <label class="photo-remove"><input type="checkbox" name="hapus_utama" value="1" /> Hapus utama</label>
      </div>
      <?php endif; ?>
      <?php foreach ($photos as $p): ?>
      <?php if ($k && $p['file'] === $k['foto']) { continue; } ?>
      <div class="photo-item">
        <img src="<?= e(url('uploads/' . $p['file'])) ?>" alt="Foto kost" />
        <label class="photo-remove"><input type="checkbox" name="hapus_foto[]" value="<?= (int) $p['id'] ?>" /> Hapus</label>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Status listing</h2></div>
    <?= kost_status_badge($form['status']) ?>
    <p class="muted small"><?= $form['status'] === 'aktif' ? 'Kost tampil di pencarian dan dapat dibooking.' : ($form['status'] === 'ditolak' ? 'Perbaiki data sesuai catatan admin, lalu simpan untuk mengajukan ulang.' : 'Kost tampil di pencarian setelah disetujui admin.') ?></p>
    <?php if (!empty($form['catatan_admin'])): ?><div class="info-box"><b>Catatan admin:</b> <?= e($form['catatan_admin']) ?></div><?php endif; ?>
  </div>
</div>
</form>
<script type="text/javascript" src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php include __DIR__ . '/dash-footer.php'; ?>
