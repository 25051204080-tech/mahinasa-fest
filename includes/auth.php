<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();

    if ($_SESSION['role'] !== 'admin') {
        header("Location: ../user/dashboard.php");
        exit;
    }
}

function requireUser() {
    requireLogin();

    if ($_SESSION['role'] !== 'user') {
        header("Location: ../admin/index.php");
        exit;
    }
}
