<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

requireUser();

if (
    !isset($_GET['ticket_id']) ||
    !filter_var($_GET['ticket_id'], FILTER_VALIDATE_INT)
) {
    header("Location: user/dashboard.php");
    exit;
}

$ticket_id = (int) $_GET['ticket_id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT t.*, e.title, e.event_date, e.location
     FROM ticket_types t
     JOIN events e ON t.event_id = e.id
     WHERE t.id = ? AND e.status = 'published'"
);

mysqli_stmt_bind_param($stmt, "i", $ticket_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$ticket = mysqli_fetch_assoc($result);

if (!$ticket) {
    die("Kategori tiket tidak ditemukan.");
}

$remaining = max(
    0,
    (int) $ticket['quota'] - (int) $ticket['sold']
);

$page_title = 'Pesan Tiket - MAHINASA FEST';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($page_title) ?></title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="user-dashboard booking-page">

<header class="navbar">
    <a href="user/dashboard.php" class="logo">
        <img src="assets/images/logo1.png" alt="MAHINASA FEST">
    </a>

    <nav class="nav-menu">
        <a href="user/dashboard.php#about">About</a>
        <a href="user/dashboard.php#lineup">Line Up</a>
        <a href="user/dashboard.php#denah">Denah</a>
        <a href="user/dashboard.php#tickets">Pesan Tiket</a>
        <a href="user/profile.php">Profile</a>
        <a href="/mahinasa-fest/process/logout.php" class="logout-btn">
            Logout
        </a>
    </nav>
</header>
<section class="booking-section">

    <div class="booking-box">

        <div class="booking-heading">
            <span class="booking-label">MAHINASA FEST</span>
            <h1>Pesan Tiket</h1>
        </div>

        <div class="booking-info">

            <h3><?= htmlspecialchars($ticket['title']) ?></h3>

            <p>
                <?= htmlspecialchars($ticket['ticket_name']) ?>
            </p>

            <p>
                Tanggal:
                <?= date('d F Y', strtotime($ticket['event_date'])) ?>
            </p>

            <p>
                Lokasi:
                <?= htmlspecialchars($ticket['location']) ?>
            </p>

            <h2>
                Rp <?= number_format($ticket['price'], 0, ',', '.') ?>
            </h2>

            <p>Sisa tiket: <?= $remaining ?></p>

        </div>

        <?php if ($remaining > 0): ?>

            
<form action="/mahinasa-fest/process/booking-process.php" method="POST">

    <input
        type="hidden"
        name="ticket_id"
        value="<?= (int) $ticket['id'] ?>"
    >

    <label for="quantity">Jumlah Tiket</label>

    <input
        type="number"
        name="quantity"
        id="quantity"
        min="1"
        max="<?= $remaining ?>"
        value="1"
        required
    >

    <label>Total Pembayaran</label>

    <h2 id="total-price">
        Rp <?= number_format($ticket['price'], 0, ',', '.') ?>
    </h2>

    <button type="submit">
        KONFIRMASI PEMESANAN
    </button>

</form>


        <?php else: ?>

            <p class="error">Maaf, tiket sudah habis.</p>

        <?php endif; ?>

        <a href="user/dashboard.php#tickets" class="booking-back">
            <br>← Kembali ke Dashboard
        </a>

    </div>

</section>

<script>
const price = <?= (float) $ticket['price'] ?>;
const maxQuota = <?= (int) $remaining ?>;

const quantityInput = document.getElementById('quantity');
const totalPrice = document.getElementById('total-price');

if (quantityInput && totalPrice) {

    function updateTotal() {
        let quantity = parseInt(quantityInput.value) || 1;

        if (quantity < 1) {
            quantity = 1;
        }

        if (quantity > maxQuota) {
            quantity = maxQuota;
        }

        quantityInput.value = quantity;

        const total = price * quantity;

        totalPrice.textContent =
            'Rp ' + total.toLocaleString('id-ID');
    }

    quantityInput.addEventListener('input', updateTotal);
    quantityInput.addEventListener('change', updateTotal);
}
</script>

</body>
</html>
