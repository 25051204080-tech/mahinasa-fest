<?php
// Fungsi bantu khusus halaman admin.

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($amount) {
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function csrfValid() {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals(csrfToken(), $token);
}

// Menjalankan prepared statement. Semua parameter dikirim terpisah dari SQL.
function dbQuery($conn, $sql, array $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) {
        $types = '';
        foreach ($params as $param) {
            $types .= is_int($param) ? 'i' : (is_float($param) ? 'd' : 's');
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function dbAll($conn, $sql, array $params = []) {
    $stmt = dbQuery($conn, $sql, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function dbOne($conn, $sql, array $params = []) {
    return dbAll($conn, $sql, $params)[0] ?? null;
}

// Satu status ringkas dari status pesanan + status pembayaran.
function orderState($bookingStatus, $paymentStatus) {
    if ($bookingStatus === 'confirmed') return ['Terkonfirmasi', 'success'];
    if ($bookingStatus === 'cancelled') return ['Dibatalkan', 'danger'];
    if ($bookingStatus === 'expired')   return ['Kedaluwarsa', 'muted'];
    if ($paymentStatus === 'rejected')  return ['Ditolak', 'danger'];
    if ($paymentStatus === 'pending')   return ['Perlu verifikasi', 'warning'];
    return ['Belum bayar', 'muted'];
}

function orderStatusOptions() {
    return [
        ''          => 'Semua status',
        'waiting'   => 'Perlu verifikasi',
        'unpaid'    => 'Belum bayar',
        'rejected'  => 'Ditolak',
        'confirmed' => 'Terkonfirmasi',
        'cancelled' => 'Dibatalkan',
        'expired'   => 'Kedaluwarsa',
    ];
}

// Dipakai tabel pesanan dan laporan CSV supaya hasil pencariannya sama.
function orderFilter(array $input) {
    $where = [];
    $params = [];

    $q = trim((string) ($input['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where[] = '(b.booking_code LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
        array_push($params, $like, $like, $like);
    }

    $status = (string) ($input['status'] ?? '');
    $conditions = [
        'waiting'   => "b.booking_status = 'pending' AND p.payment_status = 'pending'",
        'unpaid'    => "b.booking_status = 'pending' AND p.id IS NULL",
        'rejected'  => "b.booking_status = 'pending' AND p.payment_status = 'rejected'",
        'confirmed' => "b.booking_status = 'confirmed'",
        'cancelled' => "b.booking_status = 'cancelled'",
        'expired'   => "b.booking_status = 'expired'",
    ];
    if (isset($conditions[$status])) {
        $where[] = $conditions[$status];
    } else {
        $status = '';
    }

    $type = (int) ($input['type'] ?? 0);
    if ($type > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM tickets tf WHERE tf.booking_id = b.id AND tf.ticket_type_id = ?)';
        $params[] = $type;
    }

    return [
        'sql'    => $where ? ' WHERE ' . implode(' AND ', $where) : '',
        'params' => $params,
        'q'      => $q,
        'status' => $status,
        'type'   => $type,
    ];
}

function orderFrom() {
    return ' FROM bookings b
             JOIN users u ON b.user_id = u.id
             LEFT JOIN payments p ON p.booking_id = b.id
             LEFT JOIN booking_ticket_emails be ON be.booking_id = b.id';
}

function orderRows($conn, array $filter, $limit = 0, $offset = 0) {
    $sql = "SELECT b.id, b.booking_code, b.booking_date, b.total_amount, b.booking_status,
                u.name AS user_name, u.email,
                p.id AS payment_id, p.payment_method, p.payment_proof, p.payment_status,
                be.email_status,
                (SELECT COALESCE(SUM(t.quantity), 0) FROM tickets t WHERE t.booking_id = b.id) AS total_tickets,
                (SELECT MIN(tt.ticket_name) FROM tickets t
                    JOIN ticket_types tt ON t.ticket_type_id = tt.id
                    WHERE t.booking_id = b.id) AS ticket_name"
        . orderFrom() . $filter['sql']
        . ' ORDER BY b.booking_date DESC, b.id DESC';

    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    }
    return dbAll($conn, $sql, $filter['params']);
}

function paginate($total, $perPage = 10) {
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    return [
        'page'    => $page,
        'pages'   => $pages,
        'perPage' => $perPage,
        'offset'  => ($page - 1) * $perPage,
        'total'   => (int) $total,
    ];
}

function renderPagination(array $p, $shown) {
    $query = $_GET;
    $link = function ($page) use ($query) {
        $query['page'] = $page;
        return '?' . e(http_build_query($query));
    };

    echo '<div class="table-footer"><p>Menampilkan <strong>' . (int) $shown
       . '</strong> dari <strong>' . $p['total'] . '</strong> data</p>';

    if ($p['pages'] > 1) {
        echo '<nav class="pagination" aria-label="Halaman">';
        if ($p['page'] > 1) {
            echo '<a href="' . $link($p['page'] - 1) . '" aria-label="Sebelumnya">&laquo;</a>';
        }
        $start = max(1, $p['page'] - 2);
        $end = min($p['pages'], $start + 4);
        for ($i = $start; $i <= $end; $i++) {
            $class = $i === $p['page'] ? ' class="current"' : '';
            echo '<a href="' . $link($i) . '"' . $class . '>' . $i . '</a>';
        }
        if ($p['page'] < $p['pages']) {
            echo '<a href="' . $link($p['page'] + 1) . '" aria-label="Berikutnya">&raquo;</a>';
        }
        echo '</nav>';
    }
    echo '</div>';
}
