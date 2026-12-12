<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = $page_title ?? 'MAHINASA FEST';
$base_path = $base_path ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="<?= $base_path ?>assets/css/style.css">
</head>
<body>

<header>
    <h2>MAHINASA FEST</h2>

    <nav>
        <a href="<?= $base_path ?>index.php">Home</a>

        <?php if (isset($_SESSION['user_id'])): ?>

            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="<?= $base_path ?>admin/index.php">Dashboard</a>
                <a href="<?= $base_path ?>admin/events.php">Events</a>
                <a href="<?= $base_path ?>admin/tickets.php">Tickets</a>
                <a href="<?= $base_path ?>admin/orders.php">Orders</a>
                <a href="<?= $base_path ?>admin/users.php">Users</a>
            <?php else: ?>
                <a href="<?= $base_path ?>user/dashboard.php">Dashboard</a>
                <a href="<?= $base_path ?>user/my-tickets.php">My Tickets</a>
                <a href="<?= $base_path ?>user/profile.php">Profile</a>
            <?php endif; ?>

            <a href="<?= $base_path ?>process/logout.php">Logout</a>

        <?php else: ?>
            <a href="<?= $base_path ?>login.php">Login</a>
            <a href="<?= $base_path ?>register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
