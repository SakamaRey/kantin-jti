<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    alihkan('index.php');
}

$id      = (int) ($_POST['id'] ?? 0);
$idItem  = (int) ($_POST['id_item'] ?? 0);
$userId  = (int) pengguna_saat_ini()['users_id'];
$kembali = ($_POST['kembali'] ?? '') === 'riwayat' ? 'pelanggan/riwayat.php' : 'pelanggan/pesanan-status.php?id=' . $id;

if ($id <= 0) {
    alihkan($kembali);
}

$berhasil = false;

if ($idItem > 0) {
    $pdo->beginTransaction();

    try {
        $stmtPesanan = $pdo->prepare(
            "SELECT id_pesanan, users_id, jam_ambil, create_pesanan
             FROM pesanan
             WHERE id_pesanan = ? AND users_id = ? AND status = 'menunggu'
             FOR UPDATE"
        );
        $stmtPesanan->execute([$id, $userId]);
        $pesanan = $stmtPesanan->fetch();

        if ($pesanan) {
            $stmtItem = $pdo->prepare(
                'SELECT id_item, jumlah, harga
                 FROM item_pesanan
                 WHERE id_item = ? AND id_pesanan = ?'
            );
            $stmtItem->execute([$idItem, $id]);
            $item = $stmtItem->fetch();

            if ($item) {
                $stmtJumlah = $pdo->prepare('SELECT COUNT(*) FROM item_pesanan WHERE id_pesanan = ?');
                $stmtJumlah->execute([$id]);
                $jumlahItem = (int) $stmtJumlah->fetchColumn();

                if ($jumlahItem <= 1) {
                    // Jika memang tinggal 1 item, cukup ubah status pesanan ini menjadi dibatalkan
                    $stmtUpdate = $pdo->prepare("UPDATE pesanan SET status = 'dibatalkan' WHERE id_pesanan = ?");
                    $stmtUpdate->execute([$id]);
                } else {
                    // Pisahkan item yang dibatalkan ke baris pesanan baru berstatus 'dibatalkan'
                    $subtotalItem = (int) $item['jumlah'] * (int) $item['harga'];
                    $stmtBaru     = $pdo->prepare(
                        "INSERT INTO pesanan (kode, users_id, status, jam_ambil, total, create_pesanan)
                         VALUES (?, ?, 'dibatalkan', ?, ?, ?)
                         ON CONFLICT (kode) DO NOTHING
                         RETURNING id_pesanan"
                    );

                    $idPesananBaru = false;
                    for ($percobaan = 0; $percobaan < 6; $percobaan++) {
                        $kodeBaru = 'P' . random_int(100000, 999999);
                        $stmtBaru->execute([
                            $kodeBaru,
                            $userId,
                            $pesanan['jam_ambil'],
                            $subtotalItem,
                            $pesanan['create_pesanan'],
                        ]);
                        $idPesananBaru = $stmtBaru->fetchColumn();
                        if ($idPesananBaru !== false) {
                            break;
                        }
                    }

                    if ($idPesananBaru === false) {
                        throw new RuntimeException('Gagal membuat kode pembatalan.');
                    }

                    $stmtPindah = $pdo->prepare(
                        'UPDATE item_pesanan SET id_pesanan = ? WHERE id_item = ? AND id_pesanan = ?'
                    );
                    $stmtPindah->execute([(int) $idPesananBaru, $idItem, $id]);

                    $stmtTotal = $pdo->prepare(
                        'UPDATE pesanan
                         SET total = COALESCE((SELECT SUM(jumlah * harga) FROM item_pesanan WHERE id_pesanan = ?), 0)
                         WHERE id_pesanan = ?'
                    );
                    $stmtTotal->execute([$id, $id]);
                }

                $berhasil = true;
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
} else {
    // Pelanggan hanya boleh membatalkan pesanan selama belum dikonfirmasi admin 
    $stmt = $pdo->prepare(
        "UPDATE pesanan SET status = 'dibatalkan'
         WHERE id_pesanan = ? AND users_id = ? AND status = 'menunggu'"
    );
    $stmt->execute([$id, $userId]);
    $berhasil = $stmt->rowCount() > 0;
}

if ($berhasil) {
    $_SESSION['pesan_sukses'] = 'Pesanan berhasil dibatalkan.';
}

alihkan($kembali);