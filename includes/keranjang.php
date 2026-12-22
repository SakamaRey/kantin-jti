<?php
// Fungsi keranjang belanja dan pembuatan pesanan.
// Keranjang disimpan di session (hilang jika logout)
// Pilihan jam ambil: 10:00, 10:30, ... 14:00
function slot_jam()
{
    $slot = [];
    for ($menit = 10 * 60; $menit <= 22 * 60; $menit += 30) {
        $slot[] = sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
    }
    return $slot;
}

const JEDA_SIAP_MENIT = 15;

function slot_jam_tersedia()
{
    $batas = (int) date('H') * 60 + (int) date('i') + JEDA_SIAP_MENIT;

    return array_values(array_filter(slot_jam(), function ($jam) use ($batas) {
        [$h, $m] = array_map('intval', explode(':', $jam));
        return $h * 60 + $m >= $batas;
    }));
}

// Tambah (+1) atau kurangi (-1) jumlah satu menu. Jumlah 0 berarti dihapus dari keranjang.
function keranjang_ubah($menuId, $selisih)
{
    $jumlah = ($_SESSION['keranjang'][$menuId]['jumlah'] ?? 0) + $selisih;

    if ($jumlah <= 0) {
        unset($_SESSION['keranjang'][$menuId]);
        return;
    }

    $_SESSION['keranjang'][$menuId]['jumlah']  = min($jumlah, 20); // maksimal 20 per menu
    $_SESSION['keranjang'][$menuId]['catatan'] = $_SESSION['keranjang'][$menuId]['catatan'] ?? '';
}

function keranjang_hapus($menuId)
{
    unset($_SESSION['keranjang'][$menuId]);
}

function keranjang_kosongkan()
{
    unset($_SESSION['keranjang'], $_SESSION['jam_ambil']);
}

// Isi keranjang lengkap dengan nama dan harga dari database.
function keranjang_detail(PDO $pdo)
{
    $hasil = [
        'item'        => [],
        'item_habis'  => [], // Menampung nama menu yang baru saja habis
        'jumlah_item' => 0,
        'total'       => 0
    ];
    $isi = $_SESSION['keranjang'] ?? [];

    if (!$isi) {
        return $hasil;
    }

    $id    = array_keys($isi);
    $tanda = implode(',', array_fill(0, count($id), '?'));
    
    // Hapus "tersedia = TRUE" agar nama menu yang habis tetap terbaca
    $stmt  = $pdo->prepare("SELECT * FROM menu WHERE id_menu IN ($tanda) ORDER BY id_menu");
    $stmt->execute($id);

    foreach ($stmt->fetchAll() as $menu) {
        $idMenu = (int) $menu['id_menu'];

        // Cek apakah menu dimatikan admin (tersedia == false)
        if (!$menu['tersedia']) {
            $hasil['item_habis'][] = $menu['nama_menu'];
            unset($_SESSION['keranjang'][$idMenu]); // Bersihkan dari session keranjang
            continue;
        }

        $jumlah = $isi[$idMenu]['jumlah'];

        $hasil['item'][] = [
            'id_menu'   => $idMenu,
            'nama_menu' => $menu['nama_menu'],
            'gambar'    => $menu['gambar'],
            'harga'     => (int) $menu['harga'],
            'jumlah'    => $jumlah,
            'catatan'   => $isi[$idMenu]['catatan'] ?? '',
            'subtotal'  => $menu['harga'] * $jumlah,
        ];
        $hasil['jumlah_item'] += $jumlah;
        $hasil['total']       += $menu['harga'] * $jumlah;
    }

    return $hasil;
}

// Simpan isi keranjang sebagai pesanan baru (status awal: menunggu).
function buat_pesanan(PDO $pdo, $penggunaId)
{
    $keranjang = keranjang_detail($pdo);

    // 1. Cek terlebih dahulu apakah ada menu yang baru saja dimatikan admin
    if (!empty($keranjang['item_habis'])) {
        $daftarHabis = implode(', ', $keranjang['item_habis']);
        throw new RuntimeException("Maaf, menu {$daftarHabis} sudah habis dan telah dihapus dari keranjang.");
    }

    // 2. Baru cek jika keranjang memang kosong dari awal
    if (!$keranjang['item']) {
        throw new RuntimeException('Keranjang masih kosong.');
    }

    $jamAmbil = $_SESSION['jam_ambil'] ?? '';

    $slotTersedia = slot_jam_tersedia();
    if (!$slotTersedia) {
        throw new RuntimeException('Maaf, kantin sudah tidak menerima pesanan untuk hari ini (jam ambil terakhir 14.00).');
    }
    if (!in_array($jamAmbil, $slotTersedia, true)) {
        throw new RuntimeException('Jam ambil yang dipilih sudah lewat. Silakan pilih jam ambil lain.');
    }

    // Transaksi: pesanan dan semua itemnya tersimpan semua, atau tidak sama sekali.
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO pesanan (kode, users_id, jam_ambil, total) VALUES (?, ?, ?, ?)
             ON CONFLICT (kode) DO NOTHING RETURNING id_pesanan'
        );

        for ($percobaan = 0;; $percobaan++) {
            $kode = 'P' . random_int(100000, 999999);
            $stmt->execute([$kode, $penggunaId, $jamAmbil, $keranjang['total']]);
            $pesananId = $stmt->fetchColumn();

            if ($pesananId !== false) {
                break;
            }
            if ($percobaan >= 5) {
                throw new RuntimeException('Gagal membuat kode pesanan.');
            }
        }

        $baris = $pdo->prepare(
            'INSERT INTO item_pesanan (id_pesanan, id_menu, jumlah, harga, catatan) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($keranjang['item'] as $item) {
            $catatan = trim($item['catatan']);
            // Diperbaiki ke $item['id_menu']
            $baris->execute([$pesananId, $item['id_menu'], $item['jumlah'], $item['harga'], $catatan === '' ? null : $catatan]);
        }

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        // Jika error berasal dari RAISE EXCEPTION trigger PostgreSQL (SQLSTATE P0001)
        if ($e->getCode() === 'P0001') {
            // Ambil pesan bersih setelah "ERROR: "
            $pesan = preg_replace('/^.*ERROR:\s*/s', '', $e->getMessage());
            throw new RuntimeException(trim(explode("\n", $pesan)[0]));
        }
        throw $e;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    keranjang_kosongkan();

    return [
        'id_pesanan' => (int) $pesananId,
        'id'         => (int) $pesananId, 
        'kode'       => $kode
    ];
}