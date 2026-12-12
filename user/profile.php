<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireUser();

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$success = '';
$error = '';

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, email, phone, password FROM users WHERE id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama atau format email tidak valid.';
    } elseif ($new_password !== '' && $current_password === '') {
        $error = 'Masukkan password saat ini untuk mengganti password.';
    } elseif (
        $new_password !== '' &&
        !password_verify($current_password, $user['password'])
    ) {
        $error = 'Password saat ini tidak sesuai.';
    } elseif ($new_password !== '' && strlen($new_password) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    } elseif ($new_password !== '' && $new_password !== $confirm_password) {
        $error = 'Konfirmasi password baru tidak cocok.';
    } else {
        $email_stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1"
        );

        mysqli_stmt_bind_param($email_stmt, "si", $email, $user_id);
        mysqli_stmt_execute($email_stmt);
        $email_exists = mysqli_fetch_assoc(mysqli_stmt_get_result($email_stmt));
        mysqli_stmt_close($email_stmt);

        if ($email_exists) {
            $error = 'Email sudah digunakan oleh akun lain.';
        } else {
            if ($new_password !== '') {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                $update_stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET name = ?, email = ?, phone = ?, password = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "ssssi",
                    $name,
                    $email,
                    $phone,
                    $hashed_password,
                    $user_id
                );
            } else {
                $update_stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET name = ?, email = ?, phone = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "sssi",
                    $name,
                    $email,
                    $phone,
                    $user_id
                );
            }

            if (mysqli_stmt_execute($update_stmt)) {
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;

                mysqli_stmt_close($update_stmt);

                header("Location: profile.php?success=1");
                exit;
            } else {
                $error = 'Gagal memperbarui profil. Silakan coba kembali.';
                mysqli_stmt_close($update_stmt);
            }
        }
    }

    $user['name'] = $name;
    $user['email'] = $email;
    $user['phone'] = $phone;
}

if (isset($_GET['success'])) {
    $success = 'Profil berhasil diperbarui.';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - MAHINASA FEST</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: Arial, sans-serif;
            color: #f5f3ff;
            background:
                linear-gradient(rgba(10, 7, 20, .88), rgba(10, 7, 20, .92)),
                url('../assets/images/latar.png') center/cover fixed no-repeat;
        }

        a {
            text-decoration: none;
        }

        .navbar {
            width: 100%;
            padding: 17px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(17, 12, 29, .94);
            border-bottom: 1px solid rgba(167, 139, 250, .18);
            backdrop-filter: blur(10px);
        }

        .logo {
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }

        .logo img {
            width: 62px;
            height: auto;
            object-fit: contain;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .nav-links a {
            color: #d8d0e6;
            font-size: 13px;
            transition: color .2s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #b99aee;
        }

        .nav-links .logout-link {
            color: #d99a9a;
        }

        .nav-links .logout-link:hover {
            color: #ffb4b4;
        }

        .page-header {
            padding: 55px 9% 30px;
        }

        .page-header span {
            color: #b99aee;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1.8px;
        }

        .page-header h1 {
            margin: 10px 0;
            color: #f5f3ff;
            font-size: 32px;
        }

        .page-header p {
            color: #aaa1bd;
            font-size: 13px;
            line-height: 1.8;
        }
        .profile-layout {
            width: 82%;
            max-width: 850px;
            margin: 0 auto;
            padding-bottom: 70px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .profile-box,
        .side-card {
            padding: 27px;
            background: rgba(17, 12, 29, .9);
            border: 1px solid rgba(167, 139, 250, .22);
            border-radius: 12px;
            backdrop-filter: blur(8px);
        }

        .profile-box h2,
        .side-card h2 {
            margin-bottom: 8px;
            color: #f5f3ff;
            font-size: 20px;
        }

        .box-description {
            margin-bottom: 25px;
            color: #aaa1bd;
            font-size: 13px;
            line-height: 1.7;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #e4dcf7;
            font-size: 13px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            color: #fff;
            background: #1c172b;
            border: 1px solid #352747;
            border-radius: 8px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            outline: none;
            transition: border-color .2s;
        }

        .form-group input::placeholder {
            color: #80758f;
        }

        .form-group input:focus {
            border-color: #9670d8;
        }

        .form-divider {
            height: 1px;
            margin: 25px 0;
            background: rgba(167, 139, 250, .2);
            border: 0;
        }

        .password-heading {
            margin-bottom: 7px;
            color: #f5f3ff;
            font-size: 16px;
        }

        .password-note {
            margin-bottom: 20px;
            color: #aaa1bd;
            font-size: 12px;
            line-height: 1.7;
        }

        .save-button {
            width: 100%;
            padding: 13px;
            margin-top: 5px;
            color: #fff;
            background: #7546b8;
            border: 0;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            transition: background .2s;
        }

        .save-button:hover {
            background: #8658c9;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 7px;
            font-size: 13px;
            line-height: 1.6;
        }

        .success {
            color: #86efac;
            background: rgba(34, 197, 94, .1);
            border: 1px solid rgba(74, 222, 128, .2);
        }

        .error {
            color: #fca5a5;
            background: rgba(220, 38, 38, .12);
            border: 1px solid rgba(248, 113, 113, .2);
        }

        .side-card {
            margin-bottom: 18px;
        }

        .side-card p {
            margin: 10px 0 18px;
            color: #aaa1bd;
            font-size: 13px;
            line-height: 1.8;
        }

        .side-button {
            display: block;
            width: 100%;
            padding: 12px 15px;
            color: #fff;
            background: #7546b8;
            border: 1px solid #9670d8;
            border-radius: 8px;
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            transition: .2s;
        }

        .side-button:hover {
            background: #8658c9;
        }

        .my-tickets-card {
            width: 100%;
        }

        .footer {
            padding: 26px 15px;
            color: #aaa1bd;
            background: rgba(17, 12, 29, .96);
            border-top: 1px solid rgba(167, 139, 250, .15);
            text-align: center;
            font-size: 12px;
            line-height: 1.8;
        }

        .footer strong {
            color: #c8a8f4;
            letter-spacing: 1px;
        }

        @media (max-width: 900px) {
            .navbar {
                padding: 16px 5%;
                flex-direction: column;
            }

            .nav-links {
                justify-content: center;
                flex-wrap: wrap;
                gap: 17px;
            }

            .profile-layout {
                width: 88%;
            }
        }

        @media (max-width: 520px) {
            .logo img {
                width: 55px;
            }

            .nav-links {
                gap: 12px 16px;
            }

            .nav-links a {
                font-size: 11px;
            }

            .page-header {
                padding: 40px 6% 25px;
            }

            .page-header h1 {
                font-size: 27px;
            }

            .profile-layout {
                width: 88%;
            }

            .profile-box,
            .side-card {
                padding: 21px;
            }
        }

    /* PROFILE MOBILE HAMBURGER */
    .profile-page .user-menu-toggle,
    .profile-page .user-menu-overlay {
        display: none;
    }

    @media (max-width: 768px) {
        .profile-page .profile-navbar {
            position: sticky !important;
            top: 0 !important;
            z-index: 9002 !important;
            height: 82px;
            min-height: 82px;
            padding: 0 60px;
            display: flex;
            flex-direction: row;
            justify-content: center;
            align-items: center;
            background: rgba(17, 12, 29, .98);
        }

        .profile-page .user-menu-toggle {
            display: flex;
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 46px;
            min-width: 46px;
            height: 46px;
            padding: 8px;
            margin: 0;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 6px;
            background: #7546b8;
            border: none;
            border-radius: 9px;
            cursor: pointer;
            z-index: 9010;
        }

        .profile-page .user-menu-toggle span {
            display: block;
            width: 26px;
            height: 3px;
            background: white;
            border-radius: 5px;
        }

        .profile-page .profile-navbar .logo img {
            width: 58px;
            height: 58px;
            object-fit: contain;
        }

        .profile-page .profile-navbar .nav-links {
            display: flex;
            position: fixed;
            top: 0;
            left: 0;
            width: min(82vw, 320px);
            height: 100vh;
            height: 100dvh;
            padding: 100px 22px 30px;
            margin: 0;
            flex-direction: column;
            align-items: stretch;
            justify-content: flex-start;
            gap: 0;
            overflow-y: auto;
            background: #211832;
            box-shadow: 8px 0 25px rgba(0,0,0,.4);
            transform: translateX(-105%);
            visibility: hidden;
            transition: transform .3s ease, visibility .3s ease;
            z-index: 9005;
        }

        .profile-page .profile-navbar .nav-links a {
            display: block;
            width: 100%;
            padding: 17px 12px;
            color: #fff;
            font-size: 16px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,.1);
        }

        .profile-page .profile-navbar .nav-links a.active {
            color: #c58aff;
            background: rgba(155,91,220,.15);
        }

        .profile-page .profile-navbar .nav-links .logout-link {
            margin-top: 15px;
            color: #ff8aab;
            background: rgba(155,91,220,.2);
        }

        .profile-page .user-menu-overlay {
            display: block;
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            padding: 0;
            margin: 0;
            border: 0;
            background: rgba(0,0,0,.65);
            opacity: 0;
            visibility: hidden;
            z-index: 9001;
        }

        .profile-page.user-menu-open .profile-navbar .nav-links {
            transform: translateX(0);
            visibility: visible;
        }

        .profile-page.user-menu-open .user-menu-overlay {
            opacity: 1;
            visibility: visible;
        }

        .profile-page.user-menu-open {
            overflow: hidden;
        }
    }

    </style>
</head>

<body class="profile-page">


<header class="navbar profile-navbar">
    <button
        type="button"
        class="user-menu-toggle"
        id="profileMenuToggle"
        aria-label="Buka menu"
        aria-expanded="false"
    >
        <span></span>
        <span></span>
        <span></span>
    </button>

    <a href="dashboard.php" class="logo">
        <img src="../assets/images/logo1.png" alt="MAHINASA FEST">
    </a>

    <nav class="nav-links" id="profileNavMenu">
        <a href="dashboard.php#about">About</a>
        <a href="dashboard.php#lineup">Line Up</a>
        <a href="dashboard.php#denah">Denah</a>
        <a href="dashboard.php#tickets">Pesan Tiket</a>
        <a href="profile.php" class="active">Profile</a>
        <a href="../process/logout.php" class="logout-link">Logout</a>
    </nav>
</header>

<div
    class="user-menu-overlay"
    id="profileMenuOverlay"
></div>

<header class="page-header">
    <span>MY ACCOUNT</span>
    <h1>Profile</h1>
</header>

<main class="profile-layout">

    <section class="profile-box">
        <h2>Informasi Profil</h2>
        <p class="box-description">
        </p>

        <?php if ($success): ?>
            <div class="message success">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="profile.php">
            <div class="form-group">
                <label for="name">Nama Lengkap</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="100"
                    value="<?= htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Masukkan nama lengkap"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Masukkan email aktif"
                    required
                >
            </div>

            <div class="form-group">
                <label for="phone">Nomor HP</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="20"
                    value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Masukkan nomor telepon"
                >
            </div>

            <hr class="form-divider">

            <h3 class="password-heading">Ubah Password</h3>
            <p class="password-note">
               
            </p>

            <div class="form-group">
                <label for="current_password">Password Saat Ini</label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    placeholder="Masukkan password saat ini"
                >
            </div>

            <div class="form-group">
                <label for="new_password">Password Baru</label>
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password Baru</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Ulangi password baru"
                >
            </div>

            <button type="submit" class="save-button">
                SIMPAN PERUBAHAN
            </button>
        </form>
    </section>

    <section class="side-card my-tickets-card">
        <h2>My Tickets</h2>
        <p>
            Lihat daftar tiket yang sudah kamu pesan dan informasi
            pemesanan MAHINASA FEST.
        </p>
        <a href="my-tickets.php" class="side-button">
            LIHAT TIKET SAYA
        </a>
    </section>

</main>

<footer class="footer">
    <strong>MAHINASA FEST</strong>
    <p>© <?= date('Y') ?> MAHINASA FEST</p>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('profileMenuToggle');
    const overlay = document.getElementById('profileMenuOverlay');
    const menu = document.getElementById('profileNavMenu');

    if (!toggle || !overlay || !menu) return;

    function openMenu() {
        document.body.classList.add('user-menu-open');
        toggle.setAttribute('aria-expanded', 'true');
    }

    function closeMenu() {
        document.body.classList.remove('user-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function () {
        document.body.classList.contains('user-menu-open')
            ? closeMenu()
            : openMenu();
    });

    overlay.addEventListener('click', closeMenu);

    menu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMenu();
    });
});
</script>
</body>
</html>
