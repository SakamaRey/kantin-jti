<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

const FOTO_MAKS_BYTE = 2 * 1024 * 1024;   // 2 MB
const FOTO_JENIS     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

$galat = '';
$nilai = ['nama' => '', 'deskripsi' => '', 'harga' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nilai['nama']      = trim((string) ($_POST['nama'] ?? ''));
    $nilai['deskripsi'] = trim((string) ($_POST['deskripsi'] ?? ''));
    $nilai['harga']     = trim((string) ($_POST['harga'] ?? ''));
    $foto               = $_FILES['foto'] ?? null;

    if (!csrf_valid()) {
        $galat = 'Sesi formulir sudah habis. Muat ulang halaman lalu coba lagi.';
    } elseif ($nilai['nama'] === '' || mb_strlen($nilai['nama']) > 20) {
        $galat = 'Nama paket wajib diisi, maksimal 20 karakter.';
    } elseif ($nilai['deskripsi'] === '' || mb_strlen($nilai['deskripsi']) > 150) {
        $galat = 'Deskripsi paket wajib diisi, maksimal 150 karakter.';
    } elseif (!ctype_digit($nilai['harga']) || (int) $nilai['harga'] < 1 || (int) $nilai['harga'] > 1000000) {
        $galat = 'Harga harus berupa angka bulat antara 1 sampai 1.000.000.';
    } elseif (!$foto || $foto['error'] === UPLOAD_ERR_NO_FILE) {
        $galat = 'Foto paket wajib dipilih.';
    } elseif ($foto['error'] === UPLOAD_ERR_INI_SIZE || $foto['error'] === UPLOAD_ERR_FORM_SIZE) {
        $galat = 'Ukuran foto terlalu besar, maksimal 2 MB.';
    } elseif ($foto['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($foto['tmp_name'])) {
        $galat = 'Foto gagal diunggah. Silakan coba lagi.';
    } elseif ($foto['size'] > FOTO_MAKS_BYTE) {
        $galat = 'Ukuran foto terlalu besar, maksimal 2 MB.';
    } else {
        // Jenis file dibaca dari isinya, bukan dari nama atau kiriman browser
        $jenis = (new finfo(FILEINFO_MIME_TYPE))->file($foto['tmp_name']);
        if (!isset(FOTO_JENIS[$jenis]) || @getimagesize($foto['tmp_name']) === false) {
            $galat = 'Foto harus berformat JPG, PNG, atau WebP.';
        }
    }

    if ($galat === '') {
        $cek = $pdo->prepare('SELECT 1 FROM menu WHERE LOWER(nama_menu) = LOWER(?)');
        $cek->execute([$nilai['nama']]);
        if ($cek->fetchColumn()) {
            $galat = 'Sudah ada menu dengan nama itu.';
        }
    }

    if ($galat === '') {
        $namaFile = 'menu-' . bin2hex(random_bytes(8)) . '.' . FOTO_JENIS[$jenis];
        $tujuan   = __DIR__ . '/../assets/images/' . $namaFile;

        if (!move_uploaded_file($foto['tmp_name'], $tujuan)) {
            $galat = 'Foto tidak bisa disimpan di server.';
        } else {
            try {
                $simpan = $pdo->prepare(
                    'INSERT INTO menu (nama_menu, deskripsi, harga, gambar, tersedia) VALUES (?, ?, ?, ?, TRUE)'
                );
                $simpan->execute([$nilai['nama'], $nilai['deskripsi'], (int) $nilai['harga'], $namaFile]);

                $_SESSION['pesan_sukses'] = 'Menu "' . $nilai['nama'] . '" berhasil ditambahkan.';
                alihkan('admin/menu.php');
            } catch (PDOException $e) {
                @unlink($tujuan);   // jangan sisakan foto yatim
                $galat = 'Menu gagal disimpan. Silakan coba lagi.';
            }
        }
    }
}

$judul        = 'Tambah Menu';
$aktif        = 'menu';
$admin        = true;
$kelasHalaman = 'halaman-admin';
$skrip        = ['admin-tambah-menu.js'];
require __DIR__ . '/../includes/header.php';
?>

        <div class="atas-tambah">
            <a class="tombol-kembali" href="<?= e(url('admin/menu.php')) ?>" aria-label="Kembali ke Kelola Menu">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 5l-7 7 7 7"/></svg>
            </a>
            <h1 class="judul-tambah">Tambah Menu</h1>
        </div>

        <form class="form-tambah" method="post" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">

            <?php if ($galat !== ''): ?>
                <p class="galat-form" role="alert"><?= e($galat) ?></p>
            <?php endif; ?>

            <label>Masukkan Nama Paket
                <input type="text" name="nama" maxlength="20" placeholder="contoh: Paket 6" required value="<?= e($nilai['nama']) ?>">
            </label>

            <label>Masukkan Deskripsi Paket
                <textarea name="deskripsi" maxlength="150" placeholder="contoh: Nasi + Ayam Bakar + Lalapan + Sambal" required><?= e($nilai['deskripsi']) ?></textarea>
            </label>

            <label>Masukkan Harga Paket
                <input type="number" name="harga" min="1" max="1000000" step="1" inputmode="numeric" placeholder="contoh: 15000" required value="<?= e($nilai['harga']) ?>">
            </label>

            <div class="label-foto">Masukkan Foto Paket
                <label class="kotak-foto">
                    <svg viewBox="0 0 24 24" aria-hidden="true" id="ikon-foto"><path d="M7 18a4.5 4.5 0 0 1-.6-8.96A6 6 0 0 1 18 8.5a4.8 4.8 0 0 1-.5 9.5"/><path d="M12 12v9M8.5 15.5L12 12l3.5 3.5"/></svg>
                    <img id="pratinjau" alt="Pratinjau foto" hidden>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required aria-label="Foto paket">
                </label>
                <span class="petunjuk-foto">JPG, PNG, atau WebP Maksimal 500 KB.</span>
            </div>

            <button type="submit" class="tombol">Simpan</button>
        </form>

<?php require __DIR__ . '/../includes/footer.php'; ?>