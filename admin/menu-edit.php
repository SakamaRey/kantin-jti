<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

const FOTO_MAKS_BYTE = 2 * 1024 * 1024;   // 2 MB
const FOTO_JENIS     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT id_menu, nama_menu, deskripsi, harga, tersedia,
            CASE WHEN gambar LIKE 'data:%' THEN 'db:' || id_menu || ':' || SUBSTRING(MD5(gambar), 1, 12) ELSE gambar END AS gambar
     FROM menu
     WHERE id_menu = ?"
);
$stmt->execute([$id]);
$menu = $stmt->fetch();

if (!$menu) {
    $_SESSION['pesan_sukses'] = 'Menu tidak ditemukan.';
    alihkan('admin/menu.php');
}

// Hapus file foto lama hanya jika foto hasil unggahan admin dan tidak dipakai menu lain
function hapus_foto_menu(PDO $pdo, $namaFile)
{
    if (strpos($namaFile, 'menu-') !== 0) {
        return; // foto bawaan (paket-1.jpg, dst.) jangan dihapus
    }
    $cek = $pdo->prepare('SELECT 1 FROM menu WHERE gambar = ?');
    $cek->execute([$namaFile]);
    if (!$cek->fetchColumn()) {
        @unlink(__DIR__ . '/../assets/images/' . basename($namaFile));
    }
}

$galat = '';
$nilai = [
    'nama'      => $menu['nama_menu'],
    'deskripsi' => $menu['deskripsi'],
    'harga'     => (string) $menu['harga'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? 'simpan');

    if (!csrf_valid()) {
        $galat = 'Sesi formulir sudah habis. Muat ulang halaman lalu coba lagi.';
    } elseif ($aksi === 'hapus') {
        // Menu yang pernah dipesan tidak boleh dihapus agar riwayat & laporan tetap utuh
        $cek = $pdo->prepare('SELECT 1 FROM item_pesanan WHERE id_menu = ? LIMIT 1');
        $cek->execute([$id]);

        if ($cek->fetchColumn()) {
            $galat = 'Menu ini sudah pernah dipesan sehingga tidak bisa dihapus (riwayat & laporan harus tetap utuh). '
                   . 'Ubah statusnya menjadi "Tidak Tersedia" di halaman Kelola Menu.';
        } else {
            $hapus = $pdo->prepare('DELETE FROM menu WHERE id_menu = ?');
            $hapus->execute([$id]);
            hapus_foto_menu($pdo, $menu['gambar']);

            $_SESSION['pesan_sukses'] = 'Menu "' . $menu['nama_menu'] . '" berhasil dihapus.';
            alihkan('admin/menu.php');
        }
    } else {
        $nilai['nama']      = trim((string) ($_POST['nama'] ?? ''));
        $nilai['deskripsi'] = trim((string) ($_POST['deskripsi'] ?? ''));
        $nilai['harga']     = trim((string) ($_POST['harga'] ?? ''));
        $foto               = $_FILES['foto'] ?? null;
        $adaFotoBaru        = $foto && $foto['error'] !== UPLOAD_ERR_NO_FILE;
        $jenis              = null;

        if ($nilai['nama'] === '' || mb_strlen($nilai['nama']) > 20) {
            $galat = 'Nama paket wajib diisi, maksimal 20 karakter.';
        } elseif ($nilai['deskripsi'] === '' || mb_strlen($nilai['deskripsi']) > 150) {
            $galat = 'Deskripsi paket wajib diisi, maksimal 150 karakter.';
        } elseif (!ctype_digit($nilai['harga']) || (int) $nilai['harga'] < 1 || (int) $nilai['harga'] > 1000000) {
            $galat = 'Harga harus berupa angka bulat antara 1 sampai 1.000.000.';
        } elseif ($adaFotoBaru) {
            if ($foto['error'] === UPLOAD_ERR_INI_SIZE || $foto['error'] === UPLOAD_ERR_FORM_SIZE) {
                $galat = 'Ukuran foto terlalu besar, maksimal 2 MB.';
            } elseif ($foto['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($foto['tmp_name'])) {
                $galat = 'Foto gagal diunggah. Silakan coba lagi.';
            } elseif ($foto['size'] > FOTO_MAKS_BYTE) {
                $galat = 'Ukuran foto terlalu besar, maksimal 2 MB.';
            } else {
                $jenis = (new finfo(FILEINFO_MIME_TYPE))->file($foto['tmp_name']);
                if (!isset(FOTO_JENIS[$jenis]) || @getimagesize($foto['tmp_name']) === false) {
                    $galat = 'Foto harus berformat JPG, PNG, atau WebP.';
                }
            }
        }

        if ($galat === '') {
            $cek = $pdo->prepare('SELECT 1 FROM menu WHERE LOWER(nama_menu) = LOWER(?) AND id_menu <> ?');
            $cek->execute([$nilai['nama'], $id]);
            if ($cek->fetchColumn()) {
                $galat = 'Sudah ada menu lain dengan nama itu.';
            }
        }

        if ($galat === '') {
            $dataGambar = null;

            if ($adaFotoBaru) {
                $isiFoto = @file_get_contents($foto['tmp_name']);
                if ($isiFoto === false || $isiFoto === '') {
                    $galat = 'Foto gagal dibaca. Silakan coba lagi.';
                } else {
                    $dataGambar = 'data:' . $jenis . ';base64,' . base64_encode($isiFoto);
                }
            }

            if ($galat === '') {
                try {
                    if ($adaFotoBaru) {
                        $simpan = $pdo->prepare(
                            'UPDATE menu SET nama_menu = ?, deskripsi = ?, harga = ?, gambar = ? WHERE id_menu = ?'
                        );
                        $simpan->execute([$nilai['nama'], $nilai['deskripsi'], (int) $nilai['harga'], $dataGambar, $id]);
                        hapus_foto_menu($pdo, $menu['gambar']);
                    } else {
                        $simpan = $pdo->prepare(
                            'UPDATE menu SET nama_menu = ?, deskripsi = ?, harga = ? WHERE id_menu = ?'
                        );
                        $simpan->execute([$nilai['nama'], $nilai['deskripsi'], (int) $nilai['harga'], $id]);
                    }

                    $_SESSION['pesan_sukses'] = 'Menu "' . $nilai['nama'] . '" berhasil diperbarui.';
                    alihkan('admin/menu.php');
                } catch (PDOException $e) {
                    error_log('Gagal ubah menu: ' . $e->getMessage());
                    $galat = 'Menu gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    }
}

$judul        = 'Edit Menu';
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
            <h1 class="judul-tambah">Edit Menu</h1>
        </div>

        <form class="form-tambah" method="post" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
            <input type="hidden" name="id" value="<?= (int) $menu['id_menu'] ?>">
            <input type="hidden" name="aksi" value="simpan">

            <?php if ($galat !== ''): ?>
                <p class="galat-form" role="alert"><?= e($galat) ?></p>
            <?php endif; ?>

            <label>Nama Paket
                <input type="text" name="nama" maxlength="20" placeholder="contoh: Paket 6" required value="<?= e($nilai['nama']) ?>">
            </label>

            <label>Deskripsi Paket
                <textarea name="deskripsi" maxlength="150" placeholder="contoh: Nasi + Ayam Bakar + Lalapan + Sambal" required><?= e($nilai['deskripsi']) ?></textarea>
            </label>

            <label>Harga Paket
                <input type="number" name="harga" min="1" max="1000000" step="1" inputmode="numeric" placeholder="contoh: 15000" required value="<?= e($nilai['harga']) ?>">
            </label>

            <div class="label-foto">Foto Paket
                <label class="kotak-foto">
                    <svg viewBox="0 0 24 24" aria-hidden="true" id="ikon-foto" style="display: none;"><path d="M7 18a4.5 4.5 0 0 1-.6-8.96A6 6 0 0 1 18 8.5a4.8 4.8 0 0 1-.5 9.5"/><path d="M12 12v9M8.5 15.5L12 12l3.5 3.5"/></svg>
                    <img id="pratinjau" src="<?= e(url_foto_menu($menu['gambar'], $menu['id_menu'])) ?>" alt="Foto <?= e($menu['nama_menu']) ?>">
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" aria-label="Ganti foto paket">
                </label>
                <span class="petunjuk-foto">Klik foto untuk mengganti. JPG, PNG, atau WebP Maksimal 2 MB.</span>
            </div>

            <button type="submit" class="tombol">Simpan Perubahan</button>
        </form>

        <form method="post" class="form-hapus-menu"
              onsubmit="return confirm('Yakin ingin menghapus menu ini? Tindakan ini tidak bisa dibatalkan.');">
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
            <input type="hidden" name="id" value="<?= (int) $menu['id_menu'] ?>">
            <input type="hidden" name="aksi" value="hapus">
            <button type="submit" class="tombol-hapus-menu">Hapus Menu</button>
        </form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
