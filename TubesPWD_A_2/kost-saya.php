<?php
require __DIR__ . '/functions.php';
require_pemilik();
$pdo = db();
$u = current_user();

if (is_post()) {
    csrf_check();
    if (post('aksi') === 'hapus') {
        $id = (int) post('id');
        $s = $pdo->prepare('SELECT * FROM kost WHERE id = ? AND owner_id = ?');
        $s->execute([$id, $u['id']]);
        $k = $s->fetch();
        if (!$k) {
            flash('err', 'Kost tidak ditemukan.');
        } else {
            $s = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE kost_id = ?');
            $s->execute([$id]);
            if ((int) $s->fetchColumn() > 0) {
                flash('err', 'Kost tidak dapat dihapus karena sudah memiliki data booking. Nonaktifkan atau hubungi admin.');
            } else {
                foreach (kost_photos($id) as $p) { delete_upload($p['file']); }
                delete_upload($k['foto']);
                $pdo->prepare('DELETE FROM kost WHERE id = ?')->execute([$id]);
                log_activity($u['nama'] . ' menghapus kost ' . $k['nama'], 'kost', $id);
                flash('ok', 'Kost berhasil dihapus.');
            }
        }
    }
    redirect('kost-saya.php');
}

$tab = in_array(get('tab'), ['semua', 'aktif', 'menunggu'], true) ? get('tab') : 'semua';
$q = trim((string) get('q'));
$where = ['owner_id = ?'];
$params = [$u['id']];
if ($tab === 'aktif')    { $where[] = "status = 'aktif'"; }
if ($tab === 'menunggu') { $where[] = "status = 'menunggu'"; }
if ($q !== '')           { $where[] = 'nama LIKE ?'; $params[] = '%' . $q . '%'; }
$s = $pdo->prepare('SELECT * FROM kost WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC');
$s->execute($params);
$rows = $s->fetchAll();

$s = $pdo->prepare('SELECT COUNT(*) FROM kost WHERE owner_id = ?');
$s->execute([$u['id']]);
$total = (int) $s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM kost WHERE owner_id = ? AND status = 'aktif'");
$s->execute([$u['id']]);
$totalAktif = (int) $s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM kost WHERE owner_id = ? AND status = 'menunggu'");
$s->execute([$u['id']]);
$totalMenunggu = (int) $s->fetchColumn();

$pageTitle = 'Kost Saya';
$pageHeading = 'Kost Saya';
$pageSub = 'Kelola listing kost Anda';
$active = 'kost-saya.php';
include __DIR__ . '/dash-header.php';
?>
<div class="toolbar-row">
  <div class="filter-tabs">
    <a class="tab <?= $tab === 'semua' ? 'active' : '' ?>" href="<?= e(url('kost-saya.php?tab=semua')) ?>">Semua (<?= $total ?>)</a>
    <a class="tab <?= $tab === 'aktif' ? 'active' : '' ?>" href="<?= e(url('kost-saya.php?tab=aktif')) ?>">Aktif (<?= $totalAktif ?>)</a>
    <a class="tab <?= $tab === 'menunggu' ? 'active' : '' ?>" href="<?= e(url('kost-saya.php?tab=menunggu')) ?>">Menunggu verifikasi (<?= $totalMenunggu ?>)</a>
  </div>
  <form class="search-inline" method="get" action="<?= e(url('kost-saya.php')) ?>">
    <input type="hidden" name="tab" value="<?= e($tab) ?>" />
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama kost" />
    <button type="submit" class="btn btn-soft btn-sm">Cari</button>
  </form>
  <a class="btn btn-primary btn-sm" href="<?= e(url('kost-form.php')) ?>">+ Tambah Kost</a>
</div>

<div class="panel table-panel">
  <?php if (!$rows): ?>
  <div class="empty-state"><div class="empty-icon">&#8962;</div><h3>Belum ada kost</h3><p class="muted">Tambahkan kost pertama Anda dan tunggu verifikasi admin.</p><a class="btn btn-primary" href="<?= e(url('kost-form.php')) ?>">+ Tambah Kost</a></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Kost</th><th>Tipe</th><th>Harga / bulan</th><th>Kamar</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $k): ?>
        <tr>
          <td>
            <div class="table-kost">
              <span class="table-thumb"><?php if (!empty($k['foto']) && is_file(UPLOAD_DIR . '/' . $k['foto'])): ?><img src="<?= e(url('uploads/' . $k['foto'])) ?>" alt="" /><?php else: ?><?= room_div($k['warna']) ?><?php endif; ?></span>
              <span><b><?= e($k['nama']) ?></b><small><?= e($k['area']) ?>, <?= e($k['kota']) ?></small></span>
            </div>
          </td>
          <td><?= e(TIPE[$k['tipe']] ?? $k['tipe']) ?></td>
          <td><b class="text-primary"><?= rp($k['harga']) ?></b></td>
          <td><?= (int) $k['kamar_tersedia'] ?> / <?= (int) $k['kamar_total'] ?> tersedia</td>
          <td><?= kost_status_badge($k['status']) ?><?php if ($k['status'] === 'ditolak' && $k['catatan_admin'] !== ''): ?><div class="muted small"><?= e($k['catatan_admin']) ?></div><?php endif; ?></td>
          <td class="nowrap">
            <a class="btn btn-outline btn-xs" href="<?= e(url('kost-form.php?id=' . (int) $k['id'])) ?>">Edit</a>
            <form method="post" action="<?= e(url('kost-saya.php')) ?>" class="inline-form" onsubmit="return confirm('Hapus kost ini?')"><?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus" /><input type="hidden" name="id" value="<?= (int) $k['id'] ?>" />
              <button type="submit" class="btn btn-outline-danger btn-xs">Hapus</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
