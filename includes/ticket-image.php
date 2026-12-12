
<?php

/**
 * Menghasilkan gambar tiket dalam bentuk PNG binary.
 * Tidak mengirim output langsung ke browser.
 */
function generateTicketPng(array $ticket)
{
    // Pastikan data tiket tersedia
    if (
        empty($ticket['ticket_code']) ||
        empty($ticket['ticket_name'])
    ) {
        throw new Exception('Data tiket tidak lengkap.');
    }

    if (!extension_loaded('gd')) {
        throw new Exception('Ekstensi GD belum aktif.');
    }

    // Pilih template tiket
    $ticketType = strtolower(trim($ticket['ticket_name']));

    $templates = [
        'vip'       => 'template-vip.png',
        'festival'  => 'template-festival.png',
        'tribun'    => 'template-tribun.png'
    ];

    if (!isset($templates[$ticketType])) {
        throw new Exception('Jenis tiket tidak dikenali.');
    }

    $templatePath = __DIR__ . '/../assets/images/' .
                    $templates[$ticketType];

    if (!file_exists($templatePath)) {
        throw new Exception('Template tiket tidak ditemukan.');
    }

    // Membuka template
    $template = imagecreatefrompng($templatePath);

    if (!$template) {
        throw new Exception('Gagal membaca template tiket.');
    }

    try {
        // Membuat QR Code
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data='
            . urlencode($ticket['ticket_code']);

        $context = stream_context_create([
            'http' => [
                'timeout' => 15,
                'user_agent' => 'MAHINASA-FEST-Ticket-Generator'
            ]
        ]);

        $qrData = @file_get_contents($qrUrl, false, $context);

        if ($qrData === false) {
            throw new Exception('Gagal mengambil QR Code.');
        }

        $qrImage = imagecreatefromstring($qrData);

        if (!$qrImage) {
            throw new Exception('QR Code tidak dapat diproses.');
        }

        try {
            // Posisi QR Code sesuai desain lama
            $qrSize = 250;
            $x = 1620;
            $y = 140;

            imagecopyresampled(
                $template,
                $qrImage,
                $x,
                $y,
                0,
                0,
                $qrSize,
                $qrSize,
                imagesx($qrImage),
                imagesy($qrImage)
            );
        } finally {
            imagedestroy($qrImage);
        }

        // Menghasilkan PNG dalam bentuk data binary
        ob_start();

        try {
            if (!imagepng($template)) {
                throw new Exception('Gagal menghasilkan PNG.');
            }

            $pngData = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (
            !$pngData ||
            substr($pngData, 0, 8) !== "\x89PNG\r\n\x1a\n"
        ) {
            throw new Exception('File PNG tidak valid.');
        }

        return $pngData;

    } finally {
        imagedestroy($template);
    }
}
