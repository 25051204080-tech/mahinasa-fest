
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/google.php';

function googleLoginError($message = 'google'): void {
    unset(
        $_SESSION['google_oauth_state'],
        $_SESSION['google_oauth_action'],
        $_SESSION['google_pending_registration']
    );

    header('Location: ../login.php?error=' . urlencode($message));
    exit;
}

$transactionStarted = false;

try {
    if (isset($_GET['error'])) {
        throw new Exception('Autentikasi Google dibatalkan.');
    }

    $state = $_GET['state'] ?? '';
    $expectedState = $_SESSION['google_oauth_state'] ?? '';
    $action = $_SESSION['google_oauth_action'] ?? 'login';

    if (
        !$state ||
        !$expectedState ||
        !hash_equals($expectedState, $state)
    ) {
        throw new Exception('OAuth state tidak valid.');
    }

    unset($_SESSION['google_oauth_state']);

    if (!in_array($action, ['login', 'register'], true)) {
        $action = 'login';
    }

    $code = $_GET['code'] ?? '';

    if (!$code) {
        throw new Exception('Kode autentikasi tidak ditemukan.');
    }

    $client = new Google\Client();
    $client->setClientId($config['client_id']);
    $client->setClientSecret($config['client_secret']);
    $client->setRedirectUri($config['redirect_uri']);

    $token = $client->fetchAccessTokenWithAuthCode($code);

    if (isset($token['error'])) {
        throw new Exception('Token Google tidak valid.');
    }

    $client->setAccessToken($token);

    $oauth = new Google\Service\Oauth2($client);
    $googleUser = $oauth->userinfo->get();

    $googleId = $googleUser->id;
    $email = strtolower(trim($googleUser->email));
    $name = trim($googleUser->name);

    if (
        !$googleId ||
        !$email ||
        !$name ||
        !$googleUser->verifiedEmail
    ) {
        throw new Exception('Identitas Google tidak valid.');
    }

    mysqli_begin_transaction($conn);
    $transactionStarted = true;

    // Cari berdasarkan Google ID terlebih dahulu.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, email, role, google_id
         FROM users
         WHERE google_id = ?
         LIMIT 1
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "s", $googleId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Jika belum ditemukan, periksa email.
    if (!$user) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, name, email, role, google_id
             FROM users
             WHERE email = ?
             LIMIT 1
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }

    if ($user) {
        if ($user['role'] !== 'user') {
            throw new Exception('Akun bukan akun pengunjung.');
        }

        if (
            !empty($user['google_id']) &&
            $user['google_id'] !== $googleId
        ) {
            throw new Exception('Akun Google tidak cocok.');
        }

        // Akun lama yang belum terhubung tidak otomatis ditautkan.
        if (empty($user['google_id'])) {
            throw new Exception(
                'Email sudah terdaftar. Silakan login menggunakan password.'
            );
        }

        mysqli_commit($conn);
        $transactionStarted = false;

        unset($_SESSION['google_oauth_action']);

        // Login Google untuk akun yang sudah terdaftar.
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = 'user';

        header('Location: ../user/dashboard.php');
        exit;
    }

    // Akun belum terdaftar: arahkan ke formulir pelengkapan.
    mysqli_commit($conn);
    $transactionStarted = false;

    $_SESSION['google_pending_registration'] = [
        'google_id' => $googleId,
        'email' => $email,
        'name' => $name
    ];

    $_SESSION['google_oauth_action'] = $action;

    header('Location: ../complete-google-registration.php');
    exit;

} catch (Throwable $e) {
    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log('MAHINASA GOOGLE ERROR: ' . $e->getMessage());

    googleLoginError('google');
}
