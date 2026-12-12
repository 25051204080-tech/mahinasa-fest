<?php
require_once __DIR__ . '/admin-helpers.php';

$pageTitle   = $pageTitle ?? 'Admin';
$activeMenu  = $activeMenu ?? '';
$searchPage  = $searchPage ?? 'orders.php';
$adminName   = $_SESSION['name'] ?? 'Admin';

$waiting = dbOne(
    $conn,
    "SELECT COUNT(*) AS total FROM payments p
     JOIN bookings b ON p.booking_id = b.id
     WHERE p.payment_status = 'pending' AND b.booking_status = 'pending'"
);
$waitingCount = (int) ($waiting['total'] ?? 0);

$menu = [
    'dashboard' => ['index.php',       'Dashboard'],
    'events'    => ['events.php',      'Info Konser'],
    'tickets'   => ['tickets.php',     'Kategori Tiket'],
    'orders'    => ['orders.php',      'Pesanan'],
    'scan'      => ['scan-ticket.php', 'Scan QR'],
    'users'     => ['users.php',       'Pengguna'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - MAHINASA FEST</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oswald:wght@500;600;700&display=swap">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<aside class="sidebar" id="sidebar">
    <a href="index.php" class="brand">
        <img src="../assets/images/logo1.png" alt="">
        <span>MAHINASA<br>FEST</span>
    </a>

    <p class="sidebar-label">Menu Utama</p>

    <nav class="side-menu">
        <?php foreach ($menu as $key => [$url, $label]): ?>
            <a href="<?= $url ?>" class="<?= $activeMenu === $key ? 'active' : '' ?>">
                <i class="icon icon-<?= $key ?>"></i>
                <?= $label ?>
                <?php if ($key === 'orders' && $waitingCount > 0): ?>
                    <b class="count"><?= $waitingCount ?></b>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
            <a href="../process/logout.php" class="logout">
                <i class="icon icon-arrow"></i>
                Logout
            </a>
    </nav>

    <p class="sidebar-foot">
        <strong>Panel Admin MAHINASA FEST</strong>
        &copy; <?= date('Y') ?> Kelompok 6
    </p>
</aside>
<div class="sidebar-backdrop" id="backdrop"></div>

<div class="page">
    <header class="topbar">
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Tampilkan atau sembunyikan menu">
            <i class="icon icon-menu"></i>
        </button>
        <p class="topbar-title"><?= e($pageTitle) ?></p>

        <?php if ($activeMenu === 'users'): ?>
        <form class="topbar-search" action="<?= e($searchPage) ?>" method="GET" role="search">
            <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>"
                   placeholder="Cari nama atau email" aria-label="Pencarian">
            <button type="submit" aria-label="Cari"><i class="icon icon-search"></i></button>
        </form>
        <?php endif; ?>

        <a href="orders.php?status=waiting" class="notif"
           title="<?= $waitingCount ?> pembayaran perlu verifikasi"
           aria-label="<?= $waitingCount ?> pembayaran perlu verifikasi">
            <i class="icon icon-bell"></i>
            <?php if ($waitingCount > 0): ?><span></span><?php endif; ?>
        </a>

        <div class="profile-info">
            <b><?= e(mb_strtoupper(mb_substr($adminName, 0, 1))) ?></b>
            <span><?= e($adminName) ?></span>
        </div>
    </header>

    <div class="breadcrumb">
        <a href="index.php">Admin</a> / <span><?= e($pageTitle) ?></span>
    </div>

    <main class="content">
