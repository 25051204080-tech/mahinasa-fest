<?php
ob_start();

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once '../config/database.php';
require_once '../includes/auth.php';

requireUser();

$user_id = (int) $_SESSION['user_id'];
$ticket_id = (int) ($_GET['id'] ?? 0);

if ($ticket_id <= 0) {
    http_response_code(400);
    exit('ID tiket tidak valid.');
}
$query = "
    SELECT
        t.id,
        t.ticket_code,
        t.ticket_status,
        t.quantity,
        b.booking_status,
        b.booking_code,
        b.user_id,
        u.name AS participant_name,
        e.title AS event_title,
        e.location,
        e.event_date,
        e.start_time,
        e.end_time,
        tt.ticket_name,
        tt.price,
        p.payment_status

    FROM tickets t
    JOIN bookings b ON t.booking_id = b.id
    JOIN users u ON b.user_id = u.id
    JOIN events e ON b.event_id = e.id
    JOIN ticket_types tt ON t.ticket_type_id = tt.id
    LEFT JOIN payments p ON p.booking_id = b.id

    WHERE t.id = ? AND b.user_id = ?
    ORDER BY p.id DESC
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $user_id);
mysqli_stmt_execute($stmt);

$ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$ticket) {
    http_response_code(404);
    exit('Tiket tidak ditemukan.');
}

if (
    $ticket['booking_status'] !== 'confirmed' ||
    $ticket['payment_status'] !== 'verified' ||
    !in_array($ticket['ticket_status'], ['active', 'used'], true)
) {
    http_response_code(403);
    exit('Tiket belum tersedia untuk diunduh.');
}

// Tentukan template berdasarkan jenis tiket
$ticketType = strtolower(trim($ticket['ticket_name']));

$templates = [
    'vip' => 'template-vip.png',
    'festival' => 'template-festival.png',
    'tribun' => 'template-tribun.png'
];

if (!isset($templates[$ticketType])) {
    http_response_code(400);
    exit('Jenis tiket tidak dikenali.');
}

// Tentukan lokasi template
$templatePath = __DIR__ . '/../assets/images/' . $templates[$ticketType];

// Periksa keberadaan template
if (!file_exists($templatePath)) {
    http_response_code(404);
    exit('Template tiket tidak ditemukan.');
}

// Baca template
$template = @imagecreatefrompng($templatePath);

if (!$template) {
    http_response_code(500);
    exit('Gagal membaca template tiket.');
}

if (!file_exists($templatePath)) {
    http_response_code(404);
    exit('Template tiket tidak ditemukan.');
}

if (!extension_loaded('gd')) {
    http_response_code(500);
    exit('Ekstensi PHP GD belum aktif.');
}

$template = @imagecreatefrompng($templatePath);

if (!$template) {
    http_response_code(500);
    exit('Gagal membaca template tiket.');
}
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
    imagedestroy($template);
    http_response_code(502);
    exit('Gagal mengambil QR Code dari layanan.');
}

$qrImage = @imagecreatefromstring($qrData);

if (!$qrImage) {
    imagedestroy($template);
    http_response_code(500);
    exit('QR Code tidak dapat diproses.');
}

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

imagedestroy($qrImage);

$code = preg_replace(
    '/[^A-Za-z0-9_-]/',
    '',
    $ticket['ticket_code']
);

$filename = 'MAHINASA-' . $code . '.png';

ob_start();

$success = imagepng($template);

$pngData = ob_get_clean();

imagedestroy($template);

if (
    !$success ||
    $pngData === false ||
    substr($pngData, 0, 8) !== "\x89PNG\r\n\x1a\n"
) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);
    exit('Gagal menghasilkan file PNG yang valid.');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: image/png');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pngData));
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

echo $pngData;
exit;
?>