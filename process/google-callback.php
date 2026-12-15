
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/google.php';

function googleLoginError($message = 'Google login gagal.') {
    unset($_SESSION['google_oauth_state']);
    header('Location: ../login.php?error=google');
    exit;
}

$transactionStarted = false;

try {
    // Validasi respons OAuth
    if (isset($_GET['error'])) {
        throw new Exception('Autentikasi Google dibatalkan.');
    }

    $state = $_GET['state'] ?? '';
    $expectedState = $_SESSION['google_oauth_state'] ?? '';

    if (
        !$state ||
        !$expectedState ||
        !hash_equals($expectedState, $state)
    ) {
        throw new Exception('OAuth state tidak valid.');
    }

    unset($_SESSION['google_oauth_state']);

    $code = $_GET['code'] ?? '';

    if (!$code) {
        throw new Exception('Kode autentikasi tidak ditemukan.');
    }

    // Hubungkan ke Google OAuth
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

    // 1. Cari akun berdasarkan Google ID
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

    // 2. Jika belum ditemukan, cari berdasarkan email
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

        // Google Login hanya untuk pengunjung
        if ($user['role'] !== 'user') {
            throw new Exception('Akun bukan akun pengunjung.');
        }

        // Pastikan Google ID tidak terhubung ke akun lain
        if (
            !empty($user['google_id']) &&
            $user['google_id'] !== $googleId
        ) {
            throw new Exception('Akun Google tidak cocok.');
        }

        // 3. Hubungkan akun lama dengan Google
        if (empty($user['google_id'])) {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET google_id = ?
                 WHERE id = ?
                 AND google_id IS NULL"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $googleId,
                $user['id']
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Gagal menghubungkan akun Google.');
            }

            mysqli_stmt_close($stmt);

            $user['google_id'] = $googleId;
        }

    } else {

        // 4. Buat akun baru jika email belum terdaftar
        $randomPassword = bin2hex(random_bytes(32));

        $hashedPassword = password_hash(
            $randomPassword,
            PASSWORD_DEFAULT
        );

        $phone = '';

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users
             (name, email, password, phone, role, google_id)
             VALUES (?, ?, ?, ?, 'user', ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssss",
            $name,
            $email,
            $hashedPassword,
            $phone,
            $googleId
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Gagal membuat akun pengguna.');
        }

        $userId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $user = [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'user',
            'google_id' => $googleId
        ];
    }

    mysqli_commit($conn);
    $transactionStarted = false;

    // Buat sesi login
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = 'user';

    header('Location: ../user/dashboard.php');
    exit;

} catch (Throwable $e) {

    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log(
        'MAHINASA GOOGLE LOGIN ERROR: ' . $e->getMessage()
    );

    googleLoginError();
}
