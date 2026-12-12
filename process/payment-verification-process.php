<?php

require_once '../config/database.php';
require_once '../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/orders.php");
    exit;
}

$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$booking_id || !in_array($action, ['verify', 'reject'], true)) {
    die("Permintaan tidak valid.");
}

mysqli_begin_transaction($conn);

try {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, booking_status
         FROM bookings
         WHERE id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $booking_id);
    mysqli_stmt_execute($stmt);

    $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$booking || $booking['booking_status'] !== 'pending') {
        throw new Exception("Pesanan tidak ditemukan atau sudah diproses.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, payment_status
         FROM payments
         WHERE booking_id = ?
         ORDER BY id DESC
         LIMIT 1
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $booking_id);
    mysqli_stmt_execute($stmt);

    $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$payment || $payment['payment_status'] !== 'pending') {
        throw new Exception("Pembayaran belum tersedia atau sudah diproses.");
    }

    if ($action === 'verify') {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE payments
             SET payment_status = 'verified',
                 payment_date = NOW()
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $payment['id']);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE bookings
             SET booking_status = 'confirmed'
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE tickets
             SET ticket_status = 'active'
             WHERE booking_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        mysqli_stmt_execute($stmt);

    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE payments
             SET payment_status = 'rejected',
                 payment_date = NULL
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $payment['id']);
        mysqli_stmt_execute($stmt);

    }

    mysqli_commit($conn);

    header("Location: ../admin/orders.php?status=success");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die("Gagal memproses pembayaran: " .
        htmlspecialchars($e->getMessage()));
}

?>
