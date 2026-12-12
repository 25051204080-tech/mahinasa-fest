
<?php


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function sendTicketEmail($toEmail, $toName, array $attachments, $bookingCode)
{
    $mail = new PHPMailer(true);

    try {
        $email = getenv('MAHINASA_MAIL_USERNAME');
        $password = getenv('MAHINASA_MAIL_PASSWORD');

        if (!$email || !$password) {
            throw new Exception('Konfigurasi email belum tersedia.');
        }

        if (empty($attachments)) {
            throw new Exception('Lampiran tiket tidak tersedia.');
        }

        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->SMTPDebug = 2;

        $mail->Debugoutput = function ($str, $level) {
            error_log("MAHINASA SMTP DEBUG [$level]: $str");
        };
        $mail->Username = $email;
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->CharSet = 'UTF-8';
        $mail->setFrom($email, 'MAHINASA FEST');
        $mail->addAddress($toEmail, $toName);

        foreach ($attachments as $attachment) {
            if (
                empty($attachment['data']) ||
                empty($attachment['name'])
            ) {
                throw new Exception('Data lampiran tiket tidak valid.');
            }

            $mail->addStringAttachment(
                $attachment['data'],
                basename($attachment['name']),
                'base64',
                'image/png'
            );
        }

        $mail->isHTML(true);
        $mail->Subject = 'E-Ticket MAHINASA FEST - ' . $bookingCode;

        $mail->Body = '
            <h2>Pembayaran Berhasil Diverifikasi!</h2>
            <p>Halo ' . htmlspecialchars($toName, ENT_QUOTES, 'UTF-8') . ',</p>
            <p>Pembayaran pesanan <strong>' .
                htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') .
            '</strong> telah berhasil diverifikasi.</p>
            <p>Terlampir e-ticket MAHINASA FEST sesuai kategori tiket
            yang kamu pesan.</p>
            <p>Silakan simpan seluruh lampiran tiket dan tunjukkan
            QR Code saat memasuki area acara.</p>
            <p>Terima kasih telah menjadi bagian dari MAHINASA FEST!</p>
        ';

        $mail->AltBody =
            "Halo {$toName}, pembayaran pesanan {$bookingCode} " .
            "telah diverifikasi. Silakan simpan seluruh lampiran e-ticket.";

        error_log("MAHINASA EMAIL RECIPIENT: " . $toEmail);
        error_log("MAHINASA EMAIL SENDER: " . $email);
        $mail->send();

        return true;

    } catch (\Throwable $e) {
        error_log('MAHINASA EMAIL ERROR: ' . $e->getMessage());
        return false;
    }
}
