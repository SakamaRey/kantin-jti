<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

if ((pengguna_admin()['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['galat' => 'tidak diizinkan']);
    exit;
}

kadaluarsakan_pesanan($pdo);

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FILTER (WHERE status = 'menunggu') AS menunggu,
            COUNT(*) FILTER (WHERE status = 'diterima') AS diterima,
            COUNT(*) FILTER (WHERE status = 'selesai')  AS selesai,
            COALESCE(MAX(id_pesanan), 0) AS terakhir
     FROM pesanan
     WHERE status IN ('menunggu', 'diterima')
        OR (status = 'selesai' AND DATE(create_pesanan) = ?)"
);
$stmt->execute([date('Y-m-d')]);
$baris = $stmt->fetch();

echo json_encode([
    'tanda' => $baris['menunggu'] . ':' . $baris['diterima'] . ':' . $baris['selesai'] . ':' . $baris['terakhir']
]);