<?php
require __DIR__ . '/functions.php';
$pdo  = db();
$favs = fav_ids();

$min   = num_param(get('min'));
$mx    = num_param(get('mx') !== '' ? get('mx') : get('max'));
$tipe  = array_values(array_intersect((array) get('tipe', []), array_keys(TIPE)));
$fas   = array_values(array_intersect((array) get('fas', []), array_keys(FASILITAS)));
$kotas = kota_list();
$lok   = is_string(get('lok')) && in_array(get('lok'), $kotas, true) ? get('lok') : '';
$ready = !empty($_GET['ready']);
$tgl   = valid_date(get('tgl'));
$srt   = in_array(get('srt'), ['pop', 'lo', 'hi', 'near'], true) ? get('srt') : 'pop';

$lat = get('lat');
$lng = get('lng');
$near = !empty($_GET['near']) && is_numeric($lat) && is_numeric($lng)
    && (float) $lat >= -90 && (float) $lat <= 90 && (float) $lng >= -180 && (float) $lng <= 180;
if ($near) {
    $lat = (float) $lat;
    $lng = (float) $lng;
    if ($srt === 'pop') { $srt = 'near'; }
}
if ($srt === 'near' && !$near) { $srt = 'pop'; }

$where = ["k.status = 'aktif'"];
$params = [];
if ($min > 0)  { $where[] = 'k.harga >= ?'; $params[] = $min; }
if ($mx > 0)   { $where[] = 'k.harga <= ?'; $params[] = $mx; }
if ($tipe)     { $where[] = 'k.tipe IN (' . implode(',', array_fill(0, count($tipe), '?')) . ')'; $params = array_merge($params, $tipe); }
foreach ($fas as $f) { $where[] = 'FIND_IN_SET(?, k.fasilitas)'; $params[] = $f; }
if ($lok !== '') { $where[] = 'k.kota = ?'; $params[] = $lok; }
if ($ready)      { $where[] = 'k.kamar_tersedia > 0'; }

$select = 'SELECT k.*';
$selectParams = [];
if ($near) {
    $select .= ', (6371 * ACOS(LEAST(1, COS(RADIANS(?)) * COS(RADIANS(k.lat)) * COS(RADIANS(k.lng) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(k.lat))))) AS jarak';
    $selectParams = [$lat, $lng, $lat];
}
$order = 'k.jumlah_ulasan DESC, k.id';
if ($srt === 'lo') { $order = 'k.harga ASC, k.id'; }
if ($srt === 'hi') { $order = 'k.harga DESC, k.id'; }
if ($srt === 'near') { $order = 'jarak IS NULL, jarak ASC, k.id'; }

$sql = $select . ' FROM kost k WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order;
$s = $pdo->prepare($sql);
$s->execute(array_merge($selectParams, $params));
$rows = $s->fetchAll();

$q = $tgl ? '&tgl=' . $tgl : '';

$pageTitle = 'Cari Kost - Kost.In';
$active    = 'cari';
include __DIR__ . '/header.php';
?>
<div class="container search-layout">
  <form class="filter-card" id="filterForm" method="get" action="<?= e(url('cari.php')) ?>">
    <div class="filter-head">
      <h3>Filter</h3>
      <button type="button" class="filter-close" onclick="toggleFilter()">&#10005;</button>
    </div>
    <?php if ($tgl): ?><input type="hidden" name="tgl" value="<?= e($tgl) ?>" /><?php endif; ?>
    <input type="hidden" name="srt" id="srtInput" value="<?= e($srt) ?>" />
    <input type="hidden" name="near" id="nearInput" value="<?= $near ? '1' : '' ?>" />
    <input type="hidden" name="lat" id="latInput" value="<?= $near ? e((string) $lat) : '' ?>" />
    <input type="hidden" name="lng" id="lngInput" value="<?= $near ? e((string) $lng) : '' ?>" />

    <div class="filter-group">
      <label class="filter-label">Harga</label>
      <div class="price-row">
        <input type="text" inputmode="numeric" id="min" name="min" placeholder="Rp 0" value="<?= $min ?: '' ?>" onchange="this.form.submit()" />
        <span class="price-dash" aria-hidden="true">&ndash;</span>
        <input type="text" inputmode="numeric" id="mx" name="mx" placeholder="Rp 2.500.000" value="<?= $mx ?: '' ?>" onchange="this.form.submit()" />
      </div>
    </div>

    <div class="filter-group">
      <label class="filter-label">Tipe kost</label>
      <div class="chip-group">
        <?php foreach (TIPE as $key => $label): ?>
        <label class="chip"><input type="checkbox" name="tipe[]" value="<?= e($key) ?>"<?= in_array($key, $tipe, true) ? ' checked="checked"' : '' ?> onchange="this.form.submit()" /><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="filter-group">
      <label class="filter-label">Fasilitas</label>
      <div class="chip-group">
        <?php foreach (['wifi', 'ac', 'kmd', 'parkir', 'dapur'] as $key): ?>
        <label class="chip"><input type="checkbox" name="fas[]" value="<?= e($key) ?>"<?= in_array($key, $fas, true) ? ' checked="checked"' : '' ?> onchange="this.form.submit()" /><span><?= e(FASILITAS[$key]) ?></span></label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="filter-group">
      <label class="filter-label" for="fl">Lokasi</label>
      <select id="fl" name="lok" onchange="this.form.submit()">
        <option value="">Semua kota</option>
        <?php foreach ($kotas as $kota): ?><option value="<?= e($kota) ?>"<?= $kota === $lok ? ' selected="selected"' : '' ?>><?= e($kota) ?></option><?php endforeach; ?>
      </select>
    </div>

    <label class="toggle-row"><input type="checkbox" name="ready" value="1"<?= $ready ? ' checked="checked"' : '' ?> onchange="this.form.submit()" /><span>Hanya kamar tersedia</span></label>

    <div class="geo-row">
      <button type="button" class="btn btn-soft btn-sm btn-block" onclick="useMyLocation('filterForm')">&#128205; Gunakan lokasi saya</button>
      <p class="geo-note" id="geoNote"><?= $near ? 'Diurutkan dari lokasi Anda.' : 'Temukan kost terdekat dari posisi Anda.' ?></p>
    </div>

    <a class="btn btn-soft btn-block" href="<?= e(url('cari.php')) ?>">Reset Filter</a>
    <button type="submit" class="btn btn-primary btn-block">Terapkan</button>
    <noscript><p class="muted small">Aktifkan JavaScript untuk filter otomatis.</p></noscript>
  </form>

  <div class="search-results">
    <div class="results-head">
      <div>
        <h2>Hasil Pencarian Kost</h2>
        <p class="muted"><span id="jml"><?= count($rows) ?></span> kost ditemukan<?= $near ? ' &middot; diurutkan berdasarkan jarak' : '' ?></p>
      </div>
      <div class="results-tools">
        <button type="button" class="btn btn-soft btn-sm filter-toggle" onclick="toggleFilter()">Filter</button>
        <select class="sort-select" onchange="document.getElementById('srtInput').value=this.value;document.getElementById('filterForm').submit();">
          <option value="pop"<?= $srt === 'pop' ? ' selected="selected"' : '' ?>>Terpopuler</option>
          <option value="near"<?= $srt === 'near' ? ' selected="selected"' : '' ?>>Terdekat</option>
          <option value="lo"<?= $srt === 'lo' ? ' selected="selected"' : '' ?>>Harga termurah</option>
          <option value="hi"<?= $srt === 'hi' ? ' selected="selected"' : '' ?>>Harga termahal</option>
        </select>
      </div>
    </div>
    <?php if (!$rows): ?>
    <div class="panel empty-state"><h3>Tidak ada kost yang cocok</h3><p class="muted">Coba ubah harga, tipe, fasilitas, atau reset filter.</p><a class="btn btn-primary" href="<?= e(url('cari.php')) ?>">Reset Filter</a></div>
    <?php endif; ?>
    <div class="card-grid two-col" id="grid">
      <?php foreach ($rows as $k) { render_card($k, $favs, $q, isset($k['jarak']) ? $k['jarak'] : null); } ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
