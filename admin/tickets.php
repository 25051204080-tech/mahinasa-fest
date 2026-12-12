<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-helpers.php';
requireAdmin();

$error = '';

$events = dbAll($conn, 'SELECT id, title FROM events ORDER BY id LIMIT 1');
$eventIds = array_map('intval', array_column($events, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrfValid()) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
        $action = '';
    }

    if ($action === 'add' || $action === 'edit') {
        $event_id = (int) ($_POST['event_id'] ?? 0);
        $ticket_name = trim($_POST['ticket_name'] ?? '');
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $quota = filter_var($_POST['quota'] ?? null, FILTER_VALIDATE_INT);
        $description = trim($_POST['description'] ?? '');

        if (
            !in_array($event_id, $eventIds, true) ||
            $ticket_name === '' ||
            $price === false || $price < 0 ||
            $quota === false || $quota < 1
        ) {
            $error = 'Data tiket tidak valid.';
        } elseif ($action === 'add') {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO ticket_types
                (event_id, ticket_name, price, quota, description)
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isdis",
                $event_id,
                $ticket_name,
                $price,
                $quota,
                $description
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: tickets.php?success=1");
                exit;
            }

            $error = 'Gagal menambahkan kategori tiket.';
        } else {
            $id = (int) ($_POST['id'] ?? 0);

            $check = mysqli_prepare(
                $conn,
                "SELECT sold FROM ticket_types WHERE id = ?"
            );
            mysqli_stmt_bind_param($check, "i", $id);
            mysqli_stmt_execute($check);
            $current = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

            if (!$current) {
                $error = 'Kategori tiket tidak ditemukan.';
            } elseif ($quota < (int) $current['sold']) {
                $error = 'Kuota tidak boleh lebih kecil dari jumlah tiket yang sudah dipesan.';
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE ticket_types
                     SET ticket_name = ?, price = ?, quota = ?, description = ?
                     WHERE id = ? AND event_id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sdisii",
                    $ticket_name,
                    $price,
                    $quota,
                    $description,
                    $id,
                    $event_id
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: tickets.php?success=1");
                    exit;
                }

                $error = 'Gagal memperbarui kategori tiket.';
            }
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM ticket_types
             WHERE id = ? AND sold = 0
             AND NOT EXISTS (
                 SELECT 1 FROM tickets WHERE ticket_type_id = ?
             )"
        );

        mysqli_stmt_bind_param($stmt, "ii", $id, $id);

        if (
            mysqli_stmt_execute($stmt) &&
            mysqli_stmt_affected_rows($stmt) > 0
        ) {
            header("Location: tickets.php?deleted=1");
            exit;
        }

        $error = 'Kategori tidak dapat dihapus karena sudah memiliki pesanan atau tiket.';
    }
}

$edit_ticket = null;

if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM ticket_types WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_ticket = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$tickets = mysqli_query(
    $conn,
    "SELECT tt.*, e.title AS event_title
     FROM ticket_types tt
     JOIN events e ON tt.event_id = e.id
     ORDER BY tt.id DESC"
);

$pageTitle = 'Kategori Tiket';
$activeMenu = 'tickets';
require_once '../includes/admin-header.php';
?>

<?php if (isset($_GET['success'])): ?><div class="alert success">Kategori tiket berhasil disimpan.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert success">Kategori tiket berhasil dihapus.</div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if (!$events): ?>
    <div class="alert error">Data acara belum ada. <a href="events.php">Isi Info Konser</a> terlebih dahulu.</div>
<?php else: ?>
<section class="panel">
    <h2><?= $edit_ticket ? 'Edit Kategori Tiket' : 'Tambah Kategori Tiket' ?></h2>

    <form method="POST" action="tickets.php" class="form-grid">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $edit_ticket ? 'edit' : 'add' ?>">
        <?php if ($edit_ticket): ?>
            <input type="hidden" name="id" value="<?= (int) $edit_ticket['id'] ?>">
        <?php endif; ?>
        <input type="hidden" name="event_id" value="<?= (int) $events[0]['id'] ?>">

        <label class="full">Nama Kategori
            <input type="text" name="ticket_name" maxlength="100" required placeholder="Contoh: Presale 1" value="<?= e($edit_ticket['ticket_name'] ?? '') ?>">
        </label>
        <label>Harga Tiket (Rp)
            <input type="number" name="price" min="0" step="1000" required value="<?= $edit_ticket ? (int) $edit_ticket['price'] : '' ?>">
        </label>
        <label>Kuota Tiket
            <input type="number" name="quota" min="1" required value="<?= e($edit_ticket['quota'] ?? '') ?>">
        </label>
        <label class="full">Deskripsi
            <textarea name="description" rows="3"><?= e($edit_ticket['description'] ?? '') ?></textarea>
        </label>

        <div class="actions full">
            <button type="submit" class="button"><?= $edit_ticket ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
            <?php if ($edit_ticket): ?><a href="tickets.php" class="button secondary">Batal</a><?php endif; ?>
        </div>
    </form>
</section>
<?php endif; ?>

<div class="table-card">
    <table>
        <thead>
            <tr><th>Kategori</th><th>Harga</th><th>Kuota</th><th>Dipesan</th><th>Sisa</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php if ($tickets && mysqli_num_rows($tickets) > 0): ?>
            <?php while ($ticket = mysqli_fetch_assoc($tickets)): ?>
                <tr>
                    <td data-label="Kategori"><div><strong><?= e($ticket['ticket_name']) ?></strong></div></td>
                    <td data-label="Harga"><span class="money"><?= rupiah($ticket['price']) ?></span></td>
                    <td data-label="Kuota"><?= (int) $ticket['quota'] ?></td>
                    <td data-label="Dipesan"><?= (int) $ticket['sold'] ?></td>
                    <td data-label="Sisa"><?= max(0, (int) $ticket['quota'] - (int) $ticket['sold']) ?></td>
                    <td data-label="Aksi">
                        <div class="actions">
                            <a class="button secondary" href="tickets.php?edit=<?= (int) $ticket['id'] ?>">Edit</a>
                            <form method="POST" action="tickets.php" data-confirm="Yakin ingin menghapus kategori ini?">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                                <button type="submit" class="button danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="6" class="empty">Belum ada kategori tiket.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/admin-footer.php'; ?>
