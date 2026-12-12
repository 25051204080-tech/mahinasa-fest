<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/auth.php';

requireUser();

if (!isset($_GET['booking_id']) || !filter_var($_GET['booking_id'], FILTER_VALIDATE_INT)) {
    header("Location: index.php");
    exit;
}

$booking_id = (int)$_GET['booking_id'];
$user_id = (int)$_SESSION['user_id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT b.*, e.title, e.event_date, e.location,
            tt.ticket_name, t.quantity
     FROM bookings b
     JOIN events e ON b.event_id = e.id
     JOIN tickets t ON t.booking_id = b.id
     JOIN ticket_types tt ON t.ticket_type_id = tt.id
     WHERE b.id = ? AND b.user_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);
mysqli_stmt_execute($stmt);

$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    die("Pesanan tidak ditemukan.");
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT payment_status
     FROM payments
     WHERE booking_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $booking_id);
mysqli_stmt_execute($stmt);

$payment_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$payment_status = $payment_data
    ? $payment_data['payment_status']
    : null;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pembayaran - MAHINASA FEST</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="user-dashboard booking-page">

<header style="background: #211442; color: white;">
    <h2 style="color: #FFFF;">MAHINASA FEST</h2>

    <nav class="nav-menu">
        <a href="index.php#about">About</a>
        <a href="index.php#lineup">Line Up</a>
        <a href="index.php#denah">Denah</a>
        <a href="index.php#tickets">Pesan Tiket</a>
        <a href="user/profile.php">Profile</a>
        <a href="process/logout.php" class="logout-btn">Logout</a>
    </nav>
</header>

<section class="booking-section">

        <?php if ($payment_status === 'pending'): ?>

            <div class="success">
                <strong>Bukti pembayaran berhasil dikirim!</strong>
                <p>Silakan tunggu verifikasi dari admin.</p>
            </div>

        <?php elseif ($payment_status === 'verified'): ?>

            <div class="success">
                <strong>Pembayaran sudah diverifikasi!</strong>
                <p>Terima kasih telah memesan tiket MAHINASA FEST.</p>
            </div>

        <?php else: ?>

            <?php if ($payment_status === 'rejected'): ?>

                <div class="error">
                    <strong>Pembayaran ditolak.</strong>
                    <p>Silakan upload ulang bukti pembayaran.</p>
                </div>

            <?php endif; ?>

            <form action="process/payment-process.php"
                  method="POST"
                  enctype="multipart/form-data">

                <input type="hidden"
                       name="booking_id"
                       value="<?= $booking_id ?>">

                <div class="booking-info" id="bank-info">
        <h3>Informasi Transfer</h3>

        <label style="color:white" class="bank-label">Metode Pembayaran</label>

        <div class="bank-select">
            <button type="button" id="bank-select-btn" class="bank-select-btn">
                <span id="bank-selected-label">Pilih bank</span>
                <span class="bank-arrow"></span>
            </button>

            <div class="bank-options" id="bank-options" hidden>
                <button style="color:white" type="button" data-value="BCA">BCA</button>
                <button style="color:white" type="button" data-value="BRI">BRI</button>
                <button style="color:white" type="button" data-value="Mandiri">Mandiri</button>
                <button style="color:white" type="button" data-value="BNI">BNI</button>
            </div>

            <input type="hidden" name="payment_method" id="payment_method">
        </div>

        <div id="bank-details">
            <p>Pilih bank untuk melihat informasi transfer.</p>
        </div>
    </div>

                <label for="payment_proof">
                    Upload Bukti Pembayaran
                </label>

                <input type="file"
                       name="payment_proof"
                       id="payment_proof"
                       accept=".jpg,.jpeg,.png,.pdf"
                       required>

                <small>Format JPG, PNG, atau PDF. Maksimal 2 MB.</small>

                <button style="background: #493078" type="submit">
                    KIRIM BUKTI PEMBAYARAN
                </button>

            </form>

        <?php endif; ?>

    </div>

</section>

<script>
const bankData = {
    BCA: {
        name: "Bank BCA",
        number: "2483570327",
        holder: "MAHINASA FEST"
    },
    BRI: {
        name: "Bank BRI",
        number: "2395084760",
        holder: "MAHINASA FEST"
    },
    Mandiri: {
        name: "Bank Mandiri",
        number: "4039224589",
        holder: "MAHINASA FEST"
    },
    BNI: {
        name: "Bank BNI",
        number: "2395827651",
        holder: "MAHINASA FEST"
    }
};

const selectBtn = document.getElementById('bank-select-btn');
const selectedLabel = document.getElementById('bank-selected-label');
const options = document.getElementById('bank-options');
const paymentMethod = document.getElementById('payment_method');
const bankDetails = document.getElementById('bank-details');

selectBtn.addEventListener('click', function () {
    options.hidden = !options.hidden;
    selectBtn.classList.toggle('active', !options.hidden);
});

options.querySelectorAll('button').forEach(option => {
    option.addEventListener('click', function () {
        const value = this.dataset.value;
        const bank = bankData[value];

        paymentMethod.value = value;
        selectedLabel.textContent = bank.name;

        bankDetails.innerHTML = `
            <p>Bank: <strong>${bank.name}</strong></p>
            <p>Nomor Rekening / VA:
                <strong>${bank.number}</strong>
            </p>
            <p>Atas Nama: <strong>${bank.holder}</strong></p>
        `;

        options.hidden = true;
        selectBtn.classList.remove('active');
    });
});

document.addEventListener('click', function (event) {
    if (!event.target.closest('.bank-select')) {
        options.hidden = true;
        selectBtn.classList.remove('active');
    }
});

document.querySelector('form').addEventListener('submit', function (event) {
    if (!paymentMethod.value) {
        event.preventDefault();
        alert('Silakan pilih bank terlebih dahulu.');
        selectBtn.focus();
    }
});
</script>

</body>
</html>
