<?php
// Mengirimkan foto menu yang tersimpan di database (atau fallback file lokal).
// Sengaja tidak memulai session agar pemuatan gambar paralel tidak saling mengunci.
require __DIR__ . '/config/koneksi.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare('SELECT gambar FROM menu WHERE id_menu = ?');
$stmt->execute([$id]);
$gambar = (string) $stmt->fetchColumn();

if ($gambar === '') {
    http_response_code(404);
    exit;
}

header('X-Content-Type-Options: nosniff');

if (preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#s', $gambar, $cocok)) {
    $biner = base64_decode($cocok[2], true);
    if ($biner === false) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $cocok[1]);
    header('Content-Length: ' . strlen($biner));
    header('Cache-Control: public, max-age=86400');
    echo $biner;
    exit;
}

$pathLokal = __DIR__ . '/assets/images/' . basename($gambar);
if (is_file($pathLokal)) {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($pathLokal) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($pathLokal));
    header('Cache-Control: public, max-age=86400');
    readfile($pathLokal);
    exit;
}

http_response_code(404);
