<?php
require __DIR__ . '/functions.php';
require_login('profil.php');
$u = current_user();
$isStaff = in_array($u['role'], ['admin', 'pemilik'], true);

if (is_post()) {
    csrf_check();
    $aksi = (string) post('aksi');

    if ($aksi === 'profil') {
        $nama     = trim((string) post('nama'));
        $username = strtolower(trim((string) post('username')));
        $email    = strtolower(trim((string) post('email')));
        $tel      = trim((string) post('telepon'));
        $err = [];

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) { $err[] = 'Nama harus 2 sampai 100 karakter.'; }
        if (!preg_match('/^[a-z0-9_]{3,30}$/', $username))  { $err[] = 'Username harus 3-30 karakter (huruf kecil, angka, garis bawah).'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))      { $err[] = 'Format email tidak valid.'; }
        if (!preg_match('/^[0-9+\-\s()]{8,25}$/', $tel))     { $err[] = 'Nomor telepon tidak valid.'; }

        if (!$err) {
            $s = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
            $s->execute([$username, $u['id']]);
            if ($s->fetchColumn() > 0) { $err[] = 'Username sudah dipakai pengguna lain.'; }
            $s = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
            $s->execute([$email, $u['id']]);
            if ($s->fetchColumn() > 0) { $err[] = 'Email sudah dipakai pengguna lain.'; }
        }

        if ($err) {
            foreach ($err as $m) { flash('err', $m); }
        } else {
            db()->prepare('UPDATE users SET nama = ?, username = ?, email = ?, telepon = ? WHERE id = ?')
                ->execute([$nama, $username, $email, $tel, $u['id']]);
            log_activity($nama . ' memperbarui profil', 'user', (int) $u['id']);
            flash('ok', 'Profil berhasil diperbarui.');
        }
        redirect('profil.php');
    }

    if ($aksi === 'foto') {
        $remove = !empty($_POST['hapus_foto']);
        if ($remove) {
            delete_upload($u['foto']);
            db()->prepare('UPDATE users SET foto = ? WHERE id = ?')->execute(['', $u['id']]);
            log_activity($u['nama'] . ' menghapus foto profil', 'user', (int) $u['id']);
            flash('ok', 'Foto profil dihapus.');
            redirect('profil.php');
        }
        // Prioritas: hasil crop dari canvas (atur ukuran & posisi),
        // lalu fallback ke berkas asli bila JavaScript tidak aktif.
        $crop = (string) post('foto_crop');
        if ($crop !== '') {
            list($rel, $upErr) = save_data_image($crop, 'avatars', 'avatar');
        } else {
            $file = isset($_FILES['foto']) ? $_FILES['foto'] : null;
            if (!$file || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
                flash('err', 'Pilih foto terlebih dahulu.');
                redirect('profil.php');
            }
            list($rel, $upErr) = upload_image($file, 'avatars', 'avatar');
        }
        if ($upErr) {
            flash('err', $upErr);
        } else {
            delete_upload($u['foto']);
            db()->prepare('UPDATE users SET foto = ? WHERE id = ?')->execute([$rel, $u['id']]);
            log_activity($u['nama'] . ' memperbarui foto profil', 'user', (int) $u['id']);
            flash('ok', 'Foto profil berhasil diperbarui.');
        }
        redirect('profil.php');
    }

    if ($aksi === 'password') {
        $lama = (string) post('lama');
        $baru = (string) post('baru');
        $ulang = (string) post('ulang');
        $s = db()->prepare('SELECT password FROM users WHERE id = ?');
        $s->execute([$u['id']]);
        if (!password_verify($lama, (string) $s->fetchColumn())) { flash('err', 'Password lama salah.'); }
        elseif (strlen($baru) < 8)                                { flash('err', 'Password baru minimal 8 karakter.'); }
        elseif ($baru !== $ulang)                                 { flash('err', 'Konfirmasi password baru tidak sama.'); }
        else {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
            log_activity($u['nama'] . ' mengganti password', 'user', (int) $u['id']);
            flash('ok', 'Password berhasil diganti.');
        }
        redirect('profil.php');
    }
    redirect('profil.php');
}

$u = current_user(true);
$avatar = avatar_url($u);
$pageTitle = 'Profil Saya - Kost.In';
$active = 'profil.php';

if ($isStaff) {
    $pageHeading = 'Profil Saya';
    $pageSub = 'Kelola data diri, foto profil, dan keamanan akun.';
    include __DIR__ . '/dash-header.php';
} else {
    $active = 'profil';
    include __DIR__ . '/header.php';
}
?>
<div class="<?= $isStaff ? '' : 'container section' ?>">
  <?php if (!$isStaff): ?>
  <div class="page-heading"><h1>Profil Saya</h1><p class="muted">Kelola data diri, foto profil, dan keamanan akun.</p></div>
  <?php endif; ?>

  <div class="profile-layout">
    <div class="panel profile-card">
      <div class="profile-avatar-wrap">
        <?php if ($avatar): ?><img class="profile-avatar" src="<?= e($avatar) ?>" alt="Foto profil <?= e($u['nama']) ?>" />
        <?php else: ?><div class="profile-avatar avatar-fallback"><?= e(initials($u['nama'])) ?></div><?php endif; ?>
      </div>
      <h2><?= e($u['nama']) ?></h2>
      <p class="muted">@<?= e($u['username']) ?></p>
      <div class="profile-badges"><?= role_badge($u['role']) ?><span class="badge b-aktif">Aktif</span></div>
      <p class="muted small">Bergabung <?= e(tgl_id($u['created_at'], false)) ?></p>

      <form method="post" action="<?= e(url('profil.php')) ?>" enctype="multipart/form-data" class="avatar-form" id="avatarForm"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="foto" />
        <input type="hidden" name="foto_crop" id="fotoCrop" value="" />
        <label class="upload-box" for="foto" id="avatarDrop">
          <span class="upload-icon">&#8681;</span>
          <b>Tarik &amp; lepas foto ke sini</b>
          <small>atau klik untuk memilih (JPG, PNG, WEBP; maks. 2 MB)</small>
          <input type="file" id="foto" name="foto" accept="image/*" class="file-hidden" onchange="avatarCropper(this)" />
        </label>
        <span class="file-name" id="avatarFileName">Belum ada berkas dipilih</span>

        <div class="cropper" id="avatarCropper" style="display:none">
          <div class="cropper-stage" id="cropStage">
            <canvas id="cropCanvas" width="320" height="320"></canvas>
            <span class="cropper-mask"></span>
          </div>
          <label class="cropper-zoom" for="cropZoom">Zoom
            <input type="range" id="cropZoom" min="1" max="3" step="0.01" value="1" />
          </label>
          <div class="cropper-actions">
            <button type="button" class="btn btn-soft btn-sm" onclick="avatarCropCancel()">Batal</button>
            <button type="button" class="btn btn-primary btn-sm" onclick="avatarCropApply()">Gunakan Foto</button>
          </div>
          <p class="muted small center">Geser foto pada kotak untuk mengatur posisi, gunakan slider untuk memperbesar.</p>
        </div>

        <img id="avatarPreview" class="avatar-preview" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Pratinjau foto" style="display:none" />
        <button type="submit" class="btn btn-primary btn-sm btn-block" id="avatarSubmit">Upload Foto</button>
        <?php if ($avatar): ?>
        <label class="check-label center"><input type="checkbox" name="hapus_foto" value="1" /> Hapus foto saat ini</label>
        <?php endif; ?>
      </form>
    </div>

    <div class="profile-main">
      <div class="panel">
        <div class="panel-head"><h2>Data Diri</h2><span class="muted small">Email dan username harus unik.</span></div>
        <form method="post" action="<?= e(url('profil.php')) ?>" class="profile-form" id="profileForm" data-check-url="<?= e(url('check.php')) ?>" data-exclude="<?= (int) $u['id'] ?>"><?= csrf_field() ?>
          <input type="hidden" name="aksi" value="profil" />
          <div class="form-grid two">
            <div class="field"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($u['nama']) ?>" required="required" /></div>
            <div class="field">
              <label for="username">Username</label>
              <input type="text" id="username" name="username" value="<?= e($u['username']) ?>" required="required" data-check="username" data-exclude="<?= (int) $u['id'] ?>" />
              <span class="field-hint" id="hint-username"></span>
            </div>
            <div class="field">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" value="<?= e($u['email']) ?>" required="required" data-check="email" data-exclude="<?= (int) $u['id'] ?>" />
              <span class="field-hint" id="hint-email"></span>
            </div>
            <div class="field"><label for="tel">Nomor telepon</label><input type="text" id="tel" name="telepon" value="<?= e($u['telepon']) ?>" required="required" /></div>
          </div>
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
      </div>

      <div class="panel">
        <div class="panel-head"><h2>Keamanan Akun</h2><span class="muted small">Password disimpan dengan enkripsi bcrypt.</span></div>
        <form method="post" action="<?= e(url('profil.php')) ?>" class="profile-form"><?= csrf_field() ?>
          <input type="hidden" name="aksi" value="password" />
          <div class="form-grid two">
            <div class="field"><label for="lama">Password lama</label><input type="password" id="lama" name="lama" required="required" autocomplete="current-password" /></div>
            <div class="field"><label for="baru">Password baru</label><input type="password" id="baru" name="baru" minlength="8" required="required" autocomplete="new-password" /></div>
            <div class="field"><label for="ulang">Ulangi password baru</label><input type="password" id="ulang" name="ulang" minlength="8" required="required" autocomplete="new-password" /></div>
          </div>
          <button type="submit" class="btn btn-outline">Ganti Password</button>
        </form>
      </div>

      <div class="panel">
        <div class="panel-head"><h2>Informasi Akun</h2></div>
        <div class="summary-row"><span>Peran</span><b><?= e(ROLE[$u['role']]) ?></b></div>
        <div class="summary-row"><span>Status akun</span><b class="text-success">Aktif</b></div>
        <div class="summary-row"><span>Bergabung</span><b><?= e(tgl_id($u['created_at'], false)) ?></b></div>
        <?php if ($u['role'] === 'pencari'): ?><a class="btn btn-soft btn-block" href="<?= e(url('pesanan.php')) ?>">Lihat Pesanan Saya</a><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/' . ($isStaff ? 'dash-footer.php' : 'footer.php'); ?>
