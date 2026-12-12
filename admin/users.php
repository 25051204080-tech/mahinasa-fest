<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/admin-helpers.php';
requireAdmin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int) ($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? '';

    if (!csrfValid()) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } elseif ($user_id < 1 || !in_array($role, ['admin', 'user'], true)) {
        $error = 'Data pengguna tidak valid.';
    } elseif ($user_id === (int) $_SESSION['user_id']) {
        $error = 'Kamu tidak dapat mengubah role akun sendiri.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET role = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "si", $role, $user_id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: users.php?success=1");
            exit;
        }

        $error = 'Gagal mengubah role pengguna.';
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$like = '%' . addcslashes($q, '%_\\') . '%';
$total = dbOne($conn, 'SELECT COUNT(*) AS total FROM users WHERE name LIKE ? OR email LIKE ?', [$like, $like])['total'];
$pagination = paginate($total);
$users = dbAll(
    $conn,
    'SELECT id, name, email, phone, role, created_at FROM users
     WHERE name LIKE ? OR email LIKE ?
     ORDER BY created_at DESC, id DESC
     LIMIT ' . $pagination['perPage'] . ' OFFSET ' . $pagination['offset'],
    [$like, $like]
);

$pageTitle = 'Pengguna';
$activeMenu = 'users';
$searchPage = 'users.php';
require_once '../includes/admin-header.php';
?>

<?php if (isset($_GET['success'])): ?><div class="alert success">Role pengguna berhasil diperbarui.</div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<div class="table-card">
    <table>
        <thead>
            <tr><th>Nama</th><th>Email</th><th>Nomor HP</th><th>Role</th><th>Tanggal Daftar</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td data-label="Nama"><strong><?= e($user['name']) ?></strong></td>
                <td data-label="Email"><?= e($user['email']) ?></td>
                <td data-label="Nomor HP"><?= e($user['phone'] ?: '-') ?></td>
                <td data-label="Role"><span class="badge <?= $user['role'] === 'admin' ? 'warning' : '' ?>"><?= e(ucfirst($user['role'])) ?></span></td>
                <td data-label="Terdaftar"><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                <td data-label="Aksi">
                    <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                        <form method="POST" action="users.php" class="actions" data-confirm="Ubah role pengguna ini?">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                            <select name="role" aria-label="Role">
                                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                            <button type="submit" class="button">Simpan</button>
                        </form>
                    <?php else: ?>
                        <span class="badge">Akun kamu</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="6" class="empty">Pengguna tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php
renderPagination($pagination, count($users));
require_once '../includes/admin-footer.php';
?>
