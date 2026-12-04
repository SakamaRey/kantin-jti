<?php
// Dipanggil JavaScript tiap beberapa detik: apakah daftar pesanan masuk berubah?
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

header('Content-Type: application/json');

if ((pengguna_admin()['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['galat' => 'tidak diizinkan']);
    exit;
}

kadaluarsakan_pesanan($pdo);

$baris = $pdo->query(
    "SELECT COUNT(*) AS jumlah, COALESCE(MAX(id_pesanan), 0) AS terakhir FROM pesanan WHERE status = 'menunggu'"
)->fetch();

echo json_encode(['tanda' => $baris['jumlah'] . ':' . $baris['terakhir']]);