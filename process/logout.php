<?php

require_once '../includes/auth.php';

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$_SESSION = [];
session_destroy();

header("Location: ../login.php" . ($isAdmin ? "?role=admin" : ""));
exit;