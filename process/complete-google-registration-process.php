<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$pending = $_SESSION['google_pending_registration'] ?? null;
$csrf = $_POST['csrf_token'] ?? '';
$expectedCsrf = $_SESSION['google_registration_csrf'] ?? '';

if (
    !$pending ||
    !$csrf ||
    !$expectedCsrf ||
    !hash_equals($expectedCsrf, $csrf)
) {
    header('Location: ../register.php?error=google');
    exit;
}

$name = trim($pending['name'] ?? '');
$email = strtolower(trim($pending['email'] ?? ''));
$googleId = $pending['google_id'] ?? '';

$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (
    !$name ||
    !$email ||
    !$googleId ||
    !$phone ||
    !$password ||
    !$confirmPassword
) {
    header('Location: ../complete-google-registration.php?error=empty');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../register.php?error=google');
    exit;
}

if (strlen($password) < 8) {
    header('Location: ../complete-google-registration.php?error=password');
    exit;
}

if ($password !== $confirmPassword) {
    header('Location: ../complete-google-registration.php?error=confirm');
    exit;
}

if (strlen($phone) > 20) {
    header('Location: ../complete-google-registration.php?error=phone');
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$transactionStarted = false;

try {
    mysqli_begin_transaction($conn);
    $transactionStarted = true;

    // Pastikan email dan Google ID belum digunakan.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM users
         WHERE email = ? OR google_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "ss", $email, $googleId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $existingUser = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($existingUser) {
        throw new Exception('Akun sudah terdaftar.');
    }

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
        throw new Exception('Gagal menyimpan akun.');
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    $transactionStarted = false;

    // Hapus data registrasi sementara.
    unset(
        $_SESSION['google_pending_registration'],
        $_SESSION['google_registration_csrf'],
        $_SESSION['google_oauth_action']
    );

    // Pengguna harus login secara manual.
    header('Location: ../login.php?registered=1');
    exit;

} catch (Throwable $e) {
    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log('GOOGLE REGISTRATION ERROR: ' . $e->getMessage());

    header('Location: ../register.php?error=google');
    exit;
}
