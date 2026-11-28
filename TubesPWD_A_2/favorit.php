<?php
require __DIR__ . '/functions.php';
require_login('favorit.php');
$u = current_user();
$s = db()->prepare("SELECT k.* FROM favorites f JOIN kost k ON k.id = f.kost_id WHERE f.user_id = ? AND k.status = 'aktif' ORDER BY f.created_at DESC");
$s->execute([$u['id']]);
$rows = $s->fetchAll();
$favs = array_map(function ($k) { return (int) $k['id']; }, $rows);

$pageTitle = 'Kost Favorit - Kost.In';
$active    = 'favorit';
include __DIR__ . '/header.php';
?>
<div class="container section">
  <div class="page-heading">
    <h1>Kost Favorit</h1>
    <p class="muted" id="favCount"><?= count($rows) ?> kost tersimpan</p>
  </div>
  <div class="empty-state panel" id="favEmpty"<?= $rows ? ' style="display:none"' : '' ?>>
    <div class="empty-icon">&#9829;</div>
    <h3>Belum ada favorit</h3>
    <p class="muted">Klik ikon hati pada kost yang kamu suka untuk menyimpannya di sini.</p>
    <a class="btn btn-primary" href="<?= e(url('cari.php')) ?>">Cari Kost</a>
  </div>
  <div class="card-grid three-col" id="grid">
    <?php foreach ($rows as $k) { render_card($k, $favs, '', null, 'fav'); } ?>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
