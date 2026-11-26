<?php
require 'koneksi.php';
$judul = 'Cari Kost';
$aktif = 'cari';

$daftar_tipe = array('putra', 'putri', 'campur', 'eksklusif');
$daftar_fas  = array('WiFi', 'AC', 'Kamar mandi dalam', 'Parkir', 'Dapur');
$urut_sql    = array('pop' => 'jumlah_ulasan DESC', 'lo' => 'harga ASC', 'hi' => 'harga DESC');

// 1. Ambil pilihan filter dari URL (?tipe=putri&kota=Jakarta&...)
$tipe  = ambil_get('tipe');
$kota  = ambil_get('kota');
$min   = (int)ambil_get('min');
$max   = (int)ambil_get('max');
$ready = isset($_GET['ready']);
$urut  = ambil_get('urut');
if (!isset($urut_sql[$urut])) { $urut = 'pop'; }
$fas_pilih = array_intersect($daftar_fas, array_filter((array)(isset($_GET['fas']) ? $_GET['fas'] : array()), 'is_string'));

// 2. Susun query: setiap filter yang diisi menambah satu kondisi WHERE
$where = array();
$param = array();
if (in_array($tipe, $daftar_tipe)) { $where[] = 'tipe = ?';  $param[] = $tipe; }
if ($kota !== '')                  { $where[] = 'kota = ?';  $param[] = $kota; }
if ($min > 0)                      { $where[] = 'harga >= ?'; $param[] = $min; }
if ($max > 0)                      { $where[] = 'harga <= ?'; $param[] = $max; }
if ($ready)                        { $where[] = 'kamar_tersedia > 0'; }
foreach ($fas_pilih as $f)         { $where[] = 'FIND_IN_SET(?, fasilitas)'; $param[] = $f; }

$sql = 'SELECT * FROM kost';
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY ' . $urut_sql[$urut];

$hasil       = q($sql, $param)->fetchAll();
$favs        = daftar_favorit();
$daftar_kota = q('SELECT DISTINCT kota FROM kost ORDER BY kota')->fetchAll();

include 'header.php';
?>
<form action="cari.php" method="get">
<div class="in two">

  <div class="fp" id="fp">
    <h3>Filter</h3>
    <div class="two2">
      <div><label for="min">Harga min</label><input type="text" id="min" name="min" value="<?= $min ? $min : '' ?>" /></div>
      <div><label for="mx">Harga maks</label><input type="text" id="mx" name="max" value="<?= $max ? $max : '' ?>" /></div>
    </div>
    <div>
      <label for="tipe">Tipe kost</label>
      <select id="tipe" name="tipe">
        <option value="">Semua tipe</option>
<?php foreach ($daftar_tipe as $t) { ?>
        <option value="<?= $t ?>"<?= $tipe == $t ? ' selected="selected"' : '' ?>><?= ucfirst($t) ?></option>
<?php } ?>
      </select>
    </div>
    <div>
      <label>Fasilitas</label>
<?php foreach ($daftar_fas as $f) { ?>
      <label class="ck"><input type="checkbox" name="fas[]" value="<?= e($f) ?>"<?= in_array($f, $fas_pilih) ? ' checked="checked"' : '' ?> /> <?= e($f) ?></label>
<?php } ?>
    </div>
    <div>
      <label for="kota">Lokasi</label>
      <select id="kota" name="kota">
        <option value="">Semua kota</option>
<?php foreach ($daftar_kota as $r) { ?>
        <option value="<?= e($r['kota']) ?>"<?= $kota == $r['kota'] ? ' selected="selected"' : '' ?>><?= e($r['kota']) ?></option>
<?php } ?>
      </select>
    </div>
    <div><label class="ck"><input type="checkbox" name="ready" value="1"<?= $ready ? ' checked="checked"' : '' ?> /> Hanya kamar tersedia</label></div>
    <button type="submit" class="btn w">Terapkan Filter</button>
    <a class="btn g w" href="cari.php">Reset Filter</a>
  </div>

  <div>
    <div class="rh">
      <div><h2>Hasil Pencarian Kost</h2><p class="mut"><span id="jml"><?= count($hasil) ?></span> kost ditemukan</p></div>
      <select id="srt" name="urut" onchange="this.form.submit()">
        <option value="pop"<?= $urut == 'pop' ? ' selected="selected"' : '' ?>>Terpopuler</option>
        <option value="lo"<?= $urut == 'lo' ? ' selected="selected"' : '' ?>>Harga termurah</option>
        <option value="hi"<?= $urut == 'hi' ? ' selected="selected"' : '' ?>>Harga termahal</option>
      </select>
    </div>
<?php if (!$hasil) { ?>
    <p class="mut">Tidak ada kost yang cocok. Coba ubah atau reset filter.</p>
<?php } ?>
    <div class="grid g2" id="grid">
<?php foreach ($hasil as $k) { kartu($k, $favs); } ?>
    </div>
  </div>

</div>
</form>
<?php include 'footer.php'; ?>
