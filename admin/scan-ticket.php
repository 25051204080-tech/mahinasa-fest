<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-helpers.php';
requireAdmin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'scan') {
    header('Content-Type: application/json; charset=utf-8');

    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf)) {
        echo json_encode([
            'success' => false,
            'message' => 'Permintaan tidak valid. Silakan refresh halaman.'
        ]);
        exit;
    }

    $ticket_code = trim($_POST['ticket_code'] ?? '');

    if ($ticket_code === '') {
        echo json_encode([
            'success' => false,
            'message' => 'Kode tiket tidak boleh kosong.'
        ]);
        exit;
    }

    mysqli_begin_transaction($conn);

    try {
        $query = "
            SELECT
                t.id,
                t.ticket_code,
                t.ticket_status,
                t.quantity,
                b.booking_status,
                e.title AS event_title,
                tt.ticket_name,
                u.name AS participant_name
            FROM tickets t
            JOIN bookings b ON t.booking_id = b.id
            JOIN events e ON b.event_id = e.id
            JOIN ticket_types tt ON t.ticket_type_id = tt.id
            JOIN users u ON b.user_id = u.id
            WHERE t.ticket_code = ?
            FOR UPDATE
        ";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $ticket_code);
        mysqli_stmt_execute($stmt);

        $ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$ticket) {
            mysqli_commit($conn);

            echo json_encode([
                'success' => false,
                'message' => 'QR CODE TIDAK VALID. Tiket tidak ditemukan.'
            ]);
            exit;
        }

        if ($ticket['booking_status'] !== 'confirmed') {
            mysqli_commit($conn);

            echo json_encode([
                'success' => false,
                'message' => 'Pemesanan tiket belum dikonfirmasi.'
            ]);
            exit;
        }

        if ($ticket['ticket_status'] === 'used') {
            mysqli_commit($conn);

            echo json_encode([
                'success' => false,
                'message' => 'TIKET SUDAH DIGUNAKAN! QR ini tidak bisa dipakai kembali.',
                'participant' => $ticket['participant_name'],
                'event' => $ticket['event_title']
            ]);
            exit;
        }

        if ($ticket['ticket_status'] !== 'active') {
            mysqli_commit($conn);

            echo json_encode([
                'success' => false,
                'message' => 'Tiket tidak aktif atau sudah dibatalkan.'
            ]);
            exit;
        }

        $update = mysqli_prepare(
            $conn,
            "UPDATE tickets
             SET ticket_status = 'used'
             WHERE id = ? AND ticket_status = 'active'"
        );

        mysqli_stmt_bind_param($update, "i", $ticket['id']);
        mysqli_stmt_execute($update);

        if (mysqli_stmt_affected_rows($update) !== 1) {
            mysqli_stmt_close($update);
            throw new Exception('Gagal memperbarui status tiket.');
        }

        mysqli_stmt_close($update);
        mysqli_commit($conn);

        echo json_encode([
            'success' => true,
            'message' => 'TIKET BERHASIL DIVALIDASI! Peserta boleh masuk.',
            'participant' => $ticket['participant_name'],
            'event' => $ticket['event_title'],
            'ticket_type' => $ticket['ticket_name'],
            'ticket_code' => $ticket['ticket_code'],
            'quantity' => (int) $ticket['quantity']
        ]);
        exit;

    } catch (Throwable $e) {
        mysqli_rollback($conn);

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat memvalidasi tiket.'
        ]);
        exit;
    }
}

$pageTitle = 'Scan QR';
$activeMenu = 'scan';
require_once '../includes/admin-header.php';
?>

<section class="panel narrow" id="scanner" data-csrf="<?= e(csrfToken()) ?>">
    <h2>Verifikasi Tiket</h2>

    <div id="reader"></div>
    <p class="hint">Arahkan kamera ke QR Code pada e-ticket peserta. Pastikan QR terlihat jelas.</p>

    <form class="manual" id="manualForm">
        <label>Input Kode Manual
            <input type="text" id="manualCode" placeholder="Masukkan kode tiket" autocomplete="off">
        </label>
        <button type="submit" class="button">Validasi Tiket</button>
    </form>

    <label class="upload">Atau unggah foto QR
        <input type="file" id="qrFile" accept="image/*">
    </label>

    <div class="scan-result alert" id="result" role="status" hidden>
        <h2 id="resultTitle"></h2>
        <p id="resultMessage"></p>
        <div id="ticketDetail"></div>
        <button type="button" class="button secondary" id="nextButton">Scan Tiket Berikutnya</button>
    </div>
</section>

<script src="https://unpkg.com/html5-qrcode@2.3.8"></script>
<script src="../assets/js/scanner.js"></script>

<?php require_once '../includes/admin-footer.php'; ?>
