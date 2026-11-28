<?php
require __DIR__ . '/functions.php';
require_admin();
$pdo = db();

$status = in_array(get('status'), ['menunggu', 'aktif', 'ditolak'], true) ? get('status') : 'menunggu';

if (is_post()) {
    csrf_check();
    $id  = (int) post('id');
    $aksi = (string) post('aksi');
    $catatan = trim((string) post('catatan'));
    $k = get_kost($id);
    if (!$k) {
        flash('err', 'Kost tidak ditemukan.');
    } elseif (!in_array($aksi, ['setuju', 'tolak'], true)) {
        flash('err', 'Aksi tidak valid.');
    } else {
        $newStatus = $aksi === 'setuju' ? 'aktif' : 'ditolak';
        $pdo->prepare('UPDATE kost SET status = ?, catatan_admin = ? WHERE id = ?')
            ->execute([$newStatus, mb_substr($catatan, 0, 255), $id]);
        log_activity('Admin ' . ($aksi === 'setuju' ? 'menyetujui' : 'menolak') . ' ' . $k['nama'], 'kost', $id);
        flash('ok', $aksi === 'setuju' ? 'Kost berhasil disetujui dan tampil di pencarian.' : 'Pengajuan kost ditolak.');
    }
    redirect('admin-verifikasi.php?status=' . urlencode($status) . '&id=' . $id);
}

$counts = [
    'menunggu' => (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status = 'menunggu'")->fetchColumn(),
    'aktif'    => (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status = 'aktif'")->fetchColumn(),
    'ditolak'  => (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status = 'ditolak'")->fetchColumn(),
];
$tabs = ['menunggu' => 'Menunggu', 'aktif' => 'Disetujui', 'ditolak' => 'Ditolak'];

$s = $pdo->prepare('SELECT k.*, u.nama AS owner_nama,
                    (SELECT COUNT(*) FROM kost_photos p WHERE p.kost_id = k.id) AS foto_count
                    FROM kost k LEFT JOIN users u ON u.id = k.owner_id
                    WHERE k.status = ? ORDER BY k.created_at DESC, k.id DESC');
$s->execute([$status]);
$rows = $s->fetchAll();

$selectedId = (int) get('id');
if (!$selectedId && $rows) { $selectedId = (int) $rows[0]['id']; }
$sel = $selectedId ? get_kost($selectedId) : null;

$pageTitle = 'Verifikasi Kost';
$pageHeading = 'Verifikasi Kost';
$pageSub = 'Periksa listing sebelum tampil di pencarian';
$active = 'admin-verifikasi.php';
include __DIR__ . '/dash-header.php';
?>
<div class="tabs-row">
  <?php foreach ($tabs as $key => $label): ?>
  <a class="tab <?= $status === $key ? 'active' : '' ?>" href="<?= e(url('admin-verifikasi.php?status=' . $key)) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
  <?php endforeach; ?>
</div>

<div class="dash-grid content-side">
  <div class="panel table-panel">
    <?php if (!$rows): ?>
    <div class="empty-state"><div class="empty-icon">&#10003;</div><h3>Tidak ada pengajuan</h3><p class="muted">Belum ada kost dengan status ini.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table verif-table">
        <thead><tr><th>Kost</th><th>Pemilik</th><th>Diajukan</th><th>Foto</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $k): ?>
          <tr class="<?= (int) $k['id'] === $selectedId ? 'selected' : '' ?>">
            <td>
              <a class="table-kost" href="<?= e(url('admin-verifikasi.php?status=' . $status . '&id=' . (int) $k['id'])) ?>">
                <span class="table-thumb"><?php if (!empty($k['foto']) && is_file(UPLOAD_DIR . '/' . $k['foto'])): ?><img src="<?= e(url('uploads/' . $k['foto'])) ?>" alt="" /><?php else: ?><?= room_div($k['warna']) ?><?php endif; ?></span>
                <span><b><?= e($k['nama']) ?></b><small><?= e($k['area']) ?>, <?= e($k['kota']) ?></small></span>
              </a>
            </td>
            <td><?= e($k['owner_nama'] ?: '-') ?></td>
            <td><?= e(time_ago($k['created_at'])) ?></td>
            <td><?= (int) $k['foto_count'] > 0 ? (int) $k['foto_count'] . ' foto' : 'Ilustrasi' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <div class="panel detail-side-panel">
    <h2>Detail pengajuan</h2>
    <?php if ($sel): ?>
    <div class="review-photo">
      <?php if (!empty($sel['foto']) && is_file(UPLOAD_DIR . '/' . $sel['foto'])): ?><img src="<?= e(url('uploads/' . $sel['foto'])) ?>" alt="<?= e($sel['nama']) ?>" />
      <?php else: ?><?= room_div($sel['warna']) ?><?php endif; ?>
    </div>
    <h3><?= e($sel['nama']) ?></h3>
    <p class="muted small"><?= e(TIPE[$sel['tipe']] ?? $sel['tipe']) ?> &middot; <?= rp($sel['harga']) ?> / bulan</p>
    <div class="detail-info">
      <span>Pemilik</span><b><?= e($sel['owner_nama'] ?: '-') ?><?= $sel['owner_telepon'] ? ' - ' . e($sel['owner_telepon']) : '' ?></b>
      <span>Alamat</span><b><?= e($sel['alamat'] ?: $sel['area'] . ', ' . $sel['kota']) ?></b>
      <span>Kamar</span><b><?= (int) $sel['kamar_tersedia'] ?> / <?= (int) $sel['kamar_total'] ?> tersedia</b>
      <span>Status</span><b><?= kost_status_badge($sel['status']) ?></b>
    </div>
    <?php if ($sel['catatan_admin'] !== ''): ?><div class="info-box"><b>Catatan admin:</b> <?= e($sel['catatan_admin']) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('admin-verifikasi.php?status=' . $status . '&id=' . (int) $sel['id'])) ?>" class="verify-form"><?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $sel['id'] ?>" />
      <div class="field"><label for="catatan">Catatan untuk pemilik (opsional)</label><textarea id="catatan" name="catatan" rows="3" placeholder="Tulis alasan jika ditolak"><?= e($sel['status'] === 'ditolak' ? $sel['catatan_admin'] : '') ?></textarea></div>
      <button type="submit" name="aksi" value="setuju" class="btn btn-success btn-block">Setujui Kost</button>
      <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-block">Tolak Pengajuan</button>
    </form>
    <a class="btn btn-soft btn-block btn-sm" href="<?= e(url('detail.php?id=' . (int) $sel['id'])) ?>" target="_blank" rel="noopener">Lihat halaman publik</a>
    <?php else: ?>
    <div class="empty-state"><p class="muted">Pilih salah satu pengajuan untuk melihat detail.</p></div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
