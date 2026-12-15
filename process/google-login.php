<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/google.php';

// Tentukan tujuan: login atau register
$action = $_GET['action'] ?? 'login';

if (!in_array($action, ['login', 'register'], true)) {
    $action = 'login';
}

$client = new Google\Client();
$client->setClientId($config['client_id']);
$client->setClientSecret($config['client_secret']);
$client->setRedirectUri($config['redirect_uri']);

$client->addScope('openid');
$client->addScope('email');
$client->addScope('profile');
$client->setPrompt('select_account');

$state = bin2hex(random_bytes(32));

$_SESSION['google_oauth_state'] = $state;
$_SESSION['google_oauth_action'] = $action;

$client->setState($state);

header('Location: ' . $client->createAuthUrl());
exit;
