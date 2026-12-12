<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-helpers.php';

requireAdmin();

// Mencegah isi sel dijalankan sebagai rumus saat dibuka di Excel.
function csvSafe($value) {
    $value = (string) $value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

$orders = orderRows($conn, orderFilter($_GET));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-pesanan-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // agar Excel membaca UTF-8
fputcsv($output, ['Kode Pesanan', 'Tanggal', 'Nama', 'Email', 'Kategori', 'Jumlah', 'Total', 'Status'], ',', '"', '');

foreach ($orders as $order) {
    fputcsv($output, array_map('csvSafe', [
        $order['booking_code'],
        $order['booking_date'],
        $order['user_name'],
        $order['email'],
        $order['ticket_name'],
        (int) $order['total_tickets'],
        (int) $order['total_amount'],
        orderState($order['booking_status'], $order['payment_status'])[0],
    ]), ',', '"', '');
}

fclose($output);
