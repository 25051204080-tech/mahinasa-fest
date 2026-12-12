<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-helpers.php';
require_once '../includes/send-booking-ticket.php';

requireAdmin();

$success = '';
$error = '';
$sendTicketEmailAfterCommit = false;
$confirmedBookingId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {

    $booking_id = (int) ($_POST['booking_id'] ?? 0);

    if (!csrfValid()) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } else {
        mysqli_begin_transaction($conn);

        try {
            $booking = dbOne($conn, 'SELECT booking_status FROM bookings WHERE id = ? FOR UPDATE', [$booking_id]);

            if (!$booking) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            $tickets = dbAll($conn, 'SELECT ticket_type_id, quantity, ticket_status FROM tickets WHERE booking_id = ? FOR UPDATE', [$booking_id]);

            if (in_array('used', array_column($tickets, 'ticket_status'), true)) {
                throw new Exception('Pesanan dengan tiket yang sudah digunakan tidak bisa dihapus.');
            }

            // Kembalikan kuota tiket
            if (in_array($booking['booking_status'], ['pending', 'confirmed'], true)) {
                foreach ($tickets as $ticket) {
                    mysqli_stmt_close(dbQuery(
                        $conn,
                        'UPDATE ticket_types SET sold = GREATEST(sold - ?, 0) WHERE id = ?',
                        [(int) $ticket['quantity'], (int) $ticket['ticket_type_id']]
                    ));
                }
            }

            $proofs = dbAll($conn, 'SELECT payment_proof FROM payments WHERE booking_id = ?', [$booking_id]);

            mysqli_stmt_close(dbQuery($conn, 'DELETE FROM payments WHERE booking_id = ?', [$booking_id]));
            mysqli_stmt_close(dbQuery($conn, 'DELETE FROM tickets WHERE booking_id = ?', [$booking_id]));
            mysqli_stmt_close(dbQuery($conn, 'DELETE FROM bookings WHERE id = ?', [$booking_id]));

            mysqli_commit($conn);

            // Hapus file bukti bayar setelah database berhasil diubah
            foreach ($proofs as $proof) {
                $file = '../assets/images/payments/' . basename((string) $proof['payment_proof']);
                if (is_file($file)) {
                    unlink($file);
                }
            }

            $success = 'Pesanan berhasil dihapus.';

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }

} elseif (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'resend_email'
) {

    $booking_id = (int) ($_POST['booking_id'] ?? 0);

    if (!csrfValid()) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } elseif ($booking_id <= 0) {
        $error = 'Data pesanan tidak valid.';
    } else {
        $emailResult = sendBookingTickets($conn, $booking_id);

        if ($emailResult['status'] === 'sent') {
            $success = $emailResult['message'];
        } else {
            $error = $emailResult['message'];
        }
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $payment_id = (int) ($_POST['payment_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (!csrfValid()) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } elseif ($payment_id <= 0 || !in_array($action, ['confirm', 'reject'], true)) {
        $error = 'Data pembayaran tidak valid.';
    } else {

        mysqli_begin_transaction($conn);

        try {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT
                    p.id,
                    p.booking_id,
                    p.payment_status,
                    b.booking_status
                 FROM payments p
                 JOIN bookings b ON p.booking_id = b.id
                 WHERE p.id = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $payment_id);
            mysqli_stmt_execute($stmt);

            $result_payment = mysqli_stmt_get_result($stmt);
            $payment = mysqli_fetch_assoc($result_payment);

            mysqli_stmt_close($stmt);

            if (!$payment) {
                throw new Exception('Data pembayaran tidak ditemukan.');
            }

            if ($payment['payment_status'] !== 'pending') {
                throw new Exception('Pembayaran ini sudah diproses sebelumnya.');
            }

            if ($payment['booking_status'] !== 'pending') {
                throw new Exception('Pesanan ini tidak dapat diproses lagi.');
            }

            $booking_id = (int) $payment['booking_id'];

            if ($action === 'confirm') {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE payments
                     SET payment_status = 'verified',
                         payment_date = NOW()
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $payment_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE bookings
                     SET booking_status = 'confirmed'
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $booking_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE tickets
                     SET ticket_status = 'active'
                     WHERE booking_id = ?
                     AND ticket_status = 'pending'"
                );

                mysqli_stmt_bind_param($stmt, "i", $booking_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $sendTicketEmailAfterCommit = true;
                $confirmedBookingId = $booking_id;
                $success = 'Pembayaran berhasil dikonfirmasi. Tiket peserta sudah aktif.';
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE payments
                     SET payment_status = 'rejected'
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $payment_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $success = 'Pembayaran berhasil ditolak.';
            }

            mysqli_commit($conn);
            if ($sendTicketEmailAfterCommit) {
                $emailResult = sendBookingTickets($conn, $confirmedBookingId);

                if ($emailResult['status'] === 'sent') {
                    $success .= ' E-ticket berhasil dikirim ke email pembeli.';
                } else {
                    $error = $emailResult['message'];
                }
            }

        } catch (Exception $e) {

            mysqli_rollback($conn);
            $error = $e->getMessage();

        }
    }
}

$filter = orderFilter($_GET);
$total = dbOne($conn, 'SELECT COUNT(*) AS total' . orderFrom() . $filter['sql'], $filter['params'])['total'];
$pagination = paginate($total);
$orders = orderRows($conn, $filter, $pagination['perPage'], $pagination['offset']);
$types = dbAll($conn, 'SELECT id, ticket_name FROM ticket_types ORDER BY price');
$reportQuery = http_build_query(['q' => $filter['q'], 'status' => $filter['status'], 'type' => $filter['type']]);

$pageTitle = 'Pesanan';
$activeMenu = 'orders';
require_once '../includes/admin-header.php';
?>

<?php if ($success !== ''): ?>
    <div class="alert success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<form method="GET" action="orders.php" class="filters">
    <input type="search" name="q" value="<?= e($filter['q']) ?>" placeholder="Cari kode, nama, atau email" aria-label="Cari pesanan">

    <select name="status" aria-label="Status">
        <?php foreach (orderStatusOptions() as $value => $label): ?>
            <option value="<?= $value ?>" <?= $filter['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>

    <select name="type" aria-label="Kategori tiket">
        <option value="0">Semua kategori</option>
        <?php foreach ($types as $type): ?>
            <option value="<?= (int) $type['id'] ?>" <?= $filter['type'] === (int) $type['id'] ? 'selected' : '' ?>><?= e($type['ticket_name']) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="button">Terapkan</button>
    <a href="orders.php" class="button secondary">Reset</a>
    <a href="export.php?<?= e($reportQuery) ?>" class="button secondary">Unduh CSV</a>
</form>

<?php
$showActions = true;
require '../includes/admin-order-table.php';
renderPagination($pagination, count($orders));
require_once '../includes/admin-footer.php';
?>
