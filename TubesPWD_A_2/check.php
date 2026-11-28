<?php
require __DIR__ . '/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$field = (string) get('field');
$value = trim((string) get('value'));
$exclude = (int) get('exclude', 0);

if (!in_array($field, ['username', 'email'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'available' => false, 'message' => 'Field tidak valid.']);
    exit;
}
if ($value === '' || strlen($value) > 150) {
    echo json_encode(['ok' => true, 'available' => false, 'message' => 'Nilai tidak valid.']);
    exit;
}

if ($field === 'username') {
    $value = strtolower($value);
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $value)) {
        echo json_encode(['ok' => true, 'available' => false, 'message' => 'Username 3-30 karakter, huruf kecil/angka/garis bawah.']);
        exit;
    }
} else {
    $value = strtolower($value);
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['ok' => true, 'available' => false, 'message' => 'Format email tidak valid.']);
        exit;
    }
}

try {
    if ($exclude > 0) {
        $s = db()->prepare('SELECT COUNT(*) FROM users WHERE ' . $field . ' = ? AND id <> ?');
        $s->execute([$value, $exclude]);
    } else {
        $s = db()->prepare('SELECT COUNT(*) FROM users WHERE ' . $field . ' = ?');
        $s->execute([$value]);
    }
    $used = (int) $s->fetchColumn() > 0;
    echo json_encode([
        'ok'        => true,
        'available' => !$used,
        'message'   => $used
            ? ($field === 'username' ? 'Username sudah dipakai.' : 'Email sudah terdaftar.')
            : ($field === 'username' ? 'Username tersedia.' : 'Email bisa digunakan.'),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'available' => false, 'message' => 'Gagal memeriksa data.']);
}
