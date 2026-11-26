<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

// Jumlah porsi terjual: per menu, per tanggal, dari pesanan yang sudah diterima
$daftarRiwayat = $pdo->query(
    "SELECT m.nama_menu,
            DATE(p.create_pesanan) AS tanggal,
            SUM(i.jumlah)          AS porsi
     FROM item_pesanan i
     JOIN pesanan p ON p.id_pesanan = i.id_pesanan
     JOIN menu m    ON m.id_menu    = i.id_menu
     WHERE p.status IN ('diterima', 'selesai')
     GROUP BY m.id_menu, m.nama_menu, DATE(p.create_pesanan)
     ORDER BY tanggal DESC, m.id_menu"
)->fetchAll();

$judul        = 'Riwayat';
$aktif        = 'riwayat';
$admin        = true;
$kelasHalaman = 'halaman-admin';
$skrip        = ['cari.js'];
require __DIR__ . '/../includes/header.php';
?>

        <label class="cari-admin">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/></svg>
            <input type="search" id="cari" placeholder="Cari makanan" aria-label="Cari makanan" autocomplete="off">
        </label>

        <?php if (!$daftarRiwayat): ?>
            <p class="riwayat-kosong">Belum ada penjualan.</p>
        <?php endif; ?>

        <section class="daftar-riwayat" id="daftar-riwayat">
            <?php foreach ($daftarRiwayat as $baris): ?>
                <article class="baris-riwayat" data-cari>
                    <div>
                        <h3><?= e($baris['nama_menu']) ?></h3>
                        <p class="tanggal-riwayat"><?= e(tanggal_pendek($baris['tanggal'])) ?></p>
                    </div>
                    <span class="pil-porsi">Porsi Terjual <b><?= (int) $baris['porsi'] ?></b></span>
                </article>
            <?php endforeach; ?>
        </section>

        <p class="pesan-kosong" id="pesan-kosong" hidden>Data tidak ditemukan.</p>

<?php require __DIR__ . '/../includes/footer.php'; ?>