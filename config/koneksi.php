<?php
$host = getenv('DB_HOST') ?: 'aws-1-ap-northeast-1.pooler.supabase.com';
$port = getenv('DB_PORT') ?: '5432';
$name = getenv('DB_NAME') ?: 'postgres';
$user = getenv('DB_USER') ?: 'postgres.hinphrbngnmebunvecit';
$pass = getenv('DB_PASS') ?: 'jJ2PkE2CDRD7mq19';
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