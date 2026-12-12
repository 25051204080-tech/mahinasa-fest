<?php

require_once '../config/database.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../register.php");
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (
    $name === '' ||
    $email === '' ||
    $password === '' ||
    $confirm_password === ''
) {
    die("Semua data wajib diisi.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Format email tidak valid.");
}

if (strlen($password) < 8) {
    die("Password minimal 8 karakter.");
}

if ($password !== $confirm_password) {
    die("Konfirmasi password tidak cocok.");
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM users WHERE email = ?"
);

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    die("Email sudah terdaftar.");
}

$hashed_password = password_hash(
    $password,
    PASSWORD_DEFAULT
);
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users (name, email, password, phone, role)
     VALUES (?, ?, ?, ?, 'user')"
);

mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $name,
    $email,
    $hashed_password,
    $phone
);

if (mysqli_stmt_execute($stmt)) {
    header("Location: ../login.php?registered=success");
    exit;
}

die("Registrasi gagal. Silakan coba lagi.");

?>
