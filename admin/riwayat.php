<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();
kadaluarsakan_pesanan($pdo);

$infoPeriode = hitung_periode_laporan($_GET['periode'] ?? 'harian', $_GET['tanggal'] ?? '');
$periode     = $infoPeriode['periode'];
$tanggal     = $infoPeriode['tanggal'];

$syarat = ["p.status IN ('selesai', 'dibatalkan')"];
$param  = [];

if ($infoPeriode['awal'] !== null && $infoPeriode['akhir'] !== null) {
    if ($infoPeriode['awal'] === $infoPeriode['akhir']) {
        $syarat[] = 'DATE(p.create_pesanan) = ?';
        $param[]  = $infoPeriode['awal'];
    } else {
        $syarat[] = 'DATE(p.create_pesanan) BETWEEN ? AND ?';
        $param[]  = $infoPeriode['awal'];
        $param[]  = $infoPeriode['akhir'];
    }
}

$stmt = $pdo->prepare(
    "SELECT DATE(p.create_pesanan) AS tanggal,
            p.jam_ambil,
            m.nama_menu,
            i.harga AS harga_satuan,
            COALESCE(SUM(i.jumlah) FILTER (WHERE p.status = 'selesai'), 0)             AS porsi_terjual,
            COALESCE(SUM(i.jumlah) FILTER (WHERE p.status = 'dibatalkan'), 0)          AS porsi_batal,
            COALESCE(SUM(i.jumlah * i.harga) FILTER (WHERE p.status = 'selesai'), 0)   AS subtotal
     FROM item_pesanan i
     JOIN pesanan p ON p.id_pesanan = i.id_pesanan
     JOIN menu m    ON m.id_menu    = i.id_menu
     WHERE " . implode(' AND ', $syarat) . "
     GROUP BY DATE(p.create_pesanan), p.jam_ambil, m.id_menu, m.nama_menu, i.harga
     ORDER BY tanggal DESC, p.jam_ambil ASC, m.id_menu ASC"
);
$stmt->execute($param);
$daftarRiwayat = $stmt->fetchAll();

$judul        = 'Riwayat';
$aktif        = 'riwayat';
$admin        = true;
$kelasHalaman = 'halaman-admin';
$skrip        = ['cari.js'];
require __DIR__ . '/../includes/header.php';
?>

        <label class="cari-admin">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/></svg>
            <input type="search" id="cari" placeholder="Cari makanan atau tanggal" aria-label="Cari makanan" autocomplete="off">
        </label>

        <form method="get" class="filter-laporan">
            <div class="filter-tanggal">
                <select name="periode" aria-label="Periode laporan">
                    <option value="harian" <?= $periode === 'harian' ? 'selected' : '' ?>>Harian</option>
                    <option value="mingguan" <?= $periode === 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
                    <option value="bulanan" <?= $periode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                </select>
                <input type="date" name="tanggal" value="<?= e($tanggal) ?>" aria-label="Pilih tanggal">
            </div>
            <div class="filter-aksi">
                <button type="submit" class="btn-filter">Filter</button>
                <button type="submit" formaction="<?= e(url('admin/laporan-pdf.php')) ?>" formtarget="_blank" class="btn-pdf">Cetak PDF</button>
            </div>
        </form>

        <?php if (!$daftarRiwayat): ?>
            <p class="riwayat-kosong">
                <?= $infoPeriode['aktif'] ? 'Belum ada riwayat transaksi untuk ' . e($infoPeriode['label']) . '.' : 'Belum ada riwayat transaksi.' ?>
            </p>
        <?php endif; ?>

        <section class="daftar-riwayat" id="daftar-riwayat">
            <?php foreach ($daftarRiwayat as $baris): ?>
                <article class="baris-riwayat" data-cari>
                    <div>
                        <h3><?= e($baris['nama_menu']) ?></h3>
                        <p class="tanggal-riwayat">
                            <?= e(tanggal_pendek($baris['tanggal'])) ?> &bull; Jam <?= e(date('H.i', strtotime($baris['jam_ambil']))) ?>
                        </p>
                        <p class="subtotal-riwayat"><?= e(rupiah($baris['subtotal'])) ?></p>
                    </div>
                    <div class="kelompok-pil">
                        <span class="pil-porsi">Terjual <b><?= (int) $baris['porsi_terjual'] ?></b></span>
                        <?php if ((int) $baris['porsi_batal'] > 0): ?>
                            <span class="pil-porsi pil-batal">Batal <b><?= (int) $baris['porsi_batal'] ?></b></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <p class="pesan-kosong" id="pesan-kosong" hidden>Data tidak ditemukan.</p>

<?php require __DIR__ . '/../includes/footer.php'; ?>