<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

// Admin yang sudah login langsung ke halaman admin
if ((pengguna_admin()['role'] ?? '') === 'admin') {
    alihkan('admin/pesanan.php');
}

$error    = '';
$username = '';
$noHp     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $noHp     = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';

    // No. HP dibandingkan hanya angkanya, jadi spasi dan tanda "-" diabaikan
    $hpAngka = preg_replace('/\D/', '', $noHp);

    // Username ATAU email, No. HP, dan role harus cocok pada akun yang sama
    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE (username = ? OR email = ?) AND no_hp = ? AND role = 'admin'"
    );
    $stmt->execute([$username, $username, $hpAngka]);
    $admin = $stmt->fetch();

    if (csrf_valid() && $admin && password_verify($password, $admin['password'])) {
        masukkan_session($admin);
        alihkan('admin/pesanan.php');
    }

    $error = 'Username/email, No. HP, atau password salah.';
}

// Pesan sukses (mis. setelah reset password), tampil sekali saja
$sukses = $_SESSION['pesan_sukses'] ?? '';
unset($_SESSION['pesan_sukses']);

$judul        = 'Login Admin';
$kelasHalaman = 'halaman-login-admin';
$polos        = true;
$skrip        = ['lihat-password.js'];
require __DIR__ . '/../includes/header.php';
?>

        <h1 class="judul-auth">Selamat Datang di Halaman<br>Admin Kantin JTI</h1>

        <?php if ($sukses): ?>
            <div class="pesan-sukses" role="status"><?= e($sukses) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="pesan-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">

            <div class="field">
                <label for="username">Username/Email</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="contoh: Carmenita" required>
            </div>

            <div class="field">
                <label for="no_hp">No. HP</label>
                <input type="tel" id="no_hp" name="no_hp" value="<?= e($noHp) ?>" placeholder="contoh: 0898867****" inputmode="numeric" required>
            </div>

            <?php input_password('password', 'Password', 'contoh: Carmen****'); ?>

            <p class="lupa-password"><a href="<?= e(url('auth/lupa-password.php?asal=admin')) ?>">Lupa Password?</a></p>

            <div class="aksi-auth">
                <button type="submit" class="tombol">LOGIN</button>
            </div>
        </form>

<?php require __DIR__ . '/../includes/footer.php'; ?>