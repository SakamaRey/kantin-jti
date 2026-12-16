<?php
// Fungsi kecil yang dipakai di banyak halaman.

// Session harus dimulai sebelum ada output apa pun ke browser.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Semua jam di aplikasi memakai Waktu Indonesia Barat.
date_default_timezone_set('Asia/Jakarta');

// Batas toleransi (menit) setelah jam ambil sebelum pesanan dianggap hangus.
const BATAS_TELAT_AMBIL_MENIT = 30;

// Batalkan otomatis pesanan yang sudah lewat jam ambil + toleransi
function kadaluarsakan_pesanan(PDO $pdo)
{
    $stmt = $pdo->prepare(
        "UPDATE pesanan
         SET status = 'dibatalkan'
         WHERE status IN ('menunggu', 'diterima')
           AND (DATE(create_pesanan) + jam_ambil) < CAST(? AS timestamp)"
    );
    $stmt->execute([date('Y-m-d H:i:s', time() - BATAS_TELAT_AMBIL_MENIT * 60)]);
}

// Cegah kode HTML/JS dari data masuk ke halaman (keamanan XSS).
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// 15000 -> "Rp 15.000"
function rupiah($angka)
{
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

// 70000 -> "Rp. 70.000,-" (format resmi untuk subtotal)
function rupiah_formal($angka)
{
    return 'Rp. ' . number_format((int) $angka, 0, ',', '.') . ',-';
}

// Kolom password dengan tombol mata (tampil/sembunyi). JS-nya: assets/js/lihat-password.js
function input_password($id, $label, $placeholder, $wajib = false)
{
    ?>
    <div class="field">
        <label for="<?= e($id) ?>"><?= e($label) ?><?php if ($wajib): ?> <span class="wajib">*</span><?php endif; ?></label>
        <div class="kolom-password">
            <input type="password" id="<?= e($id) ?>" name="<?= e($id) ?>" placeholder="<?= e($placeholder) ?>" required>
            <button type="button" class="lihat-password" data-target="<?= e($id) ?>" aria-label="Tampilkan password">
                <!-- mata tertutup (password tersembunyi) -->
                <svg class="mata-tutup" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10c4 5 14 5 18 0"/><path d="M6 14l-2 3M12 15.5V19M18 14l2 3"/></svg>
                <!-- mata terbuka (password terlihat) -->
                <svg class="mata-buka" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        </div>
    </div>
    <?php
}

// ---------- Alamat (URL) ----------
// Halaman ada di folder berbeda (index.php di depan, login.php di auth/),
// jadi alamat file CSS, gambar, dan link harus dihitung dari folder proyek.

// Bagian alamat sebelum folder proyek. Server php -S dari folder proyek: "" (kosong).
// XAMPP/Laragon di htdocs/kantin-jti: "/kantin-jti".
function base_url()
{
    static $base = null;
    if ($base === null) {
        $akarWeb    = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT']));
        $akarProyek = str_replace('\\', '/', dirname(__DIR__));
        $base       = rtrim(substr($akarProyek, strlen($akarWeb)), '/');
    }
    return $base;
}

// url('auth/login.php') -> "/auth/login.php"
function url($path = '')
{
    return base_url() . '/' . ltrim($path, '/');
}

// aset('css/style.css') -> "/assets/css/style.css"
function aset($path)
{
    return url('assets/' . ltrim($path, '/'));
}

// Alamat foto menu: mendukung file statis di assets/images/ maupun foto tersimpan di database.
function url_foto_menu($gambar, $idMenu = 0)
{
    $gambar = (string) $gambar;
    if (strpos($gambar, 'db:') === 0) {
        $bagian = explode(':', $gambar, 3);
        $id     = (int) ($bagian[1] ?? $idMenu);
        $versi  = $bagian[2] ?? '';
        return url('menu-foto.php?id=' . $id . ($versi !== '' ? '&v=' . rawurlencode($versi) : ''));
    }
    if (strpos($gambar, 'data:') === 0) {
        if ((int) $idMenu > 0) {
            return url('menu-foto.php?id=' . (int) $idMenu . '&v=' . substr(md5($gambar), 0, 12));
        }
        return $gambar;
    }
    return aset('images/' . $gambar);
}

// Pindah halaman lalu hentikan script.
function alihkan($path)
{
    header('Location: ' . url($path));
    exit;
}

// ---------- Login ----------

// Data pengguna yang sedang login (id, username, peran), atau null.
function pengguna_saat_ini()
{
    return $_SESSION['users'] ?? null;
}

// Pasang di halaman yang hanya boleh dibuka setelah login.
function wajib_login()
{
    if (pengguna_saat_ini() === null) {
        alihkan('auth/login.php');
    }
}

// Token rahasia di setiap form agar form tidak bisa dikirim dari situs lain (CSRF).
function token_csrf()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid()
{
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', (string) $_POST['csrf']);
}

// Simpan pengguna ke session (dipakai setelah login / daftar).
function masukkan_session($users)
{
    session_regenerate_id(true); // ganti ID session agar tidak bisa dibajak
    $data = [
        'users_id' => (int) $users['users_id'],
        'username' => $users['username'],
        'role'     => $users['role'],
    ];
    // Admin dan pelanggan punya tempat sendiri-sendiri di session
    $kunci = $users['role'] === 'admin' ? 'admin' : 'users';
    $_SESSION[$kunci] = $data;
}

// Fungsi keranjang belanja
require_once __DIR__ . '/keranjang.php';

// 10000 -> "Rp. 10.000" (dipakai di daftar riwayat)
function rupiah_titik($angka)
{
    return 'Rp. ' . number_format((int) $angka, 0, ',', '.');
}

// "2026-08-12 11:00:00" -> "12 Aug 2026"
function tanggal_pendek($waktu)
{
    return date('d M Y', strtotime($waktu));
}

// function pertanyaan untuk users
function normalisasi_jawaban($teks) {
    return mb_strtolower(trim((string) $teks), 'UTF-8');
}

// Pasang di halaman admin: hanya akun dengan role 'admin' yang boleh masuk.
function wajib_admin()
{
    $users = pengguna_saat_ini();
    if ((pengguna_admin()['role'] ?? '') !== 'admin') {
        alihkan('admin/login.php');
    }
}

function pengguna_admin()
{
    return $_SESSION['admin'] ?? null;
}

// Hitung rentang tanggal dan label periode laporan (harian | mingguan | bulanan).
function hitung_periode_laporan($periode, $tanggal)
{
    date_default_timezone_set('Asia/Jakarta');

    $periode = (string) $periode;
    if (!in_array($periode, ['harian', 'mingguan', 'bulanan'], true)) {
        $periode = 'harian';
    }

    $tanggal = (string) $tanggal;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $tanggal = '';
    } else {
        $cek = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if (!$cek || $cek->format('Y-m-d') !== $tanggal) {
            $tanggal = '';
        }
    }

    $namaBulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    if ($periode === 'mingguan') {
        $acuan  = new DateTimeImmutable($tanggal !== '' ? $tanggal : date('Y-m-d'));
        $hariKe = (int) $acuan->format('N'); // 1 (Senin) .. 7 (Minggu)
        $awal   = $acuan->modify('-' . ($hariKe - 1) . ' days');
        $akhir  = $awal->modify('+6 days');
        $tglAwal  = $awal->format('Y-m-d');
        $tglAkhir = $akhir->format('Y-m-d');

        return [
            'periode'  => 'mingguan',
            'tanggal'  => $acuan->format('Y-m-d'),
            'awal'     => $tglAwal,
            'akhir'    => $tglAkhir,
            'aktif'    => true,
            'judul'    => 'Mingguan',
            'label'    => 'Mingguan (' . tanggal_pendek($tglAwal) . ' s.d. ' . tanggal_pendek($tglAkhir) . ')',
        ];
    }

    if ($periode === 'bulanan') {
        $acuan    = new DateTimeImmutable($tanggal !== '' ? $tanggal : date('Y-m-d'));
        $tglAwal  = $acuan->modify('first day of this month')->format('Y-m-d');
        $tglAkhir = $acuan->modify('last day of this month')->format('Y-m-d');
        $bulan    = $namaBulan[(int) $acuan->format('n')] . ' ' . $acuan->format('Y');

        return [
            'periode'  => 'bulanan',
            'tanggal'  => $acuan->format('Y-m-d'),
            'awal'     => $tglAwal,
            'akhir'    => $tglAkhir,
            'aktif'    => true,
            'judul'    => 'Bulanan',
            'label'    => 'Bulanan (' . $bulan . ')',
        ];
    }

    if ($tanggal !== '') {
        return [
            'periode'  => 'harian',
            'tanggal'  => $tanggal,
            'awal'     => $tanggal,
            'akhir'    => $tanggal,
            'aktif'    => true,
            'judul'    => 'Harian',
            'label'    => 'Harian (' . tanggal_pendek($tanggal) . ')',
        ];
    }

    return [
        'periode'  => 'harian',
        'tanggal'  => '',
        'awal'     => null,
        'akhir'    => null,
        'aktif'    => false,
        'judul'    => '',
        'label'    => 'Semua Periode',
    ];
}