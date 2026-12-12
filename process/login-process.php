<?php

require_once '../config/database.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$requested_role = $_POST['login_role'] ?? 'user';

if ($email === '' || $password === '') {
    header("Location: ../login.php?error=empty");
    exit;
}

if (!in_array($requested_role, ['admin', 'user'], true)) {
    header("Location: ../login.php?error=role");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, email, password, role
     FROM users
     WHERE email = ?"
);

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user || !password_verify($password, $user['password'])) {
    header("Location: ../login.php?role=" . urlencode($requested_role) . "&error=invalid");
    exit;
}

if ($user['role'] !== $requested_role) {
    header("Location: ../login.php?role=" . urlencode($requested_role) . "&error=role");
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];

if ($user['role'] === 'admin') {
    header("Location: ../admin/index.php");
} else {
    header("Location: ../user/dashboard.php");
}

exit;

?>
