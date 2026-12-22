<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

// ---------- Ubah ketersediaan menu (dipanggil JavaScript, balasannya JSON) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    // Dikirim sebagai "toggle:3" dengan nilai tersedia 1 atau 0
    $bagian = explode(':', (string) ($_POST['aksi'] ?? ''), 2);
    $id     = (int) ($bagian[1] ?? 0);

    if (!csrf_valid() || $bagian[0] !== 'toggle' || $id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        exit;
    }

    $tersedia = ($_POST['tersedia'] ?? '0') === '1';

    $stmt = $pdo->prepare('UPDATE menu SET tersedia = ? WHERE id_menu = ? RETURNING tersedia');
    $stmt->bindValue(1, $tersedia, PDO::PARAM_BOOL);
    $stmt->bindValue(2, $id, PDO::PARAM_INT);
    $stmt->execute();
    $baris = $stmt->fetch();

    if (!$baris) {
        http_response_code(404);
        echo json_encode(['ok' => false]);
        exit;
    }

    echo json_encode(['ok' => true, 'tersedia' => (bool) $baris['tersedia']]);
    exit;
}

// ---------- Tampilkan semua menu ----------
$daftarMenu = $pdo->query(
    "SELECT id_menu, nama_menu, tersedia,
            CASE WHEN gambar LIKE 'data:%' THEN 'db:' || id_menu || ':' || SUBSTRING(MD5(gambar), 1, 12) ELSE gambar END AS gambar
     FROM menu
     ORDER BY id_menu"
)->fetchAll();
usort($daftarMenu, static function (array $a, array $b): int {
    return strnatcasecmp((string) $a['nama_menu'], (string) $b['nama_menu'])
        ?: ((int) $a['id_menu'] <=> (int) $b['id_menu']);
});

$judul        = 'Kelola Menu';
$aktif        = 'menu';
$admin        = true;
$kelasHalaman = 'halaman-admin dengan-bar-tambah';
$skrip        = ['cari.js', 'admin-menu.js'];
$pesanSukses = $_SESSION['pesan_sukses'] ?? '';
unset($_SESSION['pesan_sukses']);
require __DIR__ . '/../includes/header.php';
?>
        <?php if ($pesanSukses !== ''): ?>
            <p class="pesan-sukses-admin" role="status"><?= e($pesanSukses) ?></p>
        <?php endif; ?>

        <label class="cari-admin">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/></svg>
            <input type="search" id="cari" placeholder="Cari makanan" aria-label="Cari makanan" autocomplete="off">
        </label>

        <section class="grid-menu-admin" id="daftar-menu"
                 data-aksi="<?= e(url('admin/menu.php')) ?>" data-csrf="<?= e(token_csrf()) ?>">
            <?php foreach ($daftarMenu as $menu): ?>
                <article class="kartu-menu-admin" data-cari>
                    <img src="<?= e(url_foto_menu($menu['gambar'], $menu['id_menu'])) ?>" alt="<?= e($menu['nama_menu']) ?>" width="96" height="96">
                    <h3><?= e($menu['nama_menu']) ?></h3>

                    <div class="baris-status">
                        <span class="pil-status <?= $menu['tersedia'] ? '' : 'mati' ?>"><?= $menu['tersedia'] ? 'Tersedia' : 'Tidak Tersedia' ?></span>
                        <label class="saklar">
                            <input type="checkbox" data-id="<?= (int) $menu['id_menu'] ?>" <?= $menu['tersedia'] ? 'checked' : '' ?>
                                   aria-label="Menu <?= e($menu['nama_menu']) ?> tersedia">
                            <span></span>
                        </label>
                    </div>

                    <a class="tombol-edit-menu" href="<?= e(url('admin/menu-edit.php?id=' . (int) $menu['id_menu'])) ?>"
                       aria-label="Edit menu <?= e($menu['nama_menu']) ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/></svg>
                        Edit
                    </a>
                </article>
            <?php endforeach; ?>
        </section>

        <p class="pesan-kosong" id="pesan-kosong" hidden>Menu tidak ditemukan.</p>
        <div class="bar-tambah">
            <span>Tambah Menu</span>
            <a class="tombol-plus" href="<?= e(url('admin/menu-tambah.php')) ?>" aria-label="Tambah menu baru">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
            </a>
        </div>

<?php require __DIR__ . '/../includes/footer.php'; ?>