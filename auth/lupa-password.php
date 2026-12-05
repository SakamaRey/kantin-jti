<?php
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

$dariAdmin    = (($_GET['asal'] ?? $_POST['asal'] ?? '') === 'admin');
$halamanLogin = $dariAdmin ? 'admin/login.php' : 'auth/login.php';
$peranTarget  = $dariAdmin ? 'admin' : 'pelanggan';

if ($dariAdmin && (pengguna_admin()['role'] ?? '') === 'admin') {
    alihkan('admin/pesanan.php');
}
if (!$dariAdmin && pengguna_saat_ini()) {
    alihkan('pelanggan/profil.php');
}

$errors     = [];
$email      = '';
$username   = '';
$pertanyaan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $baru       = $_POST['password_baru'] ?? '';
    $ulang      = $_POST['ulangi_password'] ?? '';
    $langkah    = $_POST['langkah'] ?? '1';
    $jawaban    = $_POST['jawaban'] ?? '';

    if (!csrf_valid()) {
        $errors[] = 'Sesi form tidak valid, muat ulang halaman.';
    }
    if ($langkah === '2' && strlen($baru) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    }
    if ($langkah === '2' && $baru !== $ulang) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT users_id, security_question, security_answer FROM users WHERE email = ? AND username = ? AND role = ?');
        $stmt->execute([$email, $username, $peranTarget]);
        $akun = $stmt->fetch();
        $id   = $akun['users_id'] ?? null;

        if (!$id) {
            $errors[] = 'Email dan username tidak cocok dengan akun mana pun.';
        } elseif (empty($akun['security_question']) || empty($akun['security_answer'])) { // PERBAIKAN TYPO: security_answer tanpa 's'
            $errors[] = 'Akun ini belum memiliki pertanyaan verifikasi.';
        } elseif ($langkah === '1') {
            $pertanyaan = $akun['security_question'];
        } elseif (!password_verify(normalisasi_jawaban($jawaban), $akun['security_answer'])) {
            $pertanyaan = $akun['security_question'];
            $errors[]   = 'Jawaban pengaman salah.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE users_id = ?');
            $stmt->execute([password_hash($baru, PASSWORD_DEFAULT), $id]);

            $_SESSION['pesan_sukses'] = 'Password berhasil direset. Silakan login.';
            alihkan($halamanLogin);
        }
    }

    // Fallback jika terjadi error validasi di langkah 2 agar form langkah 2 tetap tampil
    if ($langkah === '2' && $pertanyaan === null) {
        $pertanyaan = trim($_POST['pertanyaan'] ?? '');
    }
}

$judul = $dariAdmin ? 'Lupa Password Admin' : 'Lupa Password';
$polos = true;
$skrip = ['lihat-password.js'];
require __DIR__ . '/../includes/header.php';
?>
    <div class="kartu-auth">

        <h1 class="judul-auth"><?= $dariAdmin ? 'Lupa Password Admin' : 'Lupa Password' ?></h1>

        <?php if ($errors): ?>
            <div class="pesan-error" role="alert">
                <ul>
                    <?php foreach ($errors as $pesan): ?>
                        <li><?= e($pesan) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
            <input type="hidden" name="asal" value="<?= $dariAdmin ? 'admin' : 'pelanggan' ?>">
            <input type="hidden" name="langkah" value="<?= $pertanyaan === null ? '1' : '2' ?>">
            <?php if ($pertanyaan !== null): ?>
                <input type="hidden" name="pertanyaan" value="<?= e($pertanyaan) ?>">
            <?php endif; ?>

            <div class="field">
                <label for="email">Email <span class="wajib">*</span></label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="Email saat mendaftar" <?= $pertanyaan !== null ? 'readonly' : 'required' ?>>
            </div>

            <div class="field">
                <label for="username">Username <span class="wajib">*</span></label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="Username akunmu" <?= $pertanyaan !== null ? 'readonly' : 'required' ?>>
            </div>

            <?php if ($pertanyaan !== null): ?>
                <div class="field">
                    <label for="jawaban"><?= e($pertanyaan) ?> <span class="wajib">*</span></label>
                    <input type="text" id="jawaban" name="jawaban" placeholder="Masukkan jawaban" required autofocus>
                </div>

                <?php input_password('password_baru', 'New Password', 'Minimal 6 karakter', true); ?>
                <?php input_password('ulangi_password', 'Confirm Password', 'Ulangi password baru', true); ?>
            <?php endif; ?>

            <div class="aksi-auth">
                <button type="submit" class="tombol"><?= $pertanyaan === null ? 'Lanjut' : 'Reset Password' ?></button>
                <a href="<?= e(url($halamanLogin)) ?>" class="tombol tombol-sekunder">Batal</a>
            </div>
        </form>

    </div>

<?php require __DIR__ . '/../includes/footer.php'; ?>