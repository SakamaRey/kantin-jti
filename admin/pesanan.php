<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $bagian   = explode(':', (string) ($_POST['aksi'] ?? ''), 2);
    $perintah = $bagian[0];
    $id       = (int) ($bagian[1] ?? 0);

    $transisi = [
        'terima'  => ['menunggu', 'diterima'],
        'tolak'   => ['menunggu', 'ditolak'],
        'selesai' => ['diterima', 'selesai'],
    ];

    if (isset($transisi[$perintah]) && $id > 0) {
        [$statusAsal, $statusBaru] = $transisi[$perintah];

        $stmt = $pdo->prepare(
            'UPDATE pesanan p
             SET status = ?
             FROM users u
             WHERE p.id_pesanan = ? AND p.status = ? AND u.users_id = p.users_id
             RETURNING u.username'
        );
        $stmt->execute([$statusBaru, $id, $statusAsal]);
        $namaCustomer = $stmt->fetchColumn();

        if ($namaCustomer) {
            if ($perintah === 'terima') {
                $_SESSION['nama_diterima'] = $namaCustomer;
            } elseif ($perintah === 'tolak') {
                $_SESSION['pesan_admin'] = "Pesanan atas nama $namaCustomer berhasil ditolak.";
            } elseif ($perintah === 'selesai') {
                $_SESSION['pesan_admin'] = "Pembayaran atas nama $namaCustomer berhasil dikonfirmasi.";
            }
        }
    }

    alihkan('admin/pesanan.php');
}

$namaDiterima = $_SESSION['nama_diterima'] ?? '';
$pesanAdmin   = $_SESSION['pesan_admin'] ?? '';
unset($_SESSION['nama_diterima'], $_SESSION['pesan_admin']);

// Pesanan yang lewat jam ambil otomatis dibatalkan
kadaluarsakan_pesanan($pdo);

$stmt = $pdo->prepare(
    "SELECT p.id_pesanan, p.kode, p.status, p.jam_ambil, p.total, u.username
     FROM pesanan p
     JOIN users u ON u.users_id = p.users_id
     WHERE p.status IN ('menunggu', 'diterima')
        OR (p.status = 'selesai' AND p.create_pesanan >= NOW() - INTERVAL '24 hours')   
     ORDER BY p.jam_ambil, p.create_pesanan, p.id_pesanan"
);
$stmt->execute();  
$semuaPesanan = $stmt->fetchAll();

$pesananMenunggu = [];
$pesananDiterima = [];
$pesananSelesai  = [];
foreach ($semuaPesanan as $p) {
    if ($p['status'] === 'menunggu') {
        $pesananMenunggu[] = $p;
    } elseif ($p['status'] === 'diterima') {
        $pesananDiterima[] = $p;
    } else {
        $pesananSelesai[] = $p;
    }
}
// Yang terakhir dibayar tampil paling atas
$pesananSelesai = array_reverse($pesananSelesai);

$itemPesanan = [];
if ($semuaPesanan) {
    $ids      = array_column($semuaPesanan, 'id_pesanan');
    $tandaSql = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare(
        "SELECT i.id_pesanan, m.nama_menu, i.jumlah, i.catatan
         FROM item_pesanan i
         JOIN menu m ON m.id_menu = i.id_menu
         WHERE i.id_pesanan IN ($tandaSql)
         ORDER BY i.id_item"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $baris) {
        $itemPesanan[$baris['id_pesanan']][] = $baris;
    }
}

$terakhir = $semuaPesanan ? max(array_column($semuaPesanan, 'id_pesanan')) : 0;
$tanda    = count($pesananMenunggu) . ':' . count($pesananDiterima) . ':' . count($pesananSelesai) . ':' . $terakhir;

$judul        = 'Pesanan Masuk';
$aktif        = 'pesanan';
$admin        = true;
$kelasHalaman = 'halaman-admin';
$skrip        = ['admin-pesanan.js', 'cari.js'];
require __DIR__ . '/../includes/header.php';

function tampil_bawah_pesanan(array $pesanan, array $items)
{
    $jam = strtotime($pesanan['jam_ambil']);
    ?>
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
    <?php
}

function tampil_item_pesanan(array $items)
{
    ?>
    <p class="pesanan-item">
        <?php foreach ($items as $item): ?>
            <span><?= (int) $item['jumlah'] ?>x <?= e($item['nama_menu']) ?></span>
        <?php endforeach; ?>
    </p>
    <?php
}
?>

        <div class="judul-bar">
            <span class="ikon-bar" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15z"/><path d="M10 21h4"/><path d="M3.5 8.5A9.5 9.5 0 0 1 6 4.5M20.5 8.5A9.5 9.5 0 0 0 18 4.5"/></svg>
            </span>
            <h1>Pesanan Masuk</h1>
        </div>

        <label class="cari-admin cari-pesanan">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/></svg>
            <input type="search" id="cari" placeholder="Cari username customer atau kode" aria-label="Cari username customer atau kode pesanan" autocomplete="off">
        </label>

        <?php if ($namaDiterima): ?>
            <div class="kartu-kode" role="status" aria-label="Pesanan diterima">
                <small class="label-diterima">Pesanan Diterima Atas Nama</small>
                <?= e($namaDiterima) ?>
            </div>
        <?php endif; ?>

        <?php if ($pesanAdmin): ?>
            <p class="pesan-sukses-admin" role="status"><?= e($pesanAdmin) ?></p>
        <?php endif; ?>

        <section id="daftar-pesanan" data-cek="<?= e(url('admin/pesanan-cek.php')) ?>" data-tanda="<?= e($tanda) ?>">

            <!--Menunggu konfirmasi -->
            <?php if (!$pesananMenunggu): ?>
                <p class="riwayat-kosong">Belum ada pesanan masuk.</p>
            <?php endif; ?>

            <?php foreach ($pesananMenunggu as $pesanan): ?>
                <?php $items = $itemPesanan[$pesanan['id_pesanan']] ?? []; ?>
                <article class="pesanan-kartu" data-cari="<?= e($pesanan['username'] . ' ' . $pesanan['kode']) ?>">
                    <h2><?= e($pesanan['username']) ?></h2>

                    <?php tampil_item_pesanan($items); ?>

                    <form method="post" class="pesanan-aksi">
                        <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                        <button type="submit" name="aksi" value="tolak:<?= (int) $pesanan['id_pesanan'] ?>"
                                class="btn-tolak"
                                data-konfirmasi="Yakin ingin menolak pesanan atas nama <?= e($pesanan['username']) ?>?">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>Tolak
                        </button>
                        <button type="submit" name="aksi" value="terima:<?= (int) $pesanan['id_pesanan'] ?>" class="btn-terima">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5l5 5L20 6.5"/></svg>Konfirmasi
                        </button>
                    </form>

                    <?php tampil_bawah_pesanan($pesanan, $items); ?>
                </article>
            <?php endforeach; ?>

            <!-- Sudah dikonfirmasi: disiapkan dapur, menunggu admin konfirmasi pembayaran -->
            <?php if ($pesananDiterima): ?>
                <h2 class="subjudul-admin">Disiapkan &bull; Menunggu Pembayaran (<?= count($pesananDiterima) ?>)</h2>

                <?php foreach ($pesananDiterima as $pesanan): ?>
                    <?php $items = $itemPesanan[$pesanan['id_pesanan']] ?? []; ?>
                    <article class="pesanan-kartu pesanan-disiapkan" data-cari="<?= e($pesanan['username'] . ' ' . $pesanan['kode']) ?>">
                        <h2><?= e($pesanan['username']) ?></h2>
                        <span class="pil-keterangan pil-belum-bayar">Belum Dibayar &bull; <?= e($pesanan['kode']) ?></span>

                        <?php tampil_item_pesanan($items); ?>

                        <form method="post" class="pesanan-aksi">
                            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                            <button type="submit" name="aksi" value="selesai:<?= (int) $pesanan['id_pesanan'] ?>"
                                    class="btn-sudah-bayar"
                                    data-konfirmasi="Konfirmasi pembayaran atas nama <?= e($pesanan['username']) ?> sudah diterima?">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5l5 5L20 6.5"/></svg>Sudah Bayar
                            </button>
                        </form>

                        <?php tampil_bawah_pesanan($pesanan, $items); ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Sudah dibayar hari ini -->
            <?php if ($pesananSelesai): ?>
                <h2 class="subjudul-admin">Sudah Dibayar Hari Ini (<?= count($pesananSelesai) ?>)</h2>

                <?php foreach ($pesananSelesai as $pesanan): ?>
                    <?php $items = $itemPesanan[$pesanan['id_pesanan']] ?? []; ?>
                    <article class="pesanan-kartu pesanan-lunas" data-cari="<?= e($pesanan['username'] . ' ' . $pesanan['kode']) ?>">
                        <h2><?= e($pesanan['username']) ?></h2>
                        <span class="pil-keterangan pil-lunas">Lunas &bull; <?= e($pesanan['kode']) ?></span>
                        <?php tampil_item_pesanan($items); ?>
                        <?php tampil_bawah_pesanan($pesanan, $items); ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <p class="pesan-kosong" id="pesan-kosong" hidden>Pesanan customer tidak ditemukan.</p>
        </section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
