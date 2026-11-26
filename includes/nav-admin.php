<?php
// Navigasi bawah admin: tiga menu berlabel (Notifikasi, Menu, Riwayat).
// Halaman mengisi $aktif dengan 'pesanan', 'menu', atau 'riwayat'.
$aktif = $aktif ?? 'pesanan';
?>
    <nav class="nav-admin" aria-label="Navigasi admin">
        <a href="<?= e(url('admin/pesanan.php')) ?>" class="<?= $aktif === 'pesanan' ? 'aktif' : '' ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15z"/><path d="M10 21h4"/><circle class="titik" cx="18" cy="5" r="2.6"/></svg>
            <span>Notifikasi</span>
        </a>
        <a href="<?= e(url('admin/menu.php')) ?>" class="<?= $aktif === 'menu' ? 'aktif' : '' ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect class="isi" x="1.5" y="6.5" width="21" height="11" rx="5.5"/><circle class="knob" cx="16.5" cy="12" r="3.2"/></svg>
            <span>Menu</span>
        </a>
        <a href="<?= e(url('admin/riwayat.php')) ?>" class="<?= $aktif === 'riwayat' ? 'aktif' : '' ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1"/><path d="M3 3.5v5h5"/><path d="M12 7.5V12l3 2"/></svg>
            <span>Riwayat</span>
        </a>
    </nav>