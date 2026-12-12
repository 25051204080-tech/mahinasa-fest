
<?php

require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/ticket-image.php';

/**
 * Membuat dan mengirim seluruh e-ticket dalam satu booking.
 */
function sendBookingTickets($conn, int $bookingId): array
{
    // Ambil informasi booking dan pemesan.
    $booking = dbOne(
        $conn,
        "SELECT
            b.id,
            b.booking_code,
            b.booking_status,
            u.name AS user_name,
            u.email
         FROM bookings b
         JOIN users u ON u.id = b.user_id
         WHERE b.id = ?
         AND b.booking_status = 'confirmed'
         AND EXISTS (
             SELECT 1
             FROM payments p
             WHERE p.booking_id = b.id
             AND p.payment_status = 'verified'
         )",
        [$bookingId]
    );

    if (!$booking) {
        return [
            'status' => 'failed',
            'message' => 'Booking belum terkonfirmasi atau pembayaran belum diverifikasi.'
        ];
    }

    if (!filter_var($booking['email'], FILTER_VALIDATE_EMAIL)) {
        return [
            'status' => 'failed',
            'message' => 'Alamat email pembeli tidak valid.'
        ];
    }

    
    // Klaim proses pengiriman agar tidak terjadi pengiriman ganda.
    mysqli_begin_transaction($conn);

    try {
        // Buat catatan awal dengan status failed agar bisa langsung diklaim.
        mysqli_stmt_close(dbQuery(
            $conn,
            "INSERT IGNORE INTO booking_ticket_emails
                (booking_id, email_status, attempts)
             VALUES (?, 'failed', 0)",
            [$bookingId]
        ));

        // Kunci catatan agar dua proses tidak mengirim bersamaan.
        $emailLog = dbOne(
            $conn,
            "SELECT id, email_status, attempts, updated_at
             FROM booking_ticket_emails
             WHERE booking_id = ?
             FOR UPDATE",
            [$bookingId]
        );

        if (!$emailLog) {
            throw new Exception('Gagal membuat catatan pengiriman email.');
        }

        // Jika sudah terkirim, jangan kirim ulang.
        if ($emailLog['email_status'] === 'sent') {
            mysqli_commit($conn);

            return [
                'status' => 'sent',
                'message' => 'Tiket sebelumnya sudah berhasil dikirim.'
            ];
        }

        // Jika masih diproses dalam 10 menit terakhir, jangan ambil alih.
        if ($emailLog['email_status'] === 'sending') {
            $lastUpdate = strtotime($emailLog['updated_at']);

            if ($lastUpdate !== false && $lastUpdate > time() - 600) {
                mysqli_commit($conn);

                return [
                    'status' => 'sending',
                    'message' => 'Pengiriman tiket sedang diproses. Coba lagi beberapa menit.'
                ];
            }
        }

        // Mulai proses pengiriman atau percobaan ulang.
        mysqli_stmt_close(dbQuery(
            $conn,
            "UPDATE booking_ticket_emails
             SET email_status = 'sending',
                 attempts = attempts + 1,
                 error_message = NULL
             WHERE booking_id = ?",
            [$bookingId]
        ));

        mysqli_commit($conn);

    } catch (Throwable $e) {
        mysqli_rollback($conn);

        error_log('MAHINASA EMAIL LOG ERROR: ' . $e->getMessage());

        return [
            'status' => 'failed',
            'message' => 'Gagal mempersiapkan pengiriman tiket.'
        ];
    }


    try {
        // Ambil semua kategori tiket dalam booking.
        $tickets = dbAll(
            $conn,
            "SELECT
                t.ticket_code,
                t.quantity,
                t.ticket_status,
                tt.ticket_name
             FROM tickets t
             JOIN ticket_types tt ON tt.id = t.ticket_type_id
             WHERE t.booking_id = ?
             ORDER BY t.id ASC",
            [$bookingId]
        );

        if (!$tickets) {
            throw new Exception('Data tiket tidak ditemukan.');
        }

        $attachments = [];

        foreach ($tickets as $ticket) {
            if (empty($ticket['ticket_code'])) {
                throw new Exception('Kode tiket tidak tersedia.');
            }

            if ($ticket['ticket_status'] !== 'active') {
                throw new Exception('Status tiket belum aktif.');
            }

            // Membuat satu PNG untuk setiap kategori.
            $pngData = generateTicketPng($ticket);

            $category = strtolower(trim($ticket['ticket_name']));
            $safeCategory = preg_replace('/[^a-z0-9_-]/', '-', $category);

            $attachments[] = [
                'data' => $pngData,
                'name' => 'MAHINASA-' .
                          strtoupper($safeCategory) . '-' .
                          $bookingId . '.png'
            ];
        }

        // Semua PNG dikirim dalam satu email.
        $sent = sendTicketEmail(
            $booking['email'],
            $booking['user_name'],
            $attachments,
            $booking['booking_code']
        );

        if (!$sent) {
            throw new Exception('Email tidak berhasil dikirim. Periksa konfigurasi SMTP dan log server.');
        }

        mysqli_stmt_close(dbQuery(
            $conn,
            "UPDATE booking_ticket_emails
             SET email_status = 'sent',
                 sent_at = NOW(),
                 error_message = NULL
             WHERE booking_id = ?",
            [$bookingId]
        ));

        return [
            'status' => 'sent',
            'message' => 'Seluruh e-ticket berhasil dikirim.'
        ];

    } catch (Throwable $e) {

        $errorMessage = substr($e->getMessage(), 0, 2000);

        try {
            mysqli_stmt_close(dbQuery(
                $conn,
                "UPDATE booking_ticket_emails
                 SET email_status = 'failed',
                     error_message = ?
                 WHERE booking_id = ?",
                [$errorMessage, $bookingId]
            ));
        } catch (Throwable $logError) {
            error_log('MAHINASA EMAIL STATUS ERROR: ' . $logError->getMessage());
        }

        error_log('MAHINASA TICKET EMAIL ERROR: ' . $errorMessage);

        return [
            'status' => 'failed',
            'message' => 'Pembayaran tetap terkonfirmasi, tetapi email tiket gagal dikirim.'
        ];
    }
}
