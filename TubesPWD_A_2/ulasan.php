<?php
require __DIR__ . '/functions.php';
require_pemilik();
$pdo = db();
$u = current_user();

if (is_post()) {
    csrf_check();
    $id = (int) post('id');
    $aksi = (string) post('aksi');
    $s = $pdo->prepare('SELECT r.*, k.nama AS kost_nama FROM reviews r JOIN kost k ON k.id = r.kost_id WHERE r.id = ? AND k.owner_id = ?');
    $s->execute([$id, $u['id']]);
    $r = $s->fetch();
    if (!$r) {
        flash('err', 'Ulasan tidak ditemukan.');
    } elseif ($aksi === 'balas') {
        $balasan = trim((string) post('balasan'));
        if (mb_strlen($balasan) < 3 || mb_strlen($balasan) > 500) {
            flash('err', 'Balasan harus 3 sampai 500 karakter.');
        } else {
            $pdo->prepare('UPDATE reviews SET balasan = ? WHERE id = ?')->execute([$balasan, $id]);
            log_activity($u['nama'] . ' membalas ulasan pada ' . $r['kost_nama'], 'review', $id);
            flash('ok', 'Balasan berhasil disimpan.');
        }
    } elseif ($aksi === 'lapor') {
        $pdo->prepare("UPDATE reviews SET reported = 1, alasan_laporan = 'Dilaporkan pemilik' WHERE id = ?")->execute([$id]);
        log_activity($u['nama'] . ' melaporkan ulasan pada ' . $r['kost_nama'], 'review', $id);
        flash('ok', 'Ulasan dilaporkan ke admin untuk ditinjau.');
    }
    redirect('ulasan.php');
}

$kostFilter = (int) get('kost_id');
$where = ['k.owner_id = ?'];
$params = [$u['id']];
if ($kostFilter) { $where[] = 'r.kost_id = ?'; $params[] = $kostFilter; }
$s = $pdo->prepare('SELECT r.*, k.nama AS kost_nama, u.foto AS user_foto FROM reviews r JOIN kost k ON k.id = r.kost_id
                    LEFT JOIN users u ON u.id = r.user_id
                    WHERE ' . implode(' AND ', $where) . ' ORDER BY r.created_at DESC, r.id DESC LIMIT 100');
$s->execute($params);
$rows = $s->fetchAll();

$s = $pdo->prepare('SELECT k.id, k.nama FROM kost k WHERE k.owner_id = ? ORDER BY k.nama');
$s->execute([$u['id']]);
$myKost = $s->fetchAll();

$avg = 0;
$reported = 0;
foreach ($rows as $r) {
    $avg += (int) $r['rating'];
    if ($r['reported']) { $reported++; }
}
$avg = count($rows) ? $avg / count($rows) : 0;

$pageTitle = 'Ulasan';
$pageHeading = 'Ulasan';
$pageSub = 'Lihat dan balas ulasan penghuni';
$active = 'ulasan.php';
include __DIR__ . '/dash-header.php';
?>
<div class="stat-grid three">
  <div class="stat-card"><span>Total ulasan</span><b><?= count($rows) ?></b><small class="delta up">dari <?= count($myKost) ?> kost</small></div>
  <div class="stat-card"><span>Rating rata-rata</span><b><?= number_format($avg, 1, ',', '.') ?> / 5</b><small class="delta up">&#9733; kepuasan penghuni</small></div>
  <div class="stat-card"><span>Dilaporkan</span><b><?= $reported ?></b><small class="delta <?= $reported ? 'warn' : 'up' ?>"><?= $reported ? 'Menunggu tinjauan admin' : 'Tidak ada laporan' ?></small></div>
</div>

<div class="toolbar-row">
  <form class="search-inline" method="get" action="<?= e(url('ulasan.php')) ?>">
    <select name="kost_id" onchange="this.form.submit()">
      <option value="0">Semua kost</option>
      <?php foreach ($myKost as $mk): ?><option value="<?= (int) $mk['id'] ?>"<?= $kostFilter === (int) $mk['id'] ? ' selected="selected"' : '' ?>><?= e($mk['nama']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>

<div class="review-list">
  <?php if (!$rows): ?>
  <div class="panel empty-state"><div class="empty-icon">&#9733;</div><h3>Belum ada ulasan</h3><p class="muted">Ulasan dari penghuni akan muncul di sini.</p></div>
  <?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <div class="panel review-card">
    <div class="review-card-head">
      <div class="table-user">
        <?= avatar_html(['nama' => $r['nama'], 'foto' => $r['user_foto']], 'av av-sm') ?>
        <span><b><?= e($r['nama']) ?></b><small><?= e($r['kost_nama']) ?> &middot; <span class="stars"><?= str_repeat('&#9733;', (int) $r['rating']) ?><span class="muted"><?= str_repeat('&#9734;', 5 - (int) $r['rating']) ?></span></span></small></span>
      </div>
      <div class="review-flags">
        <?php if ($r['reported']): ?><span class="badge b-danger">Dilaporkan</span><?php endif; ?>
        <?php if ($r['status'] === 'disembunyikan'): ?><span class="badge b-nonaktif">Disembunyikan admin</span><?php endif; ?>
      </div>
    </div>
    <p class="review-text">"<?= e($r['komentar']) ?>"</p>
    <?php if ($r['balasan'] !== ''): ?><div class="review-reply"><b>Balasan Anda:</b> <?= e($r['balasan']) ?></div><?php endif; ?>
    <div class="review-actions">
      <form method="post" action="<?= e(url('ulasan.php')) ?>" class="reply-form"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="balas" /><input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
        <input type="text" name="balasan" value="<?= e($r['balasan']) ?>" placeholder="Tulis balasan untuk penghuni..." maxlength="500" />
        <button type="submit" class="btn btn-soft btn-xs">Balas</button>
      </form>
      <?php if (!$r['reported']): ?>
      <form method="post" action="<?= e(url('ulasan.php')) ?>" class="inline-form"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="lapor" /><input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
        <button type="submit" class="btn btn-outline-danger btn-xs">Laporkan</button>
      </form>
      <?php endif; ?>
      <span class="muted small"><?= e(time_ago($r['created_at'])) ?></span>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
