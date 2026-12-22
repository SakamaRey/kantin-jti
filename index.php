<?php
require __DIR__ . '/config/koneksi.php';
require __DIR__ . '/includes/fungsi.php';

// Ambil semua menu: yang tersedia tampil lebih dulu, lalu urut natural berdasarkan nama menu
$daftarMenu = $pdo->query(
    "SELECT id_menu, nama_menu, deskripsi, harga, tersedia,
            CASE WHEN gambar LIKE 'data:%' THEN 'db:' || id_menu || ':' || SUBSTRING(MD5(gambar), 1, 12) ELSE gambar END AS gambar
     FROM menu
     ORDER BY tersedia DESC, id_menu ASC"
)->fetchAll();
usort($daftarMenu, static function (array $a, array $b): int {
    $status = ((int) (bool) $b['tersedia']) <=> ((int) (bool) $a['tersedia']);
    if ($status !== 0) {
        return $status;
    }
    return strnatcasecmp((string) $a['nama_menu'], (string) $b['nama_menu'])
        ?: ((int) $a['id_menu'] <=> (int) $b['id_menu']);
});

$judul      = 'Menu';
$tampilCari = true;
$skrip      = ['cari.js'];

require __DIR__ . '/includes/header.php';
?>

        <?php if (!empty($_SESSION['pesan_error'])): ?>
            <div class="pesan-error" role="alert"><?= e($_SESSION['pesan_error']) ?></div>
            <?php unset($_SESSION['pesan_error']); ?>
        <?php endif; ?>

        <div class="tab-kategori">
            <span class="tab aktif">Menu</span>
        </div>

        <section class="grid-menu" id="daftar-menu">
            <?php foreach ($daftarMenu as $menu): ?>
                <?php $tersedia = (bool) $menu['tersedia']; ?>
                <article class="kartu-menu <?= $tersedia ? '' : 'tidak-tersedia' ?>" data-cari>
                    <div class="bungkus-foto">
                        <img src="<?= e(url_foto_menu($menu['gambar'], $menu['id_menu'])) ?>" alt="<?= e($menu['nama_menu']) ?>" width="96" height="96">
                    </div>
                    <h3><?= e($menu['nama_menu']) ?></h3>
                    <p class="deskripsi"><?= e($menu['deskripsi']) ?></p>
                    <div class="baris-harga">
                        <p class="harga"><?= e(rupiah($menu['harga'])) ?></p>

                        <?php if ($tersedia): ?>
                            <!-- Tombol tambah: dikirim ke pelanggan/keranjang-proses.php -->
                            <form method="post" action="<?= e(url('pelanggan/keranjang-proses.php')) ?>">
                                <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                                <input type="hidden" name="aksi" value="tambah:<?= (int) $menu['id_menu'] ?>">
                                <button type="submit" class="tombol-tambah" aria-label="Tambah <?= e($menu['nama_menu']) ?> ke keranjang">+</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="tombol-tambah" disabled aria-label="<?= e($menu['nama_menu']) ?> tidak tersedia">+</button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <p class="pesan-kosong" id="pesan-kosong" hidden>Menu tidak ditemukan.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>