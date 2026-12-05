<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_login();

kadaluarsakan_pesanan($pdo);

$stmt = $pdo->prepare(
    "SELECT i.id_item,
            p.id_pesanan,
            p.create_pesanan AS dibuat_pada,
            p.jam_ambil,
            p.status,
            m.nama_menu AS nama,
            i.jumlah,
            i.jumlah * i.harga AS nominal
     FROM item_pesanan i
     JOIN pesanan p ON p.id_pesanan = i.id_pesanan
     JOIN menu m    ON m.id_menu = i.id_menu
     WHERE p.users_id = ?
       AND p.status IN ('menunggu', 'diterima', 'selesai', 'dibatalkan', 'ditolak')
     ORDER BY p.create_pesanan DESC, p.id_pesanan DESC, i.id_item"
);
$stmt->execute([pengguna_saat_ini()['users_id']]);
$daftarRiwayat = $stmt->fetchAll();

$sukses = $_SESSION['pesan_sukses'] ?? '';
unset($_SESSION['pesan_sukses']);

$judul      = 'Riwayat Transaksi';
$aktif      = 'transaksi';
$tampilCari = true;
$tanpaBar   = true;
$skrip      = ['cari.js'];
require __DIR__ . '/../includes/header.php';
?>

        <?php if ($sukses): ?>
            <div class="pesan-sukses" role="status"><?= e($sukses) ?></div>
        <?php endif; ?>

        <?php if (!$daftarRiwayat): ?>

            <p class="riwayat-kosong">Belum ada riwayat transaksi.</p>

        <?php else: ?>

            <ul class="daftar-riwayat">
                <?php foreach ($daftarRiwayat as $baris): ?>
                    <?php
                    $isBatal      = in_array($baris['status'], ['dibatalkan', 'ditolak'], true);
                    $belumDiambil = in_array($baris['status'], ['menunggu', 'diterima'], true);
                    $bisaBatal    = ($baris['status'] === 'menunggu');
                    $urlStatus    = url('pelanggan/pesanan-status.php?id=' . (int) $baris['id_pesanan']);
                    $namaJs       = str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $baris['nama']);
                    ?>
                    <li class="baris-riwayat baris-riwayat-klik" data-cari>
                        <div class="info-riwayat">
                            <h3>
                                <a href="<?= e($urlStatus) ?>" class="link-riwayat">
                                    <?= (int) $baris['jumlah'] ?>x <?= e($baris['nama']) ?>
                                </a>
                            </h3>
                            <p class="tanggal">
                                <?= e(tanggal_pendek($baris['dibuat_pada'])) ?> &bull;
                                Jam <?= e(date('H.i', strtotime($baris['jam_ambil']))) ?> &bull;
                                <span class="label-status <?= $isBatal ? 'status-batal' : '' ?>">
                                    <?= e(ucfirst($baris['status'])) ?>
                                </span>
                                <?php if ($belumDiambil): ?>
                                    <span class="status-belum">(belum diambil)</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="kanan-riwayat">
                            <p class="nominal <?= $isBatal ? 'nominal-batal' : '' ?>">
                                <?= e(rupiah_titik($baris['nominal'])) ?>
                            </p>
                            <?php if ($bisaBatal): ?>
                                <form method="post" action="<?= e(url('pelanggan/pesanan-batal.php')) ?>"
                                      onsubmit="return confirm('Yakin ingin membatalkan <?= e($namaJs) ?>?');">
                                    <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $baris['id_pesanan'] ?>">
                                    <input type="hidden" name="id_item" value="<?= (int) $baris['id_item'] ?>">
                                    <input type="hidden" name="kembali" value="riwayat">
                                    <button type="submit" class="tombol-batal-kecil">Batalkan</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="pesan-kosong" id="pesan-kosong" hidden>Transaksi tidak ditemukan.</p>

        <?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>