<?php
// Muat variabel dari berkas .env lokal bila tersedia (tidak menimpa Environment Variables hosting)
$envFile = dirname(__DIR__) . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) {
            continue;
        }
        [$kunci, $nilai] = explode('=', $baris, 2);
        $kunci = trim($kunci);
        $nilai = trim($nilai, " \t\n\r\0\x0B\"'");
        if ($kunci !== '' && getenv($kunci) === false) {
            putenv("$kunci=$nilai");
        }
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '5432';
$name = getenv('DB_NAME') ?: 'kantin_jti';
$user = getenv('DB_USER') ?: 'postgres';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$ssl  = getenv('DB_SSLMODE') ?: 'prefer';

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$name;sslmode=$ssl",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log('Koneksi DB gagal: ' . $e->getMessage());
    http_response_code(500);
    exit('Layanan sedang bermasalah. Coba beberapa saat lagi.');
}
