<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireUser();

$user_id = (int) $_SESSION['user_id'];

$query = "
    SELECT
        t.id AS ticket_id,
        t.ticket_code,
        t.ticket_status,
        t.quantity,

        b.id AS booking_id,
        b.booking_code,
        b.booking_status,
        b.booking_date,

        e.title AS event_title,
        e.location,
        e.event_date,
        e.start_time,
        e.end_time,

        tt.ticket_name,
        tt.price,

        p.payment_status,
        p.payment_proof,
        p.payment_method

    FROM tickets t
    JOIN bookings b ON t.booking_id = b.id
    JOIN events e ON b.event_id = e.id
    JOIN ticket_types tt ON t.ticket_type_id = tt.id
    LEFT JOIN payments p ON p.booking_id = b.id

    WHERE b.user_id = ?

    ORDER BY b.booking_date DESC, t.id DESC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


function formatTanggalTiket($date) {
    if (!$date) {
        return '-';
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    $timestamp = strtotime($date);

    return date('d', $timestamp) . ' ' .
        $bulan[(int) date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
}

function rupiahTiket($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tickets - MAHINASA FEST</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="my-tickets-page">


<header class="navbar my-tickets-navbar">
    <button
        type="button"
        class="user-menu-toggle"
        id="ticketsMenuToggle"
        aria-label="Buka menu"
        aria-expanded="false"
    >
        <span></span>
        <span></span>
        <span></span>
    </button>

    <a href="dashboard.php" class="logo">
        <img src="../assets/images/logo1.png" alt="MAHINASA FEST">
    </a>

    <nav class="nav-menu" id="ticketsNavMenu">
        <a href="dashboard.php#about">About</a>
        <a href="dashboard.php#lineup">Line Up</a>
        <a href="dashboard.php#denah">Denah</a>
        <a href="dashboard.php#tickets">Pesan Tiket</a>
        <a href="profile.php">Profile</a>
        <a href="../process/logout.php" class="logout-btn">Logout</a>
    </nav>
</header>

<div
    class="user-menu-overlay"
    id="ticketsMenuOverlay"
></div>

<section class="ticket-header">
    <span>MY ACCOUNT</span>
    <h1>My Tickets</h1>
    <p>
        Kelola pesanan dan lihat tiket MAHINASA FEST milikmu.
    </p>
</section>
<main class="ticket-container">

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php while ($ticket = mysqli_fetch_assoc($result)): ?>

            <?php
                $bookingStatus = $ticket['booking_status'];
                $ticketStatus = $ticket['ticket_status'];
                $paymentStatus = $ticket['payment_status'] ?? '';

                $statusClass = 'status-pending';
                $statusLabel = 'Menunggu';

                if ($bookingStatus === 'confirmed' && $ticketStatus === 'active') {
                    $statusClass = 'status-active';
                    $statusLabel = 'Aktif';

                } elseif ($ticketStatus === 'used') {
                    $statusClass = 'status-used';
                    $statusLabel = 'Sudah Digunakan';

                } elseif (
                    $bookingStatus === 'cancelled' ||
                    $ticketStatus === 'cancelled'
                ) {
                    $statusClass = 'status-cancelled';
                    $statusLabel = 'Dibatalkan';

                } elseif ($paymentStatus === 'rejected') {
                    $statusLabel = 'Pembayaran Ditolak';

                } elseif (
                    $paymentStatus === 'pending' &&
                    !empty($ticket['payment_proof'])
                ) {
                    $statusLabel = 'Menunggu Verifikasi';

                } elseif (empty($ticket['payment_proof'])) {
                    $statusLabel = 'Belum Bayar';
                }

                $canEditPayment = (
                    $bookingStatus === 'pending' &&
                    $ticketStatus !== 'cancelled'
                );

                $showQR = (
                    $bookingStatus === 'confirmed' &&
                    $ticketStatus === 'active' &&
                    !empty($ticket['ticket_code'])
                );

                $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data='
                    . urlencode($ticket['ticket_code']);
            ?>

            <article class="ticket-card">

                <div class="ticket-info">

                    <h2>
                        <?= htmlspecialchars($ticket['event_title'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>

                    <p>
                        <strong>Jenis Tiket:</strong>
                        <?= htmlspecialchars($ticket['ticket_name'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        <strong>Nama Pemesan:</strong>
                        <?= htmlspecialchars($_SESSION['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        <strong>Tanggal Acara:</strong>
                        <?= formatTanggalTiket($ticket['event_date']) ?>
                    </p>

                    <p>
                        <strong>Waktu:</strong>
                        <?= htmlspecialchars(substr($ticket['start_time'], 0, 5)) ?>
                        -
                        <?= htmlspecialchars(substr($ticket['end_time'], 0, 5)) ?>
                    </p>

                    <p>
                        <strong>Lokasi:</strong>
                        <?= htmlspecialchars($ticket['location'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        <strong>Kode Pemesanan:</strong>
                        <?= htmlspecialchars($ticket['booking_code'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p class="ticket-code">
                        <strong>Kode Tiket:</strong>
                        <?= htmlspecialchars($ticket['ticket_code'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        <strong>Harga Tiket:</strong>
                        <?= rupiahTiket($ticket['price']) ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <span class="ticket-status <?= $statusClass ?>">
                            <?= htmlspecialchars($statusLabel) ?>
                        </span>
                    </p>

                    <?php if ($canEditPayment): ?>

                        <a
                            href="../payment.php?booking_id=<?= (int) $ticket['booking_id'] ?>"
                            class="payment-edit"
                        >
                            <?php if ($paymentStatus === 'rejected'): ?>
                                Upload Ulang Bukti Pembayaran
                            <?php elseif (!empty($ticket['payment_proof'])): ?>
                                Edit Pembayaran
                            <?php else: ?>
                                Upload Bukti Pembayaran
                            <?php endif; ?>
                        </a>

                        <p class="payment-note">
                            Pesanan belum dikonfirmasi. Kamu masih bisa
                            mengunggah atau mengganti bukti pembayaran.
                        </p>

                    <?php endif; ?>

                </div>


                <div class="ticket-qr">

                    <?php if ($showQR): ?>

                        <img
                            class="qr-image"
                            src="<?= htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8') ?>"
                            alt="QR Code Tiket"
                        >

                        <p>SCAN UNTUK MASUK</p>

                    <?php elseif ($ticketStatus === 'used'): ?>

                        <p>TIKET SUDAH DIGUNAKAN</p>

                    <?php elseif (
                        $bookingStatus === 'cancelled' ||
                        $ticketStatus === 'cancelled'
                    ): ?>

                        <p>TIKET DIBATALKAN</p>

                    <?php else: ?>

                        <p>QR BELUM TERSEDIA</p>
                        <p>Menunggu konfirmasi pembayaran</p>

                    <?php endif; ?>
                    
                </div>
                

            </article>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-ticket">
            <h2>Belum Ada Tiket</h2>

            <p>
                Kamu belum melakukan pemesanan tiket MAHINASA FEST.
            </p>

            <a href="dashboard.php#tickets">
                Lihat Tiket
            </a>
        </div>

    <?php endif; ?>

</main>


<!-- FOOTER -->
<footer class="footer">
    <h2>MAHINASA FEST</h2>
    <p>
        &copy; <?= date('Y') ?> MAHINASA FEST
    </p>
</footer>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('ticketsMenuToggle');
    const overlay = document.getElementById('ticketsMenuOverlay');
    const menu = document.getElementById('ticketsNavMenu');

    if (!toggle || !overlay || !menu) return;

    function openMenu() {
        document.body.classList.add('user-menu-open');
        toggle.setAttribute('aria-expanded', 'true');
    }

    function closeMenu() {
        document.body.classList.remove('user-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function () {
        document.body.classList.contains('user-menu-open')
            ? closeMenu()
            : openMenu();
    });

    overlay.addEventListener('click', closeMenu);

    menu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMenu();
    });
});
</script>
</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
