<?php

$clientId = getenv('GOOGLE_CLIENT_ID') ?: '';
$clientSecret = getenv('GOOGLE_CLIENT_SECRET') ?: '';

if ((!$clientId || !$clientSecret) && file_exists(__DIR__ . '/../.env')) {
    $env = parse_ini_file(__DIR__ . '/../.env');

    if ($env !== false) {
        $clientId = $clientId ?: ($env['GOOGLE_CLIENT_ID'] ?? '');
        $clientSecret = $clientSecret ?: ($env['GOOGLE_CLIENT_SECRET'] ?? '');
    }
}

return [
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => getenv('GOOGLE_REDIRECT_URI')
        ?: 'http://localhost/mahinasa-fest/process/google-callback.php',
];