<?php
// Bagian atas halaman. Sebelum include, halaman bisa mengisi:
//   $judul      judul tab browser
//   $tampilCari true jika kolom pencarian ingin ditampilkan
//   $polos      true untuk halaman tanpa navigasi (login, daftar)
$judul        = $judul        ?? 'Kantin JTI';
$tampilCari   = $tampilCari   ?? false;
$polos        = $polos        ?? false;
$aktif        = $aktif        ?? 'home';
$admin        = $admin        ?? false;
$kelasHalaman = $kelasHalaman ?? '';
$users        = pengguna_saat_ini();
$akunAdmin    = pengguna_admin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?><?= $admin ? ' (Admin)' : '' ?> | Kantin JTI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Almendra:wght@400;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(aset('css/style.css')) ?>">
</head>
<body>

    <?php if ($admin && !$polos): ?>
    <header class="header-admin">
        <div class="header-admin-isi">
            <div class="brand-admin">
                <span class="badge-admin">ADMIN</span>
                <span class="nama-brand-admin">Kantin JTI Polinema</span>
            </div>
            <a href="<?= e(url('admin/logout.php')) ?>" class="tombol-logout">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><circle cx="12" cy="9.5" r="3"/><path d="M6.5 18c1.2-2.4 3.2-3.5 5.5-3.5s4.3 1.1 5.5 3.5"/></svg>
                LOG OUT
            </a>
        </div>
    </header>
    <?php elseif (!$polos): ?>
    <header class="header">
        <div class="wadah header-isi">
            <a href="<?= e(url('index.php')) ?>" class="logo">
                Kantin JTI
                <span class="sub-logo">Polinema</span>
            </a>

            <nav class="nav-atas" aria-label="Navigasi utama">
                <a href="<?= e(url('index.php')) ?>" class="<?= $aktif === 'home' ? 'aktif' : '' ?>">Home</a>
                <a href="<?= e(url('pelanggan/riwayat.php')) ?>" class="<?= $aktif === 'transaksi' ? 'aktif' : '' ?>">Transaksi</a>
                <a href="<?= e(url('pelanggan/profil.php')) ?>" class="<?= $aktif === 'profil' ? 'aktif' : '' ?>">Profile</a>
            </nav>

            <?php if ($tampilCari): ?>
                <label class="pencarian">
                    <span aria-hidden="true">&#128269;</span>
                    <input type="search" id="cari" placeholder="Cari makanan" aria-label="Cari makanan">
                </label>
            <?php endif; ?>

            <?php if ($users): ?>
                <span class="nama-pengguna"><?= e($users['username']) ?></span>
                <a href="<?= e(url('auth/logout.php')) ?>" class="tombol-pil">Logout</a>
            <?php else: ?>
                <a href="<?= e(url('auth/login.php')) ?>" class="tombol-pil">Login</a>
            <?php endif; ?>
        </div>
    </header>
    <?php endif; ?>

    <main class="wadah <?= $polos ? 'tengah' : '' ?> <?= e($kelasHalaman) ?>">