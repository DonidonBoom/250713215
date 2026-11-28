<?php
require __DIR__ . '/functions.php';
require_admin();
$pdo = db();

if (is_post()) {
    csrf_check();
    $id = (int) post('id');
    $aksi = (string) post('aksi');
    $s = $pdo->prepare('SELECT r.*, k.nama AS kost_nama FROM reviews r JOIN kost k ON k.id = r.kost_id WHERE r.id = ?');
    $s->execute([$id]);
    $r = $s->fetch();
    if (!$r) {
        flash('err', 'Ulasan tidak ditemukan.');
    } elseif ($aksi === 'sembunyikan') {
        $pdo->prepare("UPDATE reviews SET status = 'disembunyikan', reported = 0 WHERE id = ?")->execute([$id]);
        log_activity('Admin menyembunyikan ulasan pada ' . $r['kost_nama'], 'review', $id);
        flash('ok', 'Ulasan disembunyikan dari halaman publik.');
    } elseif ($aksi === 'tampilkan') {
        $pdo->prepare("UPDATE reviews SET status = 'tampil' WHERE id = ?")->execute([$id]);
        log_activity('Admin menampilkan ulasan pada ' . $r['kost_nama'], 'review', $id);
        flash('ok', 'Ulasan ditampilkan kembali.');
    } elseif ($aksi === 'abaikan') {
        $pdo->prepare("UPDATE reviews SET reported = 0, alasan_laporan = '' WHERE id = ?")->execute([$id]);
        log_activity('Admin mengabaikan laporan ulasan pada ' . $r['kost_nama'], 'review', $id);
        flash('ok', 'Laporan ulasan diabaikan.');
    } elseif ($aksi === 'hapus') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        log_activity('Admin menghapus ulasan pada ' . $r['kost_nama'], 'review', $id);
        flash('ok', 'Ulasan dihapus.');
    }
    redirect('admin-ulasan.php?tab=' . urlencode((string) get('tab', 'dilaporkan')));
}

$tab = in_array(get('tab'), ['dilaporkan', 'semua', 'disembunyikan'], true) ? get('tab') : 'dilaporkan';
$counts = [
    'dilaporkan'   => (int) $pdo->query('SELECT COUNT(*) FROM reviews WHERE reported = 1')->fetchColumn(),
    'semua'        => (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn(),
    'disembunyikan'=> (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'disembunyikan'")->fetchColumn(),
];
$where = '1=1';
if ($tab === 'dilaporkan')    { $where = 'r.reported = 1'; }
if ($tab === 'disembunyikan') { $where = "r.status = 'disembunyikan'"; }
$rows = $pdo->query('SELECT r.*, k.nama AS kost_nama, u.foto AS user_foto
                     FROM reviews r JOIN kost k ON k.id = r.kost_id LEFT JOIN users u ON u.id = r.user_id
                     WHERE ' . $where . ' ORDER BY r.created_at DESC, r.id DESC LIMIT 100')->fetchAll();

$pageTitle = 'Review Ulasan';
$pageHeading = 'Review Ulasan';
$pageSub = 'Tinjau ulasan yang dilaporkan pengguna';
$active = 'admin-ulasan.php';
include __DIR__ . '/dash-header.php';
?>
<div class="tabs-row">
  <a class="tab <?= $tab === 'dilaporkan' ? 'active' : '' ?>" href="<?= e(url('admin-ulasan.php?tab=dilaporkan')) ?>">Dilaporkan (<?= $counts['dilaporkan'] ?>)</a>
  <a class="tab <?= $tab === 'semua' ? 'active' : '' ?>" href="<?= e(url('admin-ulasan.php?tab=semua')) ?>">Semua ulasan (<?= $counts['semua'] ?>)</a>
  <a class="tab <?= $tab === 'disembunyikan' ? 'active' : '' ?>" href="<?= e(url('admin-ulasan.php?tab=disembunyikan')) ?>">Disembunyikan (<?= $counts['disembunyikan'] ?>)</a>
</div>

<div class="review-list">
  <?php if (!$rows): ?>
  <div class="panel empty-state"><div class="empty-icon">&#9733;</div><h3>Tidak ada ulasan</h3><p class="muted">Tidak ada ulasan pada kategori ini.</p></div>
  <?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <div class="panel review-card">
    <div class="review-card-head">
      <div class="table-user">
        <?= avatar_html(['nama' => $r['nama'], 'foto' => $r['user_foto']], 'av av-sm') ?>
        <span><b><?= e($r['nama']) ?></b><small><?= e($r['kost_nama']) ?> &middot; <span class="stars"><?= str_repeat('&#9733;', (int) $r['rating']) ?></span></small></span>
      </div>
      <div class="review-flags">
        <?php if ($r['reported']): ?><span class="badge b-danger">Dilaporkan: <?= e($r['alasan_laporan'] ?: 'Tanpa alasan') ?></span><?php endif; ?>
        <?php if ($r['status'] === 'disembunyikan'): ?><span class="badge b-nonaktif">Disembunyikan</span><?php endif; ?>
      </div>
    </div>
    <p class="review-text">"<?= e($r['komentar']) ?>"</p>
    <?php if ($r['balasan'] !== ''): ?><div class="review-reply"><b>Balasan pemilik:</b> <?= e($r['balasan']) ?></div><?php endif; ?>
    <div class="review-actions">
      <form method="post" action="<?= e(url('admin-ulasan.php?tab=' . $tab)) ?>" class="inline-form"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
        <button type="submit" name="aksi" value="<?= $r['status'] === 'tampil' ? 'sembunyikan' : 'tampilkan' ?>" class="btn btn-outline btn-xs"><?= $r['status'] === 'tampil' ? 'Sembunyikan' : 'Tampilkan' ?></button>
      </form>
      <form method="post" action="<?= e(url('admin-ulasan.php?tab=' . $tab)) ?>" class="inline-form" onsubmit="return confirm('Hapus ulasan ini?')"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
        <button type="submit" name="aksi" value="hapus" class="btn btn-outline-danger btn-xs">Hapus</button>
      </form>
      <?php if ($r['reported']): ?>
      <form method="post" action="<?= e(url('admin-ulasan.php?tab=' . $tab)) ?>" class="inline-form"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
        <button type="submit" name="aksi" value="abaikan" class="btn btn-soft btn-xs">Abaikan</button>
      </form>
      <?php endif; ?>
      <span class="muted small"><?= e(time_ago($r['created_at'])) ?></span>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
