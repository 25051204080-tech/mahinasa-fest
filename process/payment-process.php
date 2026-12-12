<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$payment_method = trim($_POST['payment_method'] ?? '');

if (
    !$booking_id ||
    !in_array($payment_method, ['BCA', 'BRI', 'Mandiri', 'BNI'], true)
) {
    die("Data pembayaran tidak valid.");
}

if (
    !isset($_FILES['payment_proof']) ||
    $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK
) {
    die("Bukti pembayaran wajib diunggah.");
}

$file = $_FILES['payment_proof'];

if ($file['size'] > 2 * 1024 * 1024) {
    die("Ukuran file maksimal 2 MB.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'application/pdf' => 'pdf'
];

if (!isset($allowed[$mime])) {
    die("Format file harus JPG, PNG, atau PDF.");
}

$upload_dir = '../assets/images/payments/';

if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0775, true)) {
        die("Folder penyimpanan bukti pembayaran gagal dibuat.");
    }
}

if (!is_writable($upload_dir)) {
    die("Folder pembayaran tidak dapat ditulisi.");
}

$filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

$destination = $upload_dir . $filename;

$old_filename = null;
$file_moved = false;
$transaction_started = false;

try {

    mysqli_begin_transaction($conn);
    $transaction_started = true;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, booking_status
         FROM bookings
         WHERE id = ? AND user_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $booking_id,
        $_SESSION['user_id']
    );

    mysqli_stmt_execute($stmt);

    $booking = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$booking || $booking['booking_status'] !== 'pending') {
        throw new Exception(
            "Pemesanan tidak ditemukan atau tidak dapat dibayar."
        );
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, payment_status, payment_proof
         FROM payments
         WHERE booking_id = ?
         LIMIT 1
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $booking_id);
    mysqli_stmt_execute($stmt);

    $existing = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if ($existing && $existing['payment_status'] === 'verified') {
        throw new Exception("Pembayaran sudah diverifikasi.");
    }

    if ($existing) {
        $old_filename = $existing['payment_proof'];

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE payments
             SET payment_method = ?,
                 payment_proof = ?,
                 payment_status = 'pending',
                 payment_date = NULL
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssi",
            $payment_method,
            $filename,
            $existing['id']
        );

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO payments
             (booking_id, payment_method, payment_proof, payment_status)
             VALUES (?, ?, ?, 'pending')"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iss",
            $booking_id,
            $payment_method,
            $filename
        );
    }

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan data pembayaran.");
    }

    mysqli_stmt_close($stmt);


    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception("Gagal menyimpan file bukti pembayaran.");
    }

    $file_moved = true;


    if (!mysqli_commit($conn)) {
        throw new Exception("Gagal menyelesaikan transaksi pembayaran.");
    }

    $transaction_started = false;

    if (!empty($old_filename)) {
        $old_file = $upload_dir . basename($old_filename);

        if (is_file($old_file)) {
            unlink($old_file);
        }
    }

    header(
        "Location: ../payment.php?booking_id=" .
        $booking_id . "&uploaded=1"
    );
    exit;

} catch (Throwable $e) {

    if ($transaction_started) {
        mysqli_rollback($conn);
    }

    if ($file_moved && is_file($destination)) {
        unlink($destination);
    }

    die(
        "Pembayaran gagal: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );
}
?>
