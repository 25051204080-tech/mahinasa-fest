<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset(
    $_SESSION['google_pending_registration'],
    $_SESSION['google_registration_csrf'],
    $_SESSION['google_oauth_state'],
    $_SESSION['google_oauth_action']
);

header('Location: ../register.php');
exit;
