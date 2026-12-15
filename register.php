<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . ($_SESSION['role'] === 'admin'
        ? 'admin/index.php'
        : 'user/dashboard.php'));
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MAHINASA FEST</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;

            background:
                linear-gradient(rgba(10, 7, 20, .55), rgba(10, 7, 20, .65)),
                url('assets/images/latar.png') center/cover no-repeat;
        }

        .auth-container {
            width: 100%;
            max-width: 430px;
        }

        .auth-box {
            background: rgba(17, 12, 29, .88);
            padding: 35px;
            border: 1px solid rgba(167, 139, 250, .2);
            border-radius: 16px;
            backdrop-filter: blur(8px);
        }

        .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .brand-logo {
            width: 100px;
            height: auto;
            object-fit: contain;
            margin-bottom: 12px;
        }

        .brand p {
            color: #aaa1bd;
            font-size: 12px;
            letter-spacing: .5px;
        }

        .auth-box h2 {
            text-align: center;
            color: #f5f3ff;
            font-size: 22px;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #aaa1bd;
            font-size: 13px;
            margin-bottom: 25px;
        }

        form {
            width: 100%;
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

            background: #1c172b;
            border: 1px solid #352747;
            border-radius: 8px;

            color: white;
            font-size: 14px;
            outline: none;
            transition: .2s;
        }

        .form-group input::placeholder {
            color: #80758f;
        }

        .form-group input:focus {
            border-color: #9670d8;
        }

        .login-button {
            width: 100%;
            padding: 13px;
            margin-top: 5px;

            background: #7546b8;
            color: white;

            border: none;
            border-radius: 8px;

            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        .login-button:hover {
            background: #8658c9;
        }

        .auth-footer {
            text-align: center;
            font-size: 13px;
            color: #aaa1bd;
            margin-top: 22px;
        }

        .auth-footer a {
            color: #b99aee;
            text-decoration: none;
            font-weight: bold;
        }

        .auth-footer a:hover {
            color: #d3b8ff;
        }

        @media (max-width: 480px) {
            .auth-box {
                padding: 28px 22px;
            }

            .brand-logo {
                width: 85px;
            }
        }
        .google-button {
            width: 100%;
            padding: 12px;
            margin-top: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            background: white;
            color: #333;
            border: none;
            border-radius: 8px;

            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .google-button:hover {
            background: #eee;
        }

        .google-button img {
            width: 19px;
            height: 19px;
        }

        .auth-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0;
            color: #aaa1bd;
            font-size: 12px;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #493b5d;
        }
    </style>
</head>

<body>

<div class="auth-container">
    <div class="auth-box">

        <div class="brand">
            <img src="assets/images/logo1.png"
                 alt="MAHINASA FEST"
                 class="brand-logo">
        </div>

        <h2>Create Account</h2>

        <p class="subtitle">
            Buat akun untuk mulai memesan tiket.
        </p>

        <a href="process/google-login.php?action=login" class="google-button">
            <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg"
                alt="Google">
            Daftar dengan Google
        </a>

        <div class="auth-divider">ATAU</div>

        <form action="process/register-process.php" method="POST">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text"
                       name="name"
                       placeholder="Nama lengkap"
                       maxlength="100"
                       autocomplete="name"
                       required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email"
                       name="email"
                       placeholder="Email aktif"
                       maxlength="100"
                       autocomplete="email"
                       required>
            </div>

            <div class="form-group">
                <label>Nomor Telepon</label>
                <input type="tel"
                       name="phone"
                       placeholder="08xxxxxxxxxx"
                       maxlength="20"
                       autocomplete="tel">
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
                       autocomplete="new-password"
                       required>
            </div>

            <button type="submit" class="login-button">
                DAFTAR SEKARANG
            </button>

        </form>

        <p class="auth-footer">
            Sudah punya akun?
            <a href="login.php">Login di sini</a>
        </p>

    </div>
</div>

</body>
</html>