<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-helpers.php';

requireAdmin();

$periods = ['all' => 'Semua waktu', '7' => '7 hari terakhir', '30' => '30 hari terakhir'];
$period = (string) ($_GET['period'] ?? 'all');
if (!isset($periods[$period])) {
    $period = 'all';
}

// Pendapatan dan jumlah pemesan dari pesanan terkonfirmasi pada rentang tanggal.
function periodSummary($conn, $from, $to) {
    return dbOne(
        $conn,
        "SELECT COALESCE(SUM(total_amount), 0) AS income, COUNT(DISTINCT user_id) AS customers
         FROM bookings
         WHERE booking_status = 'confirmed' AND booking_date >= ? AND booking_date < ?",
        [$from, $to]
    );
}

$tomorrow = date('Y-m-d 00:00:00', strtotime('+1 day'));
$from = $period === 'all'
    ? '1970-01-01 00:00:00'
    : date('Y-m-d 00:00:00', strtotime('-' . ((int) $period - 1) . ' days'));
$summary = periodSummary($conn, $from, $tomorrow);

$attendance = dbOne(
    $conn,
    "SELECT COALESCE(SUM(CASE WHEN ticket_status = 'used' THEN quantity ELSE 0 END), 0) AS used,
            COALESCE(SUM(CASE WHEN ticket_status = 'active' THEN quantity ELSE 0 END), 0) AS active
     FROM tickets"
);

$filter = orderFilter([]);
$total = dbOne($conn, 'SELECT COUNT(*) AS total' . orderFrom())['total'];
$pagination = paginate($total);
$orders = orderRows($conn, $filter, $pagination['perPage'], $pagination['offset']);

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
require_once '../includes/admin-header.php';
?>

<section class="summary">
    <div class="summary-bar">
        <p class="summary-note">Ringkasan penjualan dari pesanan yang sudah terkonfirmasi.</p>

        <div class="metric">
            <i class="icon icon-income"></i>
            <div><small>Pendapatan</small><strong><?= rupiah($summary['income']) ?></strong></div>
        </div>

        <div class="metric">
            <i class="icon icon-customer"></i>
            <div><small>Pemesan</small><strong><?= (int) $summary['customers'] ?> orang</strong></div>
        </div>

        <form method="GET" class="period">
            <select name="period" onchange="this.form.submit()" aria-label="Periode">
                <?php foreach ($periods as $value => $label): ?>
                    <option value="<?= $value ?>" <?= (string) $value === $period ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <a href="export.php" class="report-button">Unduh Laporan Pesanan</a>
</section>

<div class="attendance">
    <p><b><?= (int) $attendance['used'] ?></b> tiket sudah digunakan</p>
    <p><b><?= (int) $attendance['active'] ?></b> tiket masih aktif</p>
</div>

<?php require '../includes/admin-order-table.php'; ?>
<?php renderPagination($pagination, count($orders)); ?>

<?php require_once '../includes/admin-footer.php'; ?>
