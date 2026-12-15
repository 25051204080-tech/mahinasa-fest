<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pending = $_SESSION['google_pending_registration'] ?? null;

if (!$pending || empty($pending['google_id']) || empty($pending['email'])) {
    header('Location: register.php');
    exit;
}

if (empty($_SESSION['google_registration_csrf'])) {
    $_SESSION['google_registration_csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lengkapi Registrasi - MAHINASA FEST</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background:
                linear-gradient(rgba(10,7,20,.55), rgba(10,7,20,.65)),
                url('assets/images/latar.png') center/cover no-repeat;
        }

        .container {
            width: 100%;
            max-width: 460px;
        }

        .box {
            background: rgba(17,12,29,.94);
            padding: 35px;
            border: 1px solid rgba(167,139,250,.2);
            border-radius: 16px;
        }

        h2 {
            color: #f5f3ff;
            text-align: center;
            margin-bottom: 10px;
        }

        .description {
            color: #aaa1bd;
            text-align: center;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .form-group { margin-bottom: 18px; }

        label {
            display: block;
            color: #e4dcf7;
            font-size: 13px;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 12px;
            background: #1c172b;
            border: 1px solid #352747;
            border-radius: 8px;
            color: white;
            font-size: 14px;
        }

        input[readonly] {
            opacity: .75;
            cursor: not-allowed;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #7546b8;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover { background: #8658c9; }

        .note {
            color: #aaa1bd;
            font-size: 12px;
            text-align: center;
            margin-top: 18px;
        }

        .note a {
            color: #b99aee;
            text-decoration: none;
        }

        @media (max-width: 480px) {
            .box { padding: 28px 22px; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="box">
        <h2>Lengkapi Registrasi</h2>

        <p class="description">
            Satu langkah lagi! Lengkapi informasi akun MAHINASA FEST kamu.
        </p>


        <?php if (isset($_GET['error'])): ?>
            <div style="color:#fca5a5; text-align:center; margin-bottom:15px; font-size:13px;">
                <?php
                if ($_GET['error'] === 'empty') {
                    echo 'Semua kolom wajib diisi.';
                } elseif ($_GET['error'] === 'password') {
                    echo 'Password minimal 8 karakter.';
                } elseif ($_GET['error'] === 'confirm') {
                    echo 'Konfirmasi password tidak cocok.';
                } elseif ($_GET['error'] === 'phone') {
                    echo 'Nomor HP terlalu panjang.';
                }
                ?>
            </div>
        <?php endif; ?>


        <form action="process/complete-google-registration-process.php"
              method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['google_registration_csrf']) ?>">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text"
                       value="<?= htmlspecialchars($pending['name']) ?>"
                       readonly>
            </div>

            <div class="form-group">
                <label>Email Google</label>
                <input type="email"
                       value="<?= htmlspecialchars($pending['email']) ?>"
                       readonly>
            </div>

            <div class="form-group">
                <label>Nomor HP</label>
                <input type="tel"
                       name="phone"
                       placeholder="08xxxxxxxxxx"
                       maxlength="20"
                       required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password"
                       name="password"
                       placeholder="Minimal 8 karakter"
                       minlength="8"
                       autocomplete="new-password"
                       required>
            </div>

            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input type="password"
                       name="confirm_password"
                       placeholder="Ulangi password"
                       minlength="8"
                       autocomplete="new-password"
                       required>
            </div>

            <button type="submit">DAFTAR SEKARANG</button>
        </form>

        <p class="note">
            Data Google kamu sudah terverifikasi.
            <br>
            <a href="process/cancel-google-registration.php">
                Batalkan registrasi
            </a>
        </p>
    </div>
</div>

</body>
</html>
