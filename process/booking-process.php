<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../user/dashboard.php");
    exit;
}

$ticket_id = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$user_id = (int) $_SESSION['user_id'];

if (!$ticket_id || !$quantity || $quantity < 1) {
    header("Location: ../user/dashboard.php?error=invalid_booking");
    exit;
}

mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT t.*, e.status AS event_status
         FROM ticket_types t
         JOIN events e ON t.event_id = e.id
         WHERE t.id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $ticket_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $ticket = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$ticket || $ticket['event_status'] !== 'published') {
        throw new Exception("Tiket tidak tersedia.");
    }

    $remaining = (int) $ticket['quota'] - (int) $ticket['sold'];

    if ($quantity > $remaining || $remaining <= 0) {
        throw new Exception("Jumlah tiket melebihi kuota yang tersedia.");
    }

    $event_id = (int) $ticket['event_id'];
    $total_amount = (float) $ticket['price'] * $quantity;

    $booking_code = 'MHN' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO bookings
         (booking_code, user_id, event_id, total_amount, booking_status, booking_date)
         VALUES (?, ?, ?, ?, 'pending', NOW())"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "siid",
        $booking_code,
        $user_id,
        $event_id,
        $total_amount
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $booking_id = mysqli_insert_id($conn);

    $ticket_code = 'TKT' . strtoupper(bin2hex(random_bytes(8)));

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO tickets
         (booking_id, ticket_type_id, ticket_code, quantity, ticket_status)
         VALUES (?, ?, ?, ?, 'pending')"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iisi",
        $booking_id,
        $ticket_id,
        $ticket_code,
        $quantity
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE ticket_types
         SET sold = sold + ?
         WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "ii", $quantity, $ticket_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: ../payment.php?booking_id=" . $booking_id);
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die("Booking gagal: " . htmlspecialchars($e->getMessage()));
}
