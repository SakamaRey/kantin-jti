<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();
kadaluarsakan_pesanan($pdo);
date_default_timezone_set('Asia/Jakarta');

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

$sql = "SELECT DATE(p.create_pesanan) AS tanggal,
               p.jam_ambil,
               m.nama_menu,
               i.harga AS harga_satuan,
               COALESCE(SUM(i.jumlah) FILTER (WHERE p.status = 'selesai'), 0)             AS porsi_terjual,
               COALESCE(SUM(i.jumlah) FILTER (WHERE p.status = 'dibatalkan'), 0)          AS porsi_batal,
               COALESCE(SUM(i.jumlah * i.harga) FILTER (WHERE p.status = 'selesai'), 0)   AS subtotal,
               COALESCE(SUM(i.jumlah * i.harga) FILTER (WHERE p.status = 'dibatalkan'), 0) AS nominal_batal
        FROM item_pesanan i
        JOIN pesanan p ON p.id_pesanan = i.id_pesanan
        JOIN menu m    ON m.id_menu    = i.id_menu
        WHERE " . implode(' AND ', $syarat) . "
        GROUP BY DATE(p.create_pesanan), p.jam_ambil, m.id_menu, m.nama_menu, i.harga
        ORDER BY tanggal DESC, p.jam_ambil ASC, m.id_menu ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($param);
$daftarRekap = $stmt->fetchAll();

$totalTerjual      = 0;
$totalBatal        = 0;
$totalPendapatan   = 0;
$totalNominalBatal = 0;

foreach ($daftarRekap as $baris) {
    $totalTerjual      += (int) $baris['porsi_terjual'];
    $totalBatal        += (int) $baris['porsi_batal'];
    $totalPendapatan   += (int) $baris['subtotal'];
    $totalNominalBatal += (int) $baris['nominal_batal'];
}

$labelPeriode = $infoPeriode['label'];
$judulLaporan = 'Laporan Rekapitulasi Transaksi & Penjualan Menu' . ($infoPeriode['judul'] !== '' ? ' (' . $infoPeriode['judul'] . ')' : '');
$queryKembali = http_build_query(array_filter([
    'periode' => $infoPeriode['aktif'] ? $periode : '',
    'tanggal' => $tanggal,
]));
$urlKembali = url('admin/riwayat.php') . ($queryKembali !== '' ? '?' . $queryKembali : '');

$namaAdmin  = pengguna_admin()['username'] ?? 'Admin';
$waktuCetak = date('d M Y, H.i') . ' WIB';
$tanggalTtd = date('d M Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Transaksi Kantin JTI Polinema</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 16mm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #eeeeee;
            color: #111111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.5;
        }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            max-width: 820px;
            margin: 16px auto 0;
            padding: 10px 16px;
            border: 1px solid #d4d4d4;
            border-radius: 4px;
            background: #ffffff;
            color: #222222;
            font-weight: 600;
        }
        .toolbar-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }
        .toolbar-filter select,
        .toolbar-filter input[type="date"] {
            padding: 6px 8px;
            border: 1px solid #bdbdbd;
            border-radius: 4px;
            background: #ffffff;
            color: #222222;
            font: inherit;
            font-size: 12px;
        }
        .toolbar-aksi { display: flex; gap: 8px; }
        .btn {
            display: inline-block;
            padding: 7px 14px;
            border: 1px solid #bdbdbd;
            border-radius: 4px;
            font: inherit;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-cetak {
            background: #222222;
            border-color: #222222;
            color: #ffffff;
        }
        .btn-kembali {
            background: #f5f5f5;
            color: #222222;
        }
        .kertas {
            max-width: 820px;
            margin: 16px auto 32px;
            padding: 32px 36px;
            border: 1px solid #dcdcdc;
            background: #ffffff;
        }
        .kop {
            padding-bottom: 10px;
            border-bottom: 3px double #111111;
            text-align: center;
        }
        .kop h1 {
            color: #111111;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .kop p {
            margin-top: 2px;
            color: #333333;
            font-size: 12px;
        }
        .judul-laporan {
            margin: 18px 0 14px;
            color: #111111;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .meta {
            width: 100%;
            margin-bottom: 16px;
            border-collapse: collapse;
        }
        .meta td {
            padding: 2px 4px;
            font-size: 12px;
            vertical-align: top;
        }
        .meta td:first-child {
            width: 130px;
            font-weight: 600;
            color: #222222;
        }

        .rekap {
            width: 100%;
            margin-bottom: 16px;
            border-collapse: collapse;
            font-size: 11.5px;
        }
        .rekap th,
        .rekap td {
            padding: 6px 8px;
            border: 1px solid #444444;
        }
        .rekap thead th {
            background: #efefef;
            color: #111111;
            font-weight: 700;
            text-align: center;
        }
        .rekap tfoot td {
            background: #f5f5f5;
            font-weight: 700;
            color: #111111;
        }
        .tengah { text-align: center; }
        .kanan { text-align: right; white-space: nowrap; }
        .batal { font-weight: 700; }

        .ttd {
            display: flex;
            justify-content: flex-end;
            margin-top: 24px;
        }
        .ttd-kotak {
            min-width: 210px;
            text-align: center;
        }
        .ttd-ruang { height: 64px; }

        @media print {
            body {
                background: #ffffff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .toolbar { display: none; }
            .kertas {
                max-width: none;
                margin: 0;
                padding: 0;
                border: 0;
            }
            .ttd {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .rekap thead { display: table-header-group; }
            .rekap tr { break-inside: avoid; }
        }
    </style>
</head>
<body>

    <div class="toolbar">
        <form method="get" class="toolbar-filter">
            <select name="periode" aria-label="Periode laporan">
                <option value="harian" <?= $periode === 'harian' ? 'selected' : '' ?>>Harian</option>
                <option value="mingguan" <?= $periode === 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
                <option value="bulanan" <?= $periode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
            </select>
            <input type="date" name="tanggal" value="<?= e($tanggal) ?>" aria-label="Pilih tanggal">
            <button type="submit" class="btn btn-kembali">Terapkan</button>
        </form>
        <div class="toolbar-aksi">
            <a class="btn btn-kembali" href="<?= e($urlKembali) ?>">Kembali</a>
            <button type="button" class="btn btn-cetak" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="kertas">
        <header class="kop">
            <h1>KANTIN JTI — SIMANTIN-JTI</h1>
            <p>Jurusan Teknologi Informasi, Politeknik Negeri Malang</p>
        </header>

        <h2 class="judul-laporan"><?= e($judulLaporan) ?></h2>

        <table class="meta">
            <tr><td>Periode</td><td>: <?= e($labelPeriode) ?></td></tr>
            <tr><td>Dicetak Oleh</td><td>: <?= e($namaAdmin) ?> (Admin)</td></tr>
            <tr><td>Tanggal Cetak</td><td>: <?= e($waktuCetak) ?></td></tr>
        </table>

        <table class="rekap">
            <thead>
                <tr>
                    <th style="width: 36px;">No</th>
                    <th>Tanggal</th>
                    <th>Jam Ambil</th>
                    <th>Nama Menu</th>
                    <th>Harga Satuan</th>
                    <th>Porsi Terjual</th>
                    <th>Porsi Batal</th>
                    <th>Subtotal Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$daftarRekap): ?>
                    <tr>
                        <td colspan="8" class="tengah">Belum ada data transaksi pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarRekap as $indeks => $baris): ?>
                        <tr>
                            <td class="tengah"><?= $indeks + 1 ?></td>
                            <td class="tengah"><?= e(tanggal_pendek($baris['tanggal'])) ?></td>
                            <td class="tengah"><?= e(date('H.i', strtotime($baris['jam_ambil']))) ?></td>
                            <td><?= e($baris['nama_menu']) ?></td>
                            <td class="kanan"><?= e(rupiah($baris['harga_satuan'])) ?></td>
                            <td class="tengah"><?= (int) $baris['porsi_terjual'] ?></td>
                            <td class="tengah <?= (int) $baris['porsi_batal'] > 0 ? 'batal' : '' ?>">
                                <?= (int) $baris['porsi_batal'] ?>
                            </td>
                            <td class="kanan"><?= e(rupiah($baris['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="kanan">TOTAL</td>
                    <td class="tengah"><?= $totalTerjual ?></td>
                    <td class="tengah"><?= $totalBatal ?></td>
                    <td class="kanan"><?= e(rupiah($totalPendapatan)) ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="ttd">
            <div class="ttd-kotak">
                <p>Malang, <?= e($tanggalTtd) ?></p>
                <p>Pengelola Kantin JTI,</p>
                <div class="ttd-ruang"></div>
                <p><strong>( <?= e($namaAdmin) ?> )</strong></p>
            </div>
        </div>
    </div>

</body>
</html>
