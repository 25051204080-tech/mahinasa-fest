<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$event_id = (int) $_GET['id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM events WHERE id = ? AND status = 'published'"
);

mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($result);

if (!$event) {
    die("Event tidak ditemukan.");
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM ticket_types WHERE event_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);

$tickets = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($event['title']) ?> - Mahinasa Fest
    </title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
    <h2>MAHINASA FEST</h2>

    <nav>
        <a href="index.php">Home</a>
        <a href="index.php#events">Events</a>

        <?php if (isLoggedIn()): ?>
            <a href="<?= $_SESSION['role'] === 'admin'
                ? 'admin/index.php'
                : 'user/dashboard.php' ?>">
                Dashboard
            </a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>

<section class="event-detail">

    <div class="event-detail-content">

        <div class="event-information">

            <span class="event-label">SPECIAL EVENT</span>

            <h1><?= htmlspecialchars($event['title']) ?></h1>

            <p class="event-description">
                <?= nl2br(htmlspecialchars($event['description'])) ?>
            </p>

            <div class="event-meta">

                <div>
                    <strong>Tanggal</strong>
                    <p>
                        <?= date('d F Y', strtotime($event['event_date'])) ?>
                    </p>
                </div>

                <div>
                    <strong>Waktu</strong>
                    <p>
                        <?= $event['start_time']
                            ? date('H:i', strtotime($event['start_time']))
                            : '-' ?>
                        -
                        <?= $event['end_time']
                            ? date('H:i', strtotime($event['end_time']))
                            : '-' ?>
                    </p>
                </div>

                <div>
                    <strong>Lokasi</strong>
                    <p><?= htmlspecialchars($event['location']) ?></p>
                </div>

            </div>

        </div>

    </div>

</section>

<section class="ticket-section">

    <h2>Pilih Tiketmu</h2>

    <p class="ticket-subtitle">
        Pilih kategori tiket sesuai pengalaman yang kamu inginkan.
    </p>

    <div class="ticket-container">

        <?php if (mysqli_num_rows($tickets) > 0): ?>

            <?php while ($ticket = mysqli_fetch_assoc($tickets)): ?>

                <?php
                    $remaining = max(0, $ticket['quota'] - $ticket['sold']);
                ?>

                <div class="ticket-card">

                    <h3>
                        <?= htmlspecialchars($ticket['ticket_name']) ?>
                    </h3>

                    <h2>
                        Rp <?= number_format($ticket['price'], 0, ',', '.') ?>
                    </h2>

                    <p>
                        <?= htmlspecialchars($ticket['description'] ?? '') ?>
                    </p>

                    <p class="ticket-quota">
                        Sisa tiket: <?= $remaining ?>
                    </p>

                    <?php if ($remaining > 0): ?>

                        <?php if (isLoggedIn() && $_SESSION['role'] === 'user'): ?>
                            <a class="ticket-button"
                               href="booking.php?ticket_id=<?= (int)$ticket['id'] ?>">
                                Pesan Sekarang
                            </a>
                        <?php elseif (!isLoggedIn()): ?>
                            <a class="ticket-button"
                               href="login.php">
                                Login untuk Memesan
                            </a>
                        <?php else: ?>
                            <p>Admin tidak dapat memesan tiket.</p>
                        <?php endif; ?>

                    <?php else: ?>

                        <button disabled class="sold-out">
                            HABIS TERJUAL
                        </button>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>Belum ada kategori tiket tersedia.</p>

        <?php endif; ?>

    </div>

</section>

<footer>
    <p>&copy; <?= date('Y') ?> Mahinasa Fest. All Rights Reserved.</p>
</footer>

</body>
</html>
