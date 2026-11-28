<?php
/**
 * Kost.In - kumpulan fungsi inti (PHP murni, tanpa framework)
 */
if (!defined('KOSTIN')) { define('KOSTIN', true); }
require_once __DIR__ . '/config.php';

date_default_timezone_set('Asia/Jakarta');

const TIPE = ['putra' => 'Putra', 'putri' => 'Putri', 'campur' => 'Campur', 'eksklusif' => 'Eksklusif'];
const FASILITAS = [
    'wifi' => 'WiFi', 'ac' => 'AC', 'kmd' => 'Kamar mandi dalam', 'parkir' => 'Parkir',
    'dapur' => 'Dapur', 'cctv' => 'CCTV', 'laundry' => 'Laundry', 'kasur' => 'Kasur',
];
const DURASI = [1, 3, 6, 12];
const STATUS = [
    'pending'             => 'Menunggu Konfirmasi',
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'menunggu_verifikasi' => 'Menunggu Verifikasi',
    'lunas'               => 'Lunas / Aktif',
    'dibatalkan'          => 'Ditolak / Dibatalkan',
    'selesai'             => 'Selesai',
];
/**
 * Siklus status booking yang ditampilkan ke penyewa.
 * Kunci = status database, nilai = label langkah.
 */
const STATUS_STEPS = ['pending', 'menunggu_pembayaran', 'menunggu_verifikasi', 'lunas'];
const STATUS_OCCUPIED = ['menunggu_pembayaran', 'menunggu_verifikasi', 'lunas'];
const STATUS_TABS = [
    'semua'               => 'Semua',
    'pending'             => 'Menunggu Konfirmasi',
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'menunggu_verifikasi' => 'Menunggu Verifikasi',
    'lunas'               => 'Lunas',
    'selesai'             => 'Selesai',
    'dibatalkan'          => 'Dibatalkan',
];
const KOST_STATUS = [
    'menunggu' => 'Menunggu verifikasi',
    'aktif'    => 'Aktif',
    'ditolak'  => 'Ditolak',
    'nonaktif' => 'Nonaktif',
];
const ROLE = ['pencari' => 'Pencari', 'pemilik' => 'Pemilik', 'admin' => 'Admin'];
const METODE = ['bank' => 'Transfer bank', 'ewallet' => 'E-money', 'cod' => 'COD'];

/* ---------- Base URL otomatis ---------- */
if (!defined('BASE_URL')) {
    $base = '';
    $doc  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $root = realpath(__DIR__);
    if ($doc && $root) {
        $doc  = rtrim(str_replace('\\', '/', $doc), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');
        if ($doc !== '' && strpos($root, $doc) === 0) {
            $base = rtrim(substr($root, strlen($doc)), '/');
        }
    }
    define('BASE_URL', $base);
}

/* ---------- Session ---------- */
function is_https() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
}
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------- Database ---------- */
function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            if (empty($GLOBALS['kostin_schema_checked'])) {
                $GLOBALS['kostin_schema_checked'] = true;
                ensure_schema();
            }
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal. Periksa config.php dan pastikan database.sql sudah diimpor.'
                . (APP_DEBUG ? '<br />' . e($e->getMessage()) : ''));
        }
    }
    return $pdo;
}

/* ---------- Helper umum ---------- */
function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rp($n) { return 'Rp ' . number_format((int) $n, 0, ',', '.'); }
function rating_fmt($r) { return number_format((float) $r, 1, ',', '.'); }
function rp_ringkas($n) {
    $n = (int) $n;
    if ($n >= 1000000000) { return 'Rp ' . number_format($n / 1000000000, 1, ',', '.') . ' M'; }
    if ($n >= 1000000)    { return 'Rp ' . number_format($n / 1000000, 1, ',', '.') . ' jt'; }
    if ($n >= 1000)       { return 'Rp ' . number_format($n / 1000, 0, ',', '.') . ' rb'; }
    return rp($n);
}
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function is_post() { return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'; }
function post($key, $default = '') { return isset($_POST[$key]) ? $_POST[$key] : $default; }
function get($key, $default = '') { return isset($_GET[$key]) ? $_GET[$key] : $default; }

function redirect($path) {
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function valid_date($d) {
    if (!is_string($d) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) { return ''; }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $d : '';
}

function safe_next($n) {
    $n = is_string($n) ? ltrim($n, '/') : '';
    return preg_match('/^[A-Za-z0-9_\-\/]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $n) ? $n : '';
}

function num_param($v) { return (int) preg_replace('/\D/', '', is_string($v) ? $v : ''); }
function on_cls($a, $b) { return $a === $b ? ' class="on"' : ''; }

function tgl_id($d, $bulan_pendek = true) {
    if (!$d) { return '-'; }
    $ts = strtotime($d);
    if (!$ts) { return '-'; }
    $bulan = $bulan_pendek
        ? [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']
        : [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function time_ago($dt) {
    $ts = strtotime((string) $dt);
    if (!$ts) { return '-'; }
    $diff = time() - $ts;
    if ($diff < 0) { $diff = 0; }
    if ($diff < 60) { return 'baru saja'; }
    if ($diff < 3600) { return floor($diff / 60) . ' menit lalu'; }
    if ($diff < 86400) { return floor($diff / 3600) . ' jam lalu'; }
    if ($diff < 2592000) { return floor($diff / 86400) . ' hari lalu'; }
    return tgl_id($dt);
}

function svg_icon($name, $size = 20) {
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'verify'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'star'      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'home'      => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'wallet'    => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 15h2"/>',
        'map'       => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
    ];
    $p = isset($paths[$name]) ? $paths[$name] : $paths['dashboard'];
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function initials($nama) {
    $nama = trim((string) $nama);
    if ($nama === '') { return '?'; }
    $parts = preg_split('/\s+/', $nama);
    $a = mb_substr($parts[0], 0, 1);
    $b = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';
    return mb_strtoupper($a . $b);
}

function bulan_pendek($n) {
    $b = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return $b[(int) $n] ?? '';
}

function last_months($n = 6) {
    $out = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $ts = strtotime('first day of -' . $i . ' month');
        $out[] = ['key' => date('Y-m', $ts), 'label' => bulan_pendek((int) date('n', $ts))];
    }
    return $out;
}

function status_badge($status) {
    $label = STATUS[$status] ?? ucfirst((string) $status);
    return '<span class="badge b-' . e($status) . '">' . e($label) . '</span>';
}

function kost_status_badge($status) {
    $label = KOST_STATUS[$status] ?? ucfirst((string) $status);
    return '<span class="badge b-kost-' . e($status) . '">' . e($label) . '</span>';
}

function role_badge($role) {
    $label = ROLE[$role] ?? ucfirst((string) $role);
    return '<span class="badge b-role-' . e($role) . '">' . e($label) . '</span>';
}

/* ---------- Flash & CSRF ---------- */
function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }
function flash_show() {
    if (empty($_SESSION['flash'])) { return; }
    // Ambil lalu langsung hapus supaya pesan tidak pernah tampil dua kali
    // (misalnya setelah refresh atau redirect berikutnya).
    $items = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $tone  = 'ok';
    $title = 'Aksi Berhasil!';
    $icon  = '&#10003;';
    foreach ($items as $it) {
        if ($it[0] === 'err') { $tone = 'err'; $title = 'Aksi Gagal'; $icon = '!'; break; }
        if ($it[0] === 'info') { $tone = 'info'; $title = 'Informasi'; $icon = 'i'; }
    }
    ?>
    <div class="flash-modal show tone-<?= e($tone) ?>" id="flashModal" role="alertdialog" aria-modal="true" aria-labelledby="flashTitle">
      <div class="flash-dialog">
        <span class="flash-icon"><?= $icon ?></span>
        <h3 id="flashTitle"><?= e($title) ?></h3>
        <div class="flash-messages">
          <?php foreach ($items as $f): ?>
          <p class="<?= e($f[0]) ?>"><?= e($f[1]) ?></p>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn <?= $tone === 'err' ? 'btn-outline-danger' : 'btn-primary' ?> btn-sm flash-close-btn" data-close-flash="1">Mengerti</button>
        <span class="flash-progress"></span>
      </div>
    </div>
    <?php
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '" />'; }
function csrf_check() {
    $t = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Sesi kedaluwarsa. Silakan kembali, muat ulang halaman, lalu coba lagi.');
    }
}

/* ---------- Pengaturan aplikasi ---------- */
function settings_all() {
    static $s = null;
    if ($s === null) {
        $s = [];
        try {
            $s = db()->query('SELECT kunci, nilai FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            $s = [];
        }
    }
    return $s;
}
function setting($key, $default = '') {
    $s = settings_all();
    $value = isset($s[$key]) && $s[$key] !== '' ? $s[$key] : $default;
    // Migrasi nilai email bawaan lama ke alamat kontak admin terbaru.
    if ($key === 'contact_email' && ($value === '' || $value === 'halo@kostin.id')) {
        return 'psdonix4@gmail.com';
    }
    return $value;
}
function service_fee() { return (int) setting('service_fee', (string) BIAYA_LAYANAN); }

/* ---------- Auth ---------- */
function current_user($refresh = false) {
    static $u = false;
    if ($refresh) { $u = false; }
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $s = db()->prepare('SELECT id, nama, username, email, telepon, role, status, foto, created_at FROM users WHERE id = ?');
            $s->execute([(int) $_SESSION['uid']]);
            $row = $s->fetch();
            if ($row && $row['status'] === 'aktif') {
                $u = $row;
            } else {
                unset($_SESSION['uid']);
            }
        }
    }
    return $u;
}

function login_user($id, $remember = false) {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $id;
    if ($remember) {
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => time() + 60 * 60 * 24 * 30,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function logout_user() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], '', (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}

function require_login($next = '') {
    if (!current_user()) {
        flash('info', 'Silakan login terlebih dahulu.');
        redirect('login.php' . ($next ? '?next=' . urlencode($next) : ''));
    }
}

function require_role($roles, $next = '') {
    require_login($next);
    $u = current_user();
    if (!in_array($u['role'], (array) $roles, true)) {
        http_response_code(403);
        $pageTitle = 'Akses ditolak - ' . APP_NAME;
        $active = '';
        include __DIR__ . '/header.php';
        echo '<div class="container section"><div class="panel empty-state"><h2>Akses ditolak</h2><p class="muted">Akun Anda tidak memiliki izin untuk membuka halaman ini.</p><a class="btn btn-primary" href="' . e(url('index.php')) . '">Kembali ke Beranda</a></div></div>';
        include __DIR__ . '/footer.php';
        exit;
    }
}

function require_admin() { require_role(['admin'], 'admin.php'); }
function require_pemilik() { require_role(['pemilik'], 'pemilik.php'); }
function require_staff() { require_role(['admin', 'pemilik']); }

/* ---------- Upload foto ---------- */
function upload_image($file, $subdir, $prefix = 'img') {
    if (!isset($file['tmp_name']) || !is_string($file['tmp_name']) || $file['tmp_name'] === '') {
        return [null, 'Tidak ada berkas yang diunggah.'];
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Upload gagal (kode ' . (int) $file['error'] . ').'];
    }
    if ((int) $file['size'] > MAX_UPLOAD_SIZE) {
        return [null, 'Ukuran foto maksimal 2 MB.'];
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info) { return [null, 'Berkas harus berupa gambar JPG, PNG, atau WEBP.']; }
    if ($info[0] > 6000 || $info[1] > 6000) { return [null, 'Dimensi gambar terlalu besar (maksimal 6000 px).']; }
    $mime = isset($info['mime']) ? $info['mime'] : '';
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($extMap[$mime])) { return [null, 'Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.']; }

    $dir = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . trim($subdir, '/\\');
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) { return [null, 'Folder upload tidak dapat dibuat.']; }
    $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
    $abs  = $dir . DIRECTORY_SEPARATOR . $name;
    if (!@move_uploaded_file($file['tmp_name'], $abs)) { return [null, 'Gagal menyimpan berkas.']; }
    @chmod($abs, 0644);
    return [trim($subdir, '/\\') . '/' . $name, null];
}

function delete_upload($rel) {
    $rel = str_replace('\\', '/', (string) $rel);
    if ($rel === '' || strpos($rel, '..') !== false) { return; }
    $abs = rtrim(str_replace('\\', '/', UPLOAD_DIR), '/') . '/' . $rel;
    $base = rtrim(str_replace('\\', '/', UPLOAD_DIR), '/') . '/';
    if (strpos($abs, $base) === 0 && is_file($abs)) { @unlink($abs); }
}

/**
 * Simpan foto hasil crop dari canvas (data URL base64).
 * Dipakai untuk mengatur ukuran & posisi foto profil di sisi klien.
 */
function save_data_image($data, $subdir = 'avatars', $prefix = 'avatar') {
    if (!is_string($data) || $data === '') { return [null, 'Data foto tidak ditemukan.']; }
    if (!preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $data, $m)) {
        return [null, 'Format hasil crop tidak dikenali.'];
    }
    if (strlen($data) > 6 * 1024 * 1024) { return [null, 'Hasil crop terlalu besar. Coba perkecil foto.']; }
    $bin = base64_decode(substr($data, strlen($m[0])), true);
    if ($bin === false || $bin === '') { return [null, 'Gagal membaca hasil crop.']; }
    $info = @getimagesizefromstring($bin);
    if (!$info || empty($info['mime'])) { return [null, 'Hasil crop bukan gambar yang valid.']; }
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extMap[$info['mime']])) { return [null, 'Gunakan format JPG, PNG, atau WEBP.']; }
    if ($info[0] < 80 || $info[1] < 80) { return [null, 'Ukuran foto terlalu kecil.']; }

    $dir = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . trim($subdir, '/\\');
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) { return [null, 'Folder upload tidak dapat dibuat.']; }
    $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$info['mime']];
    $abs  = $dir . DIRECTORY_SEPARATOR . $name;
    if (@file_put_contents($abs, $bin) === false) { return [null, 'Gagal menyimpan foto hasil crop.']; }
    @chmod($abs, 0644);
    return [trim($subdir, '/\\') . '/' . $name, null];
}

function avatar_url($u) {
    if (!empty($u['foto'])) {
        $rel = str_replace('\\', '/', $u['foto']);
        if (is_file(UPLOAD_DIR . '/' . $rel)) { return url('uploads/' . $rel); }
    }
    return '';
}

function avatar_html($u, $class = 'av') {
    $name = $u ? $u['nama'] : 'Tamu';
    $src  = $u ? avatar_url($u) : '';
    if ($src !== '') {
        return '<span class="' . e($class) . ' av-img"><img src="' . e($src) . '" alt="Foto ' . e($name) . '" /></span>';
    }
    return '<span class="' . e($class) . '">' . e(initials($name)) . '</span>';
}

/** Ubah nomor HP Indonesia menjadi tautan wa.me. */
function wa_number($phone) {
    $d = preg_replace('/\D/', '', (string) $phone);
    if ($d === '') { return ''; }
    if (substr($d, 0, 1) === '0') { $d = '62' . substr($d, 1); }
    elseif (substr($d, 0, 2) === '62') { /* sudah benar */ }
    elseif (substr($d, 0, 1) === '8') { $d = '62' . $d; }
    return $d;
}
function wa_link($phone, $text = '') {
    $n = wa_number($phone);
    if ($n === '') { return ''; }
    $u = 'https://wa.me/' . $n;
    if ($text !== '') { $u .= '?text=' . rawurlencode($text); }
    return $u;
}

/** Detail rekening / metode pembayaran berdasarkan pengaturan admin. */
function payment_info($metode) {
    if ($metode === 'bank') {
        return [
            'judul'  => 'Transfer Bank',
            'baris'  => [
                ['Bank', setting('bank_name', 'BCA')],
                ['Nomor rekening', setting('bank_account', '1234567890')],
                ['Atas nama', setting('bank_owner', 'PT Kost.In Indonesia')],
            ],
            'catatan' => 'Transfer sesuai nominal total, lalu unggah bukti transfer.',
        ];
    }
    if ($metode === 'ewallet') {
        return [
            'judul'  => 'E-Money / Dompet Digital',
            'baris'  => [
                ['Aplikasi', setting('ewallet_name', 'GoPay')],
                ['Nomor tujuan', setting('ewallet_account', '0812 3456 7890')],
                ['Atas nama', setting('ewallet_owner', 'Kost.In')],
            ],
            'catatan' => 'Kirim ke nomor tujuan di atas, lalu unggah tangkapan layar bukti bayar.',
        ];
    }
    return [
        'judul'   => 'Bayar di Tempat (COD)',
        'baris'   => [['Pembayaran', 'Tunai saat check-in / serah terima kunci']],
        'catatan' => 'Tidak perlu unggah bukti. Pemilik akan menandai lunas saat pembayaran diterima.',
    ];
}

function payment_hours() {
    $h = (int) setting('payment_hours', '24');
    return $h > 0 && $h <= 168 ? $h : 24;
}

/** Hitung sisa waktu pembayaran dalam teks. */
function sisa_waktu($due) {
    $ts = strtotime((string) $due);
    if (!$ts) { return ''; }
    $diff = $ts - time();
    if ($diff <= 0) { return 'Batas waktu habis'; }
    $h = (int) floor($diff / 3600);
    $m = (int) floor(($diff % 3600) / 60);
    if ($h > 0) { return $h . ' jam ' . $m . ' menit lagi'; }
    return $m . ' menit lagi';
}

function osm_embed_url($lat, $lng, $zoom = 16) {
    $lat = (float) $lat;
    $lng = (float) $lng;
    $d = 0.006;
    $bbox = ($lng - $d) . ',' . ($lat - $d) . ',' . ($lng + $d) . ',' . ($lat + $d);
    return 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox)
        . '&layer=mapnik&marker=' . $lat . ',' . $lng;
}

function kost_foto_url($k) {
    if (!empty($k['foto'])) {
        $rel = str_replace('\\', '/', $k['foto']);
        if (is_file(UPLOAD_DIR . '/' . $rel)) { return url('uploads/' . $rel); }
    }
    return '';
}

function kost_photos($kost_id) {
    $s = db()->prepare('SELECT * FROM kost_photos WHERE kost_id = ? ORDER BY id');
    $s->execute([(int) $kost_id]);
    return $s->fetchAll();
}

function photo_count($kost_id) {
    try {
        $s = db()->prepare('SELECT COUNT(*) FROM kost_photos WHERE kost_id = ?');
        $s->execute([(int) $kost_id]);
        return (int) $s->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

/* ---------- Data kost ---------- */
function get_kost($id) {
    $s = db()->prepare('SELECT k.*, u.nama AS owner_nama, u.email AS owner_email, u.telepon AS owner_telepon,
                               u.username AS owner_username, u.foto AS owner_foto, u.created_at AS owner_since
                        FROM kost k LEFT JOIN users u ON u.id = k.owner_id WHERE k.id = ?');
    $s->execute([(int) $id]);
    return $s->fetch() ?: null;
}

/** Statistik singkat pemilik kost untuk ditampilkan di halaman detail. */
function owner_stats($owner_id) {
    try {
        $s = db()->prepare("SELECT COUNT(*) AS total,
                                   COALESCE(AVG(NULLIF(rating,0)),0) AS rating,
                                   COALESCE(SUM(jumlah_ulasan),0) AS ulasan
                            FROM kost WHERE owner_id = ? AND status = 'aktif'");
        $s->execute([(int) $owner_id]);
        $r = $s->fetch();
        return [
            'kost'   => isset($r['total']) ? (int) $r['total'] : 0,
            'rating' => isset($r['rating']) ? (float) $r['rating'] : 0,
            'ulasan' => isset($r['ulasan']) ? (int) $r['ulasan'] : 0,
        ];
    } catch (Throwable $e) {
        return ['kost' => 0, 'rating' => 0, 'ulasan' => 0];
    }
}

function fav_ids() {
    $u = current_user();
    if (!$u) { return []; }
    $s = db()->prepare('SELECT kost_id FROM favorites WHERE user_id = ?');
    $s->execute([$u['id']]);
    return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
}

function fas_list($csv) {
    $r = [];
    foreach (explode(',', (string) $csv) as $k) {
        $k = trim($k);
        if (isset(FASILITAS[$k])) { $r[$k] = FASILITAS[$k]; }
    }
    return $r;
}

function kota_list() {
    return db()->query("SELECT DISTINCT kota FROM kost WHERE status = 'aktif' ORDER BY kota")->fetchAll(PDO::FETCH_COLUMN);
}

function room_div($w) {
    $w = (int) $w % 6;
    return '<div class="room c' . $w . '">'
        . '<span class="r-sun"></span>'
        . '<span class="r-window"><i></i><i></i><i></i><i></i></span>'
        . '<span class="r-plant"><b></b></span>'
        . '<span class="r-lamp"></span>'
        . '<span class="r-bed"><i></i></span>'
        . '</div>';
}

function render_card(array $k, array $favs, $q = '', $distance = null, $mode = '') {
    $id   = (int) $k['id'];
    $foto = kost_foto_url($k);
    $fas  = array_slice(array_values(fas_list($k['fasilitas'])), 0, 3);
    $fav  = in_array($id, $favs, true);
    ?>
    <div class="card" id="kost-<?= $id ?>">
      <div class="ph">
        <?php if ($foto): ?>
        <img class="ph-img" src="<?= e($foto) ?>" alt="<?= e($k['nama']) ?>" />
        <?php else: ?>
        <?= room_div($k['warna']) ?>
        <?php endif; ?>
        <span class="tag"><?= e(TIPE[$k['tipe']] ?? $k['tipe']) ?></span>
        <button type="button" class="hb<?= $fav ? ' on' : '' ?>" title="Simpan ke favorit" onclick="toggleFav(<?= $id ?>, this)">&#9829;</button>
      </div>
      <div class="cb">
        <h3><?= e($k['nama']) ?></h3>
        <div class="muted small"><?= e($k['area']) ?>, <?= e($k['kota']) ?></div>
        <div class="rating-line">&#9733; <?= rating_fmt($k['rating']) ?> <span class="muted">(<?= (int) $k['jumlah_ulasan'] ?> ulasan)</span></div>
        <?php if ($distance !== null): ?><div class="dist">&#128205; <?= number_format((float) $distance, 1, ',', '.') ?> km dari lokasi Anda</div><?php endif; ?>
        <div class="facility-chips"><?php foreach ($fas as $f): ?><span><?= e($f) ?></span><?php endforeach; ?></div>
        <div class="card-foot">
          <div class="price"><?= rp($k['harga']) ?><small> /bln</small></div>
          <div class="card-actions">
            <?php if ($mode === 'fav'): ?><button type="button" class="btn btn-outline btn-sm" onclick="toggleFav(<?= $id ?>, this)">Hapus</button><?php endif; ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url('detail.php?id=' . $id . $q)) ?>">Lihat Detail</a>
          </div>
        </div>
      </div>
    </div>
    <?php
}

/* ---------- Booking ---------- */
/**
 * Ubah status booking sekaligus menjaga stok kamar, timestamp, dan notifikasi.
 * Alur: pending -> menunggu_pembayaran -> menunggu_verifikasi -> lunas -> selesai
 * Kamar dianggap terpakai pada menunggu_pembayaran/verifikasi/lunas, dan
 * otomatis dikembalikan saat dibatalkan atau selesai (check-out).
 */
function set_booking_status($bid, $new, $opts = []) {
    if (!isset(STATUS[$new])) { return 'Status tidak valid.'; }
    $opts = is_array($opts) ? $opts : [];
    $alasan = isset($opts['reason']) ? mb_substr(trim((string) $opts['reason']), 0, 255) : '';
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT b.*, k.kamar_tersedia, k.kamar_total, k.nama AS kost_nama, k.owner_id
                            FROM bookings b JOIN kost k ON k.id = b.kost_id
                            WHERE b.id = ? FOR UPDATE');
        $s->execute([(int) $bid]);
        $b = $s->fetch();
        if (!$b) { $pdo->rollBack(); return 'Booking tidak ditemukan.'; }
        $old = $b['status'];
        if ($old === $new && $new !== 'dibatalkan') { $pdo->commit(); return true; }

        $occOld = in_array($old, STATUS_OCCUPIED, true);
        $occNew = in_array($new, STATUS_OCCUPIED, true);

        if (!$occOld && $occNew) {
            $u = $pdo->prepare('UPDATE kost SET kamar_tersedia = kamar_tersedia - 1 WHERE id = ? AND kamar_tersedia > 0');
            $u->execute([$b['kost_id']]);
            if ($u->rowCount() === 0) { $pdo->rollBack(); return 'Kamar sudah penuh, status tidak dapat diaktifkan.'; }
        } elseif ($occOld && !$occNew) {
            $pdo->prepare('UPDATE kost SET kamar_tersedia = LEAST(kamar_total, kamar_tersedia + 1) WHERE id = ?')
                ->execute([$b['kost_id']]);
        }

        $fields = ['status = ?', 'updated_at = NOW()'];
        $params = [$new];

        if ($new === 'menunggu_pembayaran') {
            $fields[] = 'confirmed_at = COALESCE(confirmed_at, NOW())';
            $fields[] = 'payment_due = DATE_ADD(NOW(), INTERVAL ' . (int) payment_hours() . ' HOUR)';
            $fields[] = "cancel_reason = ''";
        }
        if ($new === 'menunggu_verifikasi') {
            $fields[] = 'confirmed_at = COALESCE(confirmed_at, NOW())';
        }
        if ($new === 'lunas') {
            $fields[] = 'confirmed_at = COALESCE(confirmed_at, NOW())';
            $fields[] = 'verified_at = NOW()';
            $fields[] = 'paid_at = COALESCE(paid_at, NOW())';
            $fields[] = "cancel_reason = ''";
        }
        if ($new === 'selesai') { $fields[] = 'checkout_at = NOW()'; }
        if ($new === 'dibatalkan') {
            $fields[] = 'cancel_reason = ?';
            $params[] = $alasan !== '' ? $alasan : 'Dibatalkan oleh pengguna.';
            $fields[] = 'payment_due = NULL';
        }
        $params[] = (int) $bid;
        $pdo->prepare('UPDATE bookings SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
        $pdo->commit();

        // Notifikasi lonceng untuk penyewa.
        if (!empty($b['user_id']) && (int) $b['user_id'] !== (int) ($opts['actor_id'] ?? 0)) {
            $pesan = '';
            $link  = 'pesanan.php#booking-' . (int) $bid;
            if ($new === 'menunggu_pembayaran') {
                $due = date('d M Y H:i', strtotime('+' . payment_hours() . ' hours'));
                $pesan = 'Booking ' . $b['kode'] . ' disetujui. Selesaikan pembayaran sebelum ' . $due . '.';
            } elseif ($new === 'menunggu_verifikasi') {
                $pesan = 'Bukti pembayaran booking ' . $b['kode'] . ' diterima dan sedang diverifikasi.';
            } elseif ($new === 'lunas') {
                $pesan = 'Pembayaran booking ' . $b['kode'] . ' terverifikasi. E-Invoice sudah tersedia.';
            } elseif ($new === 'dibatalkan') {
                $pesan = 'Booking ' . $b['kode'] . ' ditolak/dibatalkan. ' . ($alasan !== '' ? 'Alasan: ' . $alasan : '');
            } elseif ($new === 'selesai') {
                $pesan = 'Masa sewa booking ' . $b['kode'] . ' telah selesai. Terima kasih sudah tinggal di Kost.In!';
            }
            if ($pesan !== '') { notify((int) $b['user_id'], $pesan, $link); }
            if ($opts['notify_owner'] ?? false && !empty($b['owner_id'])) {
                notify((int) $b['owner_id'], 'Penyewa ' . $b['nama'] . ' mengubah booking ' . $b['kode'] . ' menjadi ' . STATUS[$new] . '.', 'booking-masuk.php?id=' . (int) $bid);
            }
        }
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        return APP_DEBUG ? $e->getMessage() : 'Terjadi kesalahan saat mengubah status.';
    }
}

/** Batalkan otomatis booking yang melewati batas waktu pembayaran. */
function expire_bookings() {
    static $ran = false;
    if ($ran) { return; }
    $ran = true;
    try {
        $s = db()->query("SELECT id FROM bookings WHERE status = 'menunggu_pembayaran' AND payment_due IS NOT NULL AND payment_due < NOW()");
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) {
            set_booking_status((int) $id, 'dibatalkan', ['reason' => 'Batas waktu pembayaran habis.']);
        }
    } catch (Throwable $e) {
        // Diamkan agar halaman tetap tampil.
    }
}

/* ---------- Notifikasi ---------- */
function notify($user_id, $pesan, $link = '') {
    try {
        $s = db()->prepare('INSERT INTO notifications (user_id, pesan, link) VALUES (?,?,?)');
        $s->execute([(int) $user_id, mb_substr((string) $pesan, 0, 255), mb_substr((string) $link, 0, 255)]);
    } catch (Throwable $e) {
        // Notifikasi tidak boleh menggagalkan aksi utama.
    }
}
function notifications_for($user_id, $limit = 20) {
    try {
        $s = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, (int) $limit));
        $s->execute([(int) $user_id]);
        return $s->fetchAll();
    } catch (Throwable $e) { return []; }
}
function unread_notifications($user_id) {
    try {
        $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND dibaca = 0');
        $s->execute([(int) $user_id]);
        return (int) $s->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
function mark_notifications_read($user_id) {
    try {
        db()->prepare('UPDATE notifications SET dibaca = 1 WHERE user_id = ?')->execute([(int) $user_id]);
    } catch (Throwable $e) { }
}

function log_activity($aksi, $entitas = '', $entitas_id = 0, $user_id = null) {
    try {
        if ($user_id === null) {
            $u = current_user();
            $user_id = $u ? (int) $u['id'] : null;
        }
        $s = db()->prepare('INSERT INTO activities (user_id, aksi, entitas, entitas_id) VALUES (?,?,?,?)');
        $s->execute([$user_id, $aksi, $entitas, (int) $entitas_id]);
    } catch (Throwable $e) {
        // Aktivitas tidak boleh menggagalkan aksi utama.
    }
}

function notif_count($u = null) {
    if (!$u) { $u = current_user(); }
    if (!$u) { return 0; }
    try {
        $unread = unread_notifications((int) $u['id']);
        if ($u['role'] === 'admin') {
            $a = (int) db()->query("SELECT COUNT(*) FROM kost WHERE status = 'menunggu'")->fetchColumn();
            $b = (int) db()->query('SELECT COUNT(*) FROM reviews WHERE reported = 1')->fetchColumn();
            return $unread + $a + $b;
        }
        if ($u['role'] === 'pemilik') {
            $s = db()->prepare("SELECT COUNT(*) FROM bookings b JOIN kost k ON k.id = b.kost_id WHERE k.owner_id = ? AND b.status IN ('pending','menunggu_verifikasi')");
            $s->execute([$u['id']]);
            return $unread + (int) $s->fetchColumn();
        }
        return $unread;
    } catch (Throwable $e) { return 0; }
}

/* ---------- Migrasi skema otomatis (aman untuk database lama) ---------- */
function ensure_schema() {
    $pdo = db();
    $version = 0;
    try { $version = (int) $pdo->query("SELECT nilai FROM settings WHERE kunci = 'schema_version'")->fetchColumn(); } catch (Throwable $e) { $version = 0; }
    if ($version >= 2) { return; }
    try {
        $pdo->exec("ALTER TABLE bookings MODIFY COLUMN status ENUM('pending','menunggu_pembayaran','menunggu_verifikasi','lunas','dibatalkan','selesai') NOT NULL DEFAULT 'pending'");
    } catch (Throwable $e) { }
    $cols = [];
    try { $cols = $pdo->query('SHOW COLUMNS FROM bookings')->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) { $cols = []; }
    $add = [
        'confirmed_at'  => 'DATETIME NULL DEFAULT NULL',
        'payment_due'   => 'DATETIME NULL DEFAULT NULL',
        'paid_at'       => 'DATETIME NULL DEFAULT NULL',
        'verified_at'   => 'DATETIME NULL DEFAULT NULL',
        'checkout_at'   => 'DATETIME NULL DEFAULT NULL',
        'cancel_reason' => "VARCHAR(255) NOT NULL DEFAULT ''",
    ];
    foreach ($add as $col => $def) {
        if (!in_array($col, $cols, true)) {
            try { $pdo->exec('ALTER TABLE bookings ADD COLUMN ' . $col . ' ' . $def); } catch (Throwable $e) { }
        }
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            pesan VARCHAR(255) NOT NULL,
            link VARCHAR(255) NOT NULL DEFAULT '',
            dibaca TINYINT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user (user_id),
            CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) { }
    $defaults = [
        'bank_name' => 'BCA', 'bank_account' => '1234567890', 'bank_owner' => 'PT Kost.In Indonesia',
        'ewallet_name' => 'GoPay', 'ewallet_account' => '0812 3456 7890', 'ewallet_owner' => 'Kost.In',
        'payment_hours' => '24', 'schema_version' => '2',
    ];
    try {
        $stmt = $pdo->prepare('INSERT INTO settings (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
        foreach ($defaults as $k => $v) { $stmt->execute([$k, $v]); }
    } catch (Throwable $e) { }
}

/* ---------- Halaman error ---------- */
function not_found($msg = 'Halaman tidak ditemukan.') {
    http_response_code(404);
    $pageTitle = 'Tidak ditemukan - ' . APP_NAME;
    $active = '';
    include __DIR__ . '/header.php';
    echo '<div class="container section"><div class="panel empty-state"><div class="big-404">404</div><h2>Tidak ditemukan</h2><p class="muted">' . e($msg) . '</p><a class="btn btn-primary" href="' . e(url('index.php')) . '">Kembali ke Beranda</a></div></div>';
    include __DIR__ . '/footer.php';
    exit;
}
