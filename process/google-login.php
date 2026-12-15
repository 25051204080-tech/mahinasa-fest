<?php
require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/google.php';

$client = new Google\Client();
$client->setClientId($config['client_id']);
$client->setClientSecret($config['client_secret']);
$client->setRedirectUri($config['redirect_uri']);
$client->addScope('openid');
$client->addScope('email');
$client->addScope('profile');
$client->setPrompt('select_account');

$state = bin2hex(random_bytes(32));

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION['google_oauth_state'] = $state;
$client->setState($state);

header('Location: ' . $client->createAuthUrl());
exit;
