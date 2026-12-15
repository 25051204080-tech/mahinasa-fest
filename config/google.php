<?php

$clientId = getenv('GOOGLE_CLIENT_ID');
$clientSecret = getenv('GOOGLE_CLIENT_SECRET');

// Membaca .env khusus untuk Laragon jika environment belum tersedia.
if (!$clientId && file_exists(__DIR__ . '/../.env')) {
    $env = parse_ini_file(__DIR__ . '/../.env');

    $clientId = $env['GOOGLE_CLIENT_ID'] ?? '';
    $clientSecret = $env['GOOGLE_CLIENT_SECRET'] ?? '';
}

return [
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => 'http://localhost/mahinasa-fest/process/google-callback.php',
];
