<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_login();

$keranjang    = keranjang_detail($pdo);
$slotTersedia = slot_jam_tersedia();
$jamTerpilih  = $_SESSION['jam_ambil'] ?? '';
if (!in_array($jamTerpilih, $slotTersedia, true)) {
    $jamTerpilih = $slotTersedia[0] ?? '';
}

$error = $_SESSION['pesan_error'] ?? '';
unset($_SESSION['pesan_error']);

$judul    = 'Keranjang';
$tanpaBar = true;
require __DIR__ . '/../includes/header.php';
?>

        <div class="atas-keranjang">
            <a class="tombol-kembali" href="<?= e(url('index.php')) ?>" aria-label="Kembali ke Menu">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 5l-7 7 7 7"/></svg>
            </a>
            <h1 class="judul-halaman">Keranjang</h1>
        </div>

        <?php if ($error): ?>
            <div class="pesan-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!$keranjang['item']): ?>

            <div class="keranjang-kosong">
                <p>Keranjang masih kosong.</p>
                <a href="<?= e(url('index.php')) ?>" class="tombol">Pilih Menu</a>
            </div>

        <?php else: ?>

            <form method="post" action="<?= e(url('pelanggan/keranjang-proses.php')) ?>" class="form-keranjang">
                <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                <input type="hidden" name="kembali" value="keranjang">

                <!-- Tombol bawaan saat menekan Enter di kolom catatan: hanya menyimpan -->
                <button type="submit" name="aksi" value="simpan" class="tombol-bawaan" tabindex="-1" aria-hidden="true">Simpan</button>

                <ul class="daftar-keranjang">
                    <?php foreach ($keranjang['item'] as $item): ?>
                        <li class="item-keranjang">
                            <div class="item-keranjang-atas">
                                <img src="<?= e(url_foto_menu($item['gambar'], $item['id_menu'])) ?>" alt="" width="64" height="64">

                                <div class="item-info">
                                    <h3><?= e($item['nama_menu']) ?></h3>
                                    <p class="item-harga">
                                        <?= e(rupiah($item['harga'])) ?> &times; <?= (int) $item['jumlah'] ?>
                                        = <strong><?= e(rupiah($item['subtotal'])) ?></strong>
                                    </p>
                                </div>

                                <div class="item-aksi">
                                    <div class="jumlah">
                                        <button type="submit" name="aksi" value="kurang:<?= (int) $item['id_menu'] ?>" aria-label="Kurangi">&minus;</button>
                                        <span><?= (int) $item['jumlah'] ?></span>
                                        <button type="submit" name="aksi" value="tambah:<?= (int) $item['id_menu'] ?>" aria-label="Tambah">+</button>
                                    </div>
                                </div>
                            </div>

                            <input type="text" class="input-catatan-keranjang" name="catatan[<?= (int) $item['id_menu'] ?>]"
                                   value="<?= e($item['catatan']) ?>" maxlength="200"
                                   placeholder="Catatan, mis. tanpa timun" aria-label="Catatan untuk <?= e($item['nama_menu']) ?>">
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($slotTersedia): ?>
                    <div class="baris-jam">
                        <label for="jam_ambil">Akan Diambil Pada Jam:</label>
                        <select id="jam_ambil" name="jam_ambil">
                            <?php foreach ($slotTersedia as $jam): ?>
                                <option value="<?= e($jam) ?>" <?= $jam === $jamTerpilih ? 'selected' : '' ?>><?= e(str_replace(':', '.', $jam)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <div class="pesan-error" role="alert">
                        Kantin sudah tidak menerima pesanan untuk hari ini (jam ambil terakhir 14.00). Silakan pesan kembali besok mulai pukul 10.00.
                    </div>
                <?php endif; ?>

                <div class="ringkasan-total">
                    <span>Subtotal :</span>
                    <strong><?= e(rupiah_formal($keranjang['total'])) ?></strong>
                </div>

                <div class="aksi-keranjang">
                    <button type="submit" name="aksi" value="pesan" class="tombol" <?= $slotTersedia ? '' : 'disabled' ?>>Lanjut Pembayaran</button>
                </div>
            </form>

        <?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>