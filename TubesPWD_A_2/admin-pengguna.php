<?php
require __DIR__ . '/functions.php';
require_admin();
$pdo = db();
$me = current_user();

if (is_post()) {
    csrf_check();
    $aksi = (string) post('aksi');

    if ($aksi === 'simpan') {
        $id       = (int) post('id');
        $nama     = trim((string) post('nama'));
        $username = strtolower(trim((string) post('username')));
        $email    = strtolower(trim((string) post('email')));
        $telepon  = trim((string) post('telepon'));
        $role     = (string) post('role');
        $status   = post('status') === 'nonaktif' ? 'nonaktif' : 'aktif';
        $pw       = (string) post('password');
        $err = [];

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) { $err[] = 'Nama harus 2 sampai 100 karakter.'; }
        if (!preg_match('/^[a-z0-9_]{3,30}$/', $username))  { $err[] = 'Username tidak valid.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))      { $err[] = 'Format email tidak valid.'; }
        if (!preg_match('/^[0-9+\-\s()]{8,25}$/', $telepon)) { $err[] = 'Nomor telepon tidak valid.'; }
        if (!isset(ROLE[$role]))                             { $err[] = 'Peran tidak valid.'; }
        if ($id === 0 && strlen($pw) < 8)                    { $err[] = 'Password minimal 8 karakter untuk pengguna baru.'; }
        if ($pw !== '' && strlen($pw) < 8)                   { $err[] = 'Password minimal 8 karakter.'; }
        if ($id === (int) $me['id'] && ($role !== 'admin' || $status !== 'aktif')) { $err[] = 'Anda tidak dapat menurunkan atau menonaktifkan akun sendiri.'; }

        if (!$err) {
            $s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
            $s->execute([$username, $id]);
            if ($s->fetchColumn() > 0) { $err[] = 'Username sudah dipakai.'; }
            $s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
            $s->execute([$email, $id]);
            if ($s->fetchColumn() > 0) { $err[] = 'Email sudah dipakai.'; }
        }

        if ($err) {
            foreach ($err as $m) { flash('err', $m); }
            redirect('admin-pengguna.php?' . ($id ? 'edit=' . $id : 'baru=1'));
        }

        if ($id) {
            if ($pw !== '') {
                $pdo->prepare('UPDATE users SET nama=?, username=?, email=?, telepon=?, role=?, status=?, password=? WHERE id=?')
                    ->execute([$nama, $username, $email, $telepon, $role, $status, password_hash($pw, PASSWORD_DEFAULT), $id]);
            } else {
                $pdo->prepare('UPDATE users SET nama=?, username=?, email=?, telepon=?, role=?, status=? WHERE id=?')
                    ->execute([$nama, $username, $email, $telepon, $role, $status, $id]);
            }
            log_activity('Admin memperbarui pengguna ' . $nama, 'user', $id);
            flash('ok', 'Data pengguna diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO users (nama, username, email, telepon, password, role, status) VALUES (?,?,?,?,?,?,?)')
                ->execute([$nama, $username, $email, $telepon, password_hash($pw, PASSWORD_DEFAULT), $role, $status]);
            $nid = (int) $pdo->lastInsertId();
            log_activity('Admin menambahkan pengguna ' . $nama, 'user', $nid);
            flash('ok', 'Pengguna baru berhasil ditambahkan.');
        }
        redirect('admin-pengguna.php');
    }

    if ($aksi === 'toggle') {
        $id = (int) post('id');
        if ($id === (int) $me['id']) {
            flash('err', 'Anda tidak dapat menonaktifkan akun sendiri.');
        } else {
            $s = $pdo->prepare('SELECT nama, status FROM users WHERE id = ?');
            $s->execute([$id]);
            $row = $s->fetch();
            if ($row) {
                $new = $row['status'] === 'aktif' ? 'nonaktif' : 'aktif';
                $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$new, $id]);
                log_activity('Admin ' . ($new === 'aktif' ? 'mengaktifkan' : 'menonaktifkan') . ' pengguna ' . $row['nama'], 'user', $id);
                flash('ok', 'Status pengguna diperbarui.');
            }
        }
        redirect('admin-pengguna.php' . (get('role') ? '?role=' . urlencode(get('role')) : ''));
    }

    if ($aksi === 'hapus') {
        $id = (int) post('id');
        if ($id === (int) $me['id']) {
            flash('err', 'Anda tidak dapat menghapus akun sendiri.');
        } else {
            $s = $pdo->prepare('SELECT nama, foto FROM users WHERE id = ?');
            $s->execute([$id]);
            $row = $s->fetch();
            if ($row) {
                try {
                    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                    if ($row['foto'] !== '') { delete_upload($row['foto']); }
                    log_activity('Admin menghapus pengguna ' . $row['nama'], 'user', $id);
                    flash('ok', 'Pengguna dihapus.');
                } catch (Throwable $e) {
                    flash('err', 'Pengguna tidak dapat dihapus karena masih memiliki data kost/booking terkait.');
                }
            }
        }
        redirect('admin-pengguna.php');
    }
}

$editId = (int) get('edit');
$baru   = !empty($_GET['baru']);
$form = null;
if ($editId) {
    $s = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $s->execute([$editId]);
    $form = $s->fetch() ?: null;
} elseif ($baru) {
    $form = ['id' => 0, 'nama' => '', 'username' => '', 'email' => '', 'telepon' => '', 'role' => 'pencari', 'status' => 'aktif'];
}

$q = trim((string) get('q'));
$roleFilter = in_array(get('role'), ['pencari', 'pemilik', 'admin'], true) ? get('role') : '';
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(nama LIKE ? OR email LIKE ? OR username LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($roleFilter !== '') { $where[] = 'role = ?'; $params[] = $roleFilter; }
$s = $pdo->prepare('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC');
$s->execute($params);
$rows = $s->fetchAll();

$pageTitle = 'Kelola Pengguna';
$pageHeading = 'Kelola Pengguna';
$pageSub = 'Atur akun pencari, pemilik, dan admin';
$active = 'admin-pengguna.php';
include __DIR__ . '/dash-header.php';
?>
<?php if ($form): ?>
<div class="panel form-panel">
  <div class="panel-head"><h2><?= $form['id'] ? 'Ubah pengguna' : 'Tambah pengguna' ?></h2><a class="link small" href="<?= e(url('admin-pengguna.php')) ?>">Tutup</a></div>
  <form method="post" action="<?= e(url('admin-pengguna.php')) ?>" class="form-grid two"><?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan" /><input type="hidden" name="id" value="<?= (int) $form['id'] ?>" />
    <div class="field"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($form['nama']) ?>" required="required" /></div>
    <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" value="<?= e($form['username']) ?>" required="required" /></div>
    <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required="required" /></div>
    <div class="field"><label for="tel">Nomor telepon</label><input type="text" id="tel" name="telepon" value="<?= e($form['telepon']) ?>" required="required" /></div>
    <div class="field"><label for="role">Peran</label><select id="role" name="role"><?php foreach (ROLE as $key => $label): ?><option value="<?= e($key) ?>"<?= $key === $form['role'] ? ' selected="selected"' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="aktif"<?= $form['status'] === 'aktif' ? ' selected="selected"' : '' ?>>Aktif</option><option value="nonaktif"<?= $form['status'] === 'nonaktif' ? ' selected="selected"' : '' ?>>Nonaktif</option></select></div>
    <div class="field"><label for="password">Password <?= $form['id'] ? '(kosongkan jika tidak diubah)' : '' ?></label><input type="password" id="password" name="password" <?= $form['id'] ? '' : 'required="required"' ?> minlength="8" autocomplete="new-password" /></div>
    <div class="field form-actions"><label>&nbsp;</label><button type="submit" class="btn btn-primary">Simpan Pengguna</button></div>
  </form>
</div>
<?php endif; ?>

<div class="toolbar-row">
  <form class="search-inline" method="get" action="<?= e(url('admin-pengguna.php')) ?>">
    <?php if ($roleFilter): ?><input type="hidden" name="role" value="<?= e($roleFilter) ?>" /><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, username, atau email pengguna" />
    <button type="submit" class="btn btn-soft btn-sm">Cari</button>
  </form>
  <div class="filter-tabs">
    <a class="tab <?= $roleFilter === '' ? 'active' : '' ?>" href="<?= e(url('admin-pengguna.php')) ?>">Semua</a>
    <?php foreach (ROLE as $key => $label): ?>
    <a class="tab <?= $roleFilter === $key ? 'active' : '' ?>" href="<?= e(url('admin-pengguna.php?role=' . $key)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <a class="btn btn-primary btn-sm" href="<?= e(url('admin-pengguna.php?baru=1')) ?>">+ Tambah Pengguna</a>
</div>

<div class="panel table-panel">
  <div class="table-wrap">
    <table class="data-table user-table">
      <thead><tr><th>Pengguna</th><th>Peran</th><th>Bergabung</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td>
            <div class="table-user">
              <?= avatar_html($r, 'av av-sm') ?>
              <span><b><?= e($r['nama']) ?></b><small><?= e($r['email']) ?> &middot; @<?= e($r['username']) ?></small></span>
            </div>
          </td>
          <td><?= role_badge($r['role']) ?></td>
          <td><?= e(tgl_id($r['created_at'])) ?></td>
          <td><span class="badge b-<?= e($r['status']) ?>"><?= $r['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td class="nowrap">
            <a class="btn btn-outline btn-xs" href="<?= e(url('admin-pengguna.php?edit=' . (int) $r['id'])) ?>">Ubah</a>
            <?php if ((int) $r['id'] !== (int) $me['id']): ?>
            <form method="post" action="<?= e(url('admin-pengguna.php' . ($roleFilter ? '?role=' . $roleFilter : ''))) ?>" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="aksi" value="toggle" /><input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
              <button type="submit" class="btn btn-soft btn-xs"><?= $r['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
            <form method="post" action="<?= e(url('admin-pengguna.php')) ?>" class="inline-form" onsubmit="return confirm('Hapus pengguna ini? Tindakan tidak dapat dibatalkan.')"><?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus" /><input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
              <button type="submit" class="btn btn-outline-danger btn-xs">Hapus</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/dash-footer.php'; ?>
