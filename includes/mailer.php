<?php

require_once __DIR__ . '/../vendor/autoload.php';

function sendTicketEmail($toEmail, $toName, array $attachments, $bookingCode)
{
    try {
        $apiKey = getenv('RESEND_API_KEY');
        $sender = 'onboarding@resend.dev';

        if (!$apiKey) {
            throw new Exception('RESEND_API_KEY belum tersedia.');
        }

        if (empty($attachments)) {
            throw new Exception('Lampiran tiket tidak tersedia.');
        }

        $files = [];

        foreach ($attachments as $attachment) {
            if (
                empty($attachment['data']) ||
                empty($attachment['name'])
            ) {
                throw new Exception('Data lampiran tiket tidak valid.');
            }

            $files[] = [
                'filename' => basename($attachment['name']),
                'content' => base64_encode($attachment['data']),
            ];
        }

        $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8');

        $html = '
            <h2>Pembayaran Berhasil Diverifikasi!</h2>
            <p>Halo ' . $safeName . ',</p>
            <p>Pembayaran pesanan <strong>' . $safeCode . '</strong>
            telah berhasil diverifikasi.</p>
            <p>Terlampir e-ticket MAHINASA FEST sesuai kategori tiket
            yang kamu pesan.</p>
            <p>Silakan simpan seluruh lampiran tiket dan tunjukkan
            QR Code saat memasuki area acara.</p>
            <p>Terima kasih telah menjadi bagian dari MAHINASA FEST!</p>
        ';

        $payload = [
            'from' => 'MAHINASA FEST <' . $sender . '>',
            'to' => [$toEmail],
            'subject' => 'E-Ticket MAHINASA FEST - ' . $bookingCode,
            'html' => $html,
            'text' => "Halo {$toName}, pembayaran pesanan {$bookingCode} "
                    . "telah diverifikasi. Silakan simpan seluruh lampiran e-ticket.",
            'attachments' => $files,
        ];

        $ch = curl_init('https://api.resend.com/emails');

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        if ($response === false || $curlError) {
            throw new Exception('Koneksi Resend gagal: ' . $curlError);
        }

        $result = json_decode($response, true);

        if ($httpCode < 200 || $httpCode >= 300) {
            error_log('MAHINASA RESEND ERROR: ' . $response);
            throw new Exception(
                'Resend menolak email. HTTP status: ' . $httpCode
            );
        }

        error_log(
            'MAHINASA EMAIL SENT: ' . ($result['id'] ?? 'ID tidak tersedia')
        );

        return true;

    } catch (\Throwable $e) {
        error_log('MAHINASA EMAIL ERROR: ' . $e->getMessage());
        return false;
    }
}
