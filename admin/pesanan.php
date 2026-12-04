<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

// ---------- Terima / tolak pesanan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    // Tombol mengirim "terima:12" atau "tolak:12"
    $bagian   = explode(':', (string) ($_POST['aksi'] ?? ''), 2);
    $perintah = $bagian[0];
    $id       = (int) ($bagian[1] ?? 0);

    $statusBaru = ['terima' => 'diterima', 'tolak' => 'ditolak'][$perintah] ?? null;

    if ($statusBaru && $id > 0) {
        // Hanya pesanan yang masih "menunggu" yang bisa diubah
        $stmt = $pdo->prepare(
            "UPDATE pesanan SET status = ? WHERE id_pesanan = ? AND status = 'menunggu' RETURNING kode"
        );
        $stmt->execute([$statusBaru, $id]);
        $kode = $stmt->fetchColumn();

        if ($kode && $perintah === 'terima') {
            $_SESSION['kode_diterima'] = $kode;   // ditampilkan sekali di atas daftar
        }
    }

    alihkan('admin/pesanan.php');
}

$namaDiterima = $_SESSION['nama_diterima'] ?? '';
$pesanAdmin   = $_SESSION['pesan_admin'] ?? '';
unset($_SESSION['nama_diterima'], $_SESSION['pesan_admin']);

// Pesanan yang lewat jam ambil otomatis dibatalkan
kadaluarsakan_pesanan($pdo);

$kodeDiterima = $_SESSION['kode_diterima'] ?? '';
unset($_SESSION['kode_diterima']);

// ---------- Ambil pesanan yang menunggu ----------
$daftarPesanan = $pdo->query(
    "SELECT p.id_pesanan, p.kode, p.jam_ambil, p.total, u.username
     FROM pesanan p
     JOIN users u ON u.users_id = p.users_id
     WHERE p.status = 'menunggu'
     ORDER BY p.create_pesanan, p.id_pesanan"
)->fetchAll();

// Item tiap pesanan, dikelompokkan per id_pesanan
$itemPesanan = [];
if ($daftarPesanan) {
    $ids = array_column($daftarPesanan, 'id_pesanan');
    $tanda = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare(
        "SELECT i.id_pesanan, m.nama_menu, i.jumlah, i.catatan
         FROM item_pesanan i
         JOIN menu m ON m.id_menu = i.id_menu
         WHERE i.id_pesanan IN ($tanda)
         ORDER BY i.id_item"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $baris) {
        $itemPesanan[$baris['id_pesanan']][] = $baris;
    }
}

// Penanda untuk auto-refresh: berubah jika ada pesanan baru / berkurang
$tanda = count($daftarPesanan) . ':' . ($daftarPesanan ? max(array_column($daftarPesanan, 'id_pesanan')) : 0);

$judul        = 'Pesanan Masuk';
$aktif        = 'pesanan';
$admin        = true;
$kelasHalaman = 'halaman-admin';
$skrip        = ['admin-pesanan.js'];
require __DIR__ . '/../includes/header.php';
?>

        <div class="admin-atas">
            <a href="<?= e(url('admin/logout.php')) ?>" class="tombol-logout">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><circle cx="12" cy="9.5" r="3"/><path d="M6.5 18c1.2-2.4 3.2-3.5 5.5-3.5s4.3 1.1 5.5 3.5"/></svg>
                LOG OUT
            </a>
        </div>

        <div class="judul-bar">
            <span class="ikon-bar" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15z"/><path d="M10 21h4"/><path d="M3.5 8.5A9.5 9.5 0 0 1 6 4.5M20.5 8.5A9.5 9.5 0 0 0 18 4.5"/></svg>
            </span>
            <h1>Pesanan Masuk</h1>
        </div>

        <?php if ($kodeDiterima): ?>
            <div class="kartu-kode" role="status" aria-label="Pesanan diterima">
                <?= e($kodeDiterima) ?>
            </div>
        <?php endif; ?>

        <section id="daftar-pesanan" data-cek="<?= e(url('admin/pesanan-cek.php')) ?>" data-tanda="<?= e($tanda) ?>">
            <?php if (!$daftarPesanan): ?>
                <p class="riwayat-kosong">Belum ada pesanan masuk.</p>
            <?php endif; ?>

            <?php foreach ($daftarPesanan as $pesanan): ?>
                <?php
                $items = $itemPesanan[$pesanan['id_pesanan']] ?? [];
                $jam   = strtotime($pesanan['jam_ambil']);
                ?>
                <article class="pesanan-kartu">
                    <h2><?= e($pesanan['username']) ?></h2>

                    <p class="pesanan-item">
                        <?php foreach ($items as $item): ?>
                            <span><?= (int) $item['jumlah'] ?>x <?= e($item['nama_menu']) ?></span>
                        <?php endforeach; ?>
                    </p>

                    <form method="post" class="pesanan-aksi">
                        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                        <button type="submit" name="aksi" value="tolak:<?= (int) $pesanan['id_pesanan'] ?>" class="btn-tolak">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>Tolak
                        </button>
                        <button type="submit" name="aksi" value="terima:<?= (int) $pesanan['id_pesanan'] ?>" class="btn-terima">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5l5 5L20 6.5"/></svg>Konfirmasi
                        </button>
                    </form>

                    <p class="pesanan-bawah">
                        <span class="pil-jam"><?= e(date('H.i', $jam)) ?> <?= date('H', $jam) < 12 ? 'AM' : 'PM' ?></span>
                        <span class="pesanan-total"><?= e(str_replace('Rp.', 'Rp', rupiah_formal($pesanan['total']))) ?></span>
                    </p>

                    <?php foreach ($items as $item): ?>
                        <?php if (trim((string) $item['catatan']) !== ''): ?>
                            <p class="pesanan-catatan">
                                <?= count($items) > 1 ? e($item['nama_menu']) . ': ' : '' ?><?= e($item['catatan']) ?>
                            </p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>
        </section>

<?php require __DIR__ . '/../includes/footer.php'; ?>