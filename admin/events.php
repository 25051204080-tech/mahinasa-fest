<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-helpers.php';

requireAdmin();

$statuses = ['draft' => 'Draf', 'published' => 'Tayang', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
$error = '';
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) (dbOne($conn, 'SELECT id FROM events ORDER BY id LIMIT 1')['id'] ?? 0);

    if (!csrfValid()) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';

    } elseif ($action === 'save') {
        $form = ['id' => $id];
        foreach (['title', 'description', 'event_date', 'start_time', 'end_time', 'location', 'status'] as $field) {
            $form[$field] = trim((string) ($_POST[$field] ?? ''));
        }

        $date = DateTime::createFromFormat('Y-m-d', $form['event_date']);
        $timePattern = '/^([01]\d|2[0-3]):[0-5]\d$/';

        if ($form['title'] === '' || mb_strlen($form['title']) > 150) {
            $error = 'Nama konser wajib diisi (maksimal 150 karakter).';
        } elseif (!$date || $date->format('Y-m-d') !== $form['event_date']) {
            $error = 'Tanggal konser tidak valid.';
        } elseif (!preg_match($timePattern, $form['start_time']) || !preg_match($timePattern, $form['end_time'])) {
            $error = 'Jam mulai dan jam selesai wajib diisi.';
        } elseif ($form['location'] === '' || mb_strlen($form['location']) > 255) {
            $error = 'Lokasi wajib diisi (maksimal 255 karakter).';
        } elseif (!isset($statuses[$form['status']])) {
            $error = 'Status tidak valid.';
        } else {
            $values = [
                $form['title'], $form['description'], $form['event_date'],
                $form['start_time'], $form['end_time'], $form['location'], $form['status'],
            ];

            if ($id > 0) {
                $values[] = $id;
                $sql = 'UPDATE events SET title = ?, description = ?, event_date = ?, start_time = ?,
                        end_time = ?, location = ?, status = ? WHERE id = ?';
            } else {
                $sql = 'INSERT INTO events (title, description, event_date, start_time, end_time, location, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?)';
            }

            mysqli_stmt_close(dbQuery($conn, $sql, $values));
            header('Location: events.php?success=1');
            exit;
        }
    }
}

if ($form === null) {
    $form = dbOne($conn, 'SELECT * FROM events ORDER BY id LIMIT 1');
}

$pageTitle = 'Info Konser';
$activeMenu = 'events';
require_once '../includes/admin-header.php';
?>

<?php if (isset($_GET['success'])): ?><div class="alert success">Data konser berhasil disimpan.</div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<section class="panel">
    <h2>Informasi Acara</h2>

    <form method="POST" action="events.php" class="form-grid">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">

        <label>Nama Konser
            <input type="text" name="title" maxlength="150" required value="<?= e($form['title'] ?? '') ?>">
        </label>
        <label>Lokasi
            <input type="text" name="location" maxlength="255" required value="<?= e($form['location'] ?? '') ?>">
        </label>
        <label>Tanggal
            <input type="date" name="event_date" required value="<?= e($form['event_date'] ?? '') ?>">
        </label>
        <label>Status
            <select name="status">
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= $value ?>" <?= ($form['status'] ?? 'draft') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jam Mulai
            <input type="time" name="start_time" required value="<?= e(substr($form['start_time'] ?? '', 0, 5)) ?>">
        </label>
        <label>Jam Selesai
            <input type="time" name="end_time" required value="<?= e(substr($form['end_time'] ?? '', 0, 5)) ?>">
        </label>
        <label class="full">Deskripsi
            <textarea name="description" rows="3"><?= e($form['description'] ?? '') ?></textarea>
        </label>

        <div class="actions full">
            <button type="submit" class="button">Simpan Perubahan</button>
        </div>
    </form>
</section>

<?php require_once '../includes/admin-footer.php'; ?>
