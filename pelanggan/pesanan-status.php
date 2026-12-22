<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_login();

$idPesanan    = (int) ($_GET['id'] ?? $_GET['id_pesanan'] ?? 0);
$namaCustomer = pengguna_saat_ini()['username'];

kadaluarsakan_pesanan($pdo);

$stmt = $pdo->prepare('SELECT * FROM pesanan WHERE id_pesanan = ? AND users_id = ?');
$stmt->execute([$idPesanan, pengguna_saat_ini()['users_id']]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    alihkan('index.php');
}

$stmtItem = $pdo->prepare(
    'SELECT m.nama_menu, i.jumlah, i.harga, i.catatan
     FROM item_pesanan i
     JOIN menu m ON m.id_menu = i.id_menu
     WHERE i.id_pesanan = ?
     ORDER BY i.id_item'
);
$stmtItem->execute([$pesanan['id_pesanan']]);
$daftarItem = $stmtItem->fetchAll();

$status       = $pesanan['status']; // menunggu | diterima | ditolak | dibatalkan | selesai
$belumDiambil = in_array($status, ['menunggu', 'diterima'], true);
$jamAmbil     = date('H.i', strtotime($pesanan['jam_ambil']));
$batasAmbil   = date('H.i', strtotime($pesanan['jam_ambil']) + BATAS_TELAT_AMBIL_MENIT * 60);

$judul = 'Status Pesanan';
$polos = true;

if ($belumDiambil) {
    $skrip = ['status-pesanan.js'];
}

$sukses = $_SESSION['pesan_sukses'] ?? '';
unset($_SESSION['pesan_sukses']);

$waktuAmbil      = strtotime(date('Y-m-d', strtotime($pesanan['create_pesanan'])) . ' ' . $pesanan['jam_ambil']);
$lewatBatasAmbil = ($status === 'dibatalkan' && $sukses === '' && $waktuAmbil !== false
    && time() > ($waktuAmbil + BATAS_TELAT_AMBIL_MENIT * 60));

require __DIR__ . '/../includes/header.php';
?>

        <div class="layar-status" id="status-pesanan"
             data-status="<?= e($status) ?>"
             data-cek="<?= e(url('pelanggan/pesanan-cek.php?id=' . (int) $pesanan['id_pesanan'])) ?>">

            <?php if ($sukses): ?>
                <div class="pesan-sukses" role="status"><?= e($sukses) ?></div>
            <?php endif; ?>

            <?php if ($lewatBatasAmbil): ?>
                <div class="pesan-error" role="alert">
                    Pesanan dibatalkan otomatis karena melewati batas waktu pengambilan pukul <?= e($batasAmbil) ?> WIB (toleransi <?= BATAS_TELAT_AMBIL_MENIT ?> menit).
                </div>
            <?php endif; ?>

            <?php if ($status === 'menunggu'): ?>

                <div class="putaran" role="status" aria-label="Menunggu"></div>

                <div class="kartu-status">
                    <h1>Pesanan Sedang Diproses</h1>
                    <p class="badge-belum-diambil">(belum diambil)</p>
                    <p class="redup">Atas Nama: <?= e($namaCustomer) ?> &bull; Menunggu Konfirmasi Admin</p>

                    <?php if ($daftarItem): ?>
                        <div class="rincian-status">
                            <p class="rincian-meta"><?= e(tanggal_pendek($pesanan['create_pesanan'])) ?> &bull; Jam Ambil <?= e($jamAmbil) ?></p>
                            <ul>
                                <?php foreach ($daftarItem as $item): ?>
                                    <li>
                                        <span><?= (int) $item['jumlah'] ?>x <?= e($item['nama_menu']) ?></span>
                                        <span><?= e(rupiah_titik((int) $item['jumlah'] * (int) $item['harga'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="rincian-total">
                                <span>Total</span>
                                <strong><?= e(rupiah_titik($pesanan['total'])) ?></strong>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('pelanggan/riwayat.php')) ?>" class="tombol-status tombol-status-kembali">Kembali ke Riwayat</a>
                </div>

                <form method="post" action="<?= e(url('pelanggan/pesanan-batal.php')) ?>" class="tombol-status-bungkus"
                      onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
                    <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $pesanan['id_pesanan'] ?>">
                    <button type="submit" class="tombol-status tombol-batal-sekunder">Batal</button>
                </form>

            <?php elseif ($status === 'diterima'): ?>

                <div class="ikon-status">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5l5 5L20 6.5"/></svg>
                </div>

                <div class="kartu-status">
                    <p class="redup">Pesanan Atas Nama</p>
                    <p class="kode"><?= e($namaCustomer) ?></p>
                    <p class="kode-kecil">Kode Pesanan: <?= e($pesanan['kode']) ?></p>
                    <p class="badge-belum-diambil">(belum diambil)</p>
                    <p>Sebutkan nama &amp; kode pesanan saat pembayaran dan pengambilan di kantin. Status akan otomatis menjadi <strong>Selesai</strong> setelah admin mengonfirmasi pembayaran.</p>
                    <p class="redup">Ambil paling lambat pukul <?= e($batasAmbil) ?>. Lewat dari itu pesanan otomatis dibatalkan.</p>

                    <?php if ($daftarItem): ?>
                        <div class="rincian-status">
                            <p class="rincian-meta"><?= e(tanggal_pendek($pesanan['create_pesanan'])) ?> &bull; Jam Ambil <?= e($jamAmbil) ?></p>
                            <ul>
                                <?php foreach ($daftarItem as $item): ?>
                                    <li>
                                        <span><?= (int) $item['jumlah'] ?>x <?= e($item['nama_menu']) ?></span>
                                        <span><?= e(rupiah_titik((int) $item['jumlah'] * (int) $item['harga'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="rincian-total">
                                <span>Total</span>
                                <strong><?= e(rupiah_titik($pesanan['total'])) ?></strong>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('pelanggan/riwayat.php')) ?>" class="tombol-status">Lihat Riwayat Transaksi</a>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('index.php')) ?>" class="tombol-status tombol-status-kembali">Kembali ke Menu</a>
                </div>

            <?php elseif ($status === 'selesai'): ?>

                <div class="ikon-status ikon-selesai">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5l5 5L20 6.5"/></svg>
                </div>

                <div class="kartu-status">
                    <p class="badge-selesai">Pembayaran Selesai</p>
                    <p class="kode"><?= e($namaCustomer) ?></p>
                    <p class="kode-bukti"><?= e($pesanan['kode']) ?></p>
                    <p>Pembayaran telah dikonfirmasi admin. Terima kasih!</p>

                    <?php if ($daftarItem): ?>
                        <div class="rincian-status">
                            <p class="rincian-meta"><?= e(tanggal_pendek($pesanan['create_pesanan'])) ?> &bull; Jam Ambil <?= e($jamAmbil) ?></p>
                            <ul>
                                <?php foreach ($daftarItem as $item): ?>
                                    <li>
                                        <span><?= (int) $item['jumlah'] ?>x <?= e($item['nama_menu']) ?></span>
                                        <span><?= e(rupiah_titik((int) $item['jumlah'] * (int) $item['harga'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="rincian-total">
                                <span>Total</span>
                                <strong><?= e(rupiah_titik($pesanan['total'])) ?></strong>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('pelanggan/riwayat.php')) ?>" class="tombol-status">Lihat Riwayat Transaksi</a>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('index.php')) ?>" class="tombol-status tombol-status-kembali">Kembali ke Menu</a>
                </div>

            <?php elseif ($status === 'dibatalkan'): ?>

                <div class="ikon-status">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
                </div>

                <div class="kartu-status">
                    <?php if ($lewatBatasAmbil): ?>
                        <h1 class="kode">Pesanan Dibatalkan Otomatis</h1>
                        <p>Pesanan atas nama <?= e($namaCustomer) ?> melewati batas pengambilan pukul <?= e($batasAmbil) ?> WIB dan tercatat di riwayat transaksi.</p>
                    <?php else: ?>
                        <h1 class="kode">Pesanan Dibatalkan</h1>
                        <p>Pesanan atas nama <?= e($namaCustomer) ?> tercatat di riwayat transaksi.</p>
                    <?php endif; ?>

                    <?php if ($daftarItem): ?>
                        <div class="rincian-status">
                            <p class="rincian-meta"><?= e(tanggal_pendek($pesanan['create_pesanan'])) ?> &bull; Jam Ambil <?= e($jamAmbil) ?></p>
                            <ul>
                                <?php foreach ($daftarItem as $item): ?>
                                    <li>
                                        <span><?= (int) $item['jumlah'] ?>x <?= e($item['nama_menu']) ?></span>
                                        <span><?= e(rupiah_titik((int) $item['jumlah'] * (int) $item['harga'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="rincian-total">
                                <span>Total</span>
                                <strong><?= e(rupiah_titik($pesanan['total'])) ?></strong>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('pelanggan/riwayat.php')) ?>" class="tombol-status">Lihat Riwayat Transaksi</a>
                </div>

            <?php else: ?>

                <div class="ikon-status">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
                </div>

                <div class="kartu-status">
                    <h1 class="kode">Booking di Tolak</h1>
                    <p>Maaf Menunya Baru Saja Habis</p>

                    <?php if ($daftarItem): ?>
                        <div class="rincian-status">
                            <p class="rincian-meta"><?= e(tanggal_pendek($pesanan['create_pesanan'])) ?> &bull; Jam Ambil <?= e($jamAmbil) ?></p>
                            <ul>
                                <?php foreach ($daftarItem as $item): ?>
                                    <li>
                                        <span><?= (int) $item['jumlah'] ?>x <?= e($item['nama_menu']) ?></span>
                                        <span><?= e(rupiah_titik((int) $item['jumlah'] * (int) $item['harga'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="rincian-total">
                                <span>Total</span>
                                <strong><?= e(rupiah_titik($pesanan['total'])) ?></strong>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('pelanggan/riwayat.php')) ?>" class="tombol-status">Lihat Riwayat Transaksi</a>
                </div>

                <div class="tombol-status-bungkus">
                    <a href="<?= e(url('index.php')) ?>" class="tombol-status tombol-status-kembali">Kembali ke Dashboard</a>
                </div>

            <?php endif; ?>

        </div>

<?php require __DIR__ . '/../includes/footer.php'; ?>