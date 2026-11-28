<?php
require __DIR__ . '/functions.php';
header('Content-Type: application/json; charset=utf-8');

if (!is_post()) { http_response_code(405); echo json_encode(['ok' => false]); exit; }
$t = isset($_POST['csrf']) ? $_POST['csrf'] : '';
if (!is_string($t) || !hash_equals(csrf_token(), $t)) { http_response_code(419); echo json_encode(['ok' => false]); exit; }

$u = current_user();
if (!$u) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'login' => url('login.php?next=' . urlencode('favorit.php'))]);
    exit;
}
$id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
if (!get_kost($id)) { http_response_code(404); echo json_encode(['ok' => false]); exit; }

$pdo = db();
$d = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND kost_id = ?');
$d->execute([$u['id'], $id]);
if ($d->rowCount() > 0) {
    echo json_encode(['ok' => true, 'fav' => false]);
} else {
    $pdo->prepare('INSERT IGNORE INTO favorites (user_id, kost_id) VALUES (?, ?)')->execute([$u['id'], $id]);
    echo json_encode(['ok' => true, 'fav' => true]);
}
