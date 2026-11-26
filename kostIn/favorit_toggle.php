<?php
// Klik ikon hati: kalau sudah favorit -> hapus, kalau belum -> tambahkan.
require 'koneksi.php';

if (!isset($_SESSION['user'])) {      // belum login -> arahkan ke login
    header('Location: login.php');
    exit;
}

$uid = $_SESSION['user']['id'];
$kid = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($kid > 0) {
    $sudah = q('SELECT 1 FROM favorit WHERE user_id = ? AND kost_id = ?', array($uid, $kid))->fetch();
    if ($sudah) {
        q('DELETE FROM favorit WHERE user_id = ? AND kost_id = ?', array($uid, $kid));
    } elseif (q('SELECT 1 FROM kost WHERE id = ?', array($kid))->fetch()) {
        q('INSERT INTO favorit (user_id, kost_id) VALUES (?, ?)', array($uid, $kid));
    }
}

// Kembali ke halaman sebelumnya
header('Location: ' . (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'favorit.php'));
exit;
