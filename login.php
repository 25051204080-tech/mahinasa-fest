<?php
$selected_role = $_GET['role'] ?? 'user';

if (!in_array($selected_role, ['admin', 'user'], true)) {
    $selected_role = 'user';
}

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
    <title>Login - MAHINASA FEST</title>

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
            max-width: 400px;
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
            margin-bottom: 30px;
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

        .admin-note {
            text-align: center;
            color: #aaa1bd;
            font-size: 13px;
            margin-bottom: 25px;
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

        .admin-access {
            text-align: center;
            margin-top: 22px;
            font-size: 12px;
        }

        .admin-access a {
            color: #857a98;
            text-decoration: none;
        }

        .admin-access a:hover {
            color: #b99aee;
        }

        .error, .success {
            padding: 11px;
            border-radius: 7px;
            margin-bottom: 18px;
            font-size: 13px;
            text-align: center;
        }

        .error {
            background: rgba(220, 38, 38, .12);
            color: #fca5a5;
            border: 1px solid rgba(248, 113, 113, .2);
        }

        .success {
            background: rgba(34, 197, 94, .1);
            color: #86efac;
            border: 1px solid rgba(74, 222, 128, .2);
        }
        
        .google-button {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 12px;

                width: 100%;
                padding: 13px 16px;
                margin: 25px 0 20px;

                background: #ffffff;
                color: #333333;
                border: none;
                border-radius: 8px;

                font-size: 15px;
                font-weight: bold;
                text-decoration: none;

                transition: .2s;
            }

            .google-button:hover {
                background: #eeeeee;
            }

            .google-button img {
                width: 22px;
                height: 22px;
                object-fit: contain;
                display: block;
            }

            .auth-divider {
                display: flex;
                align-items: center;
                gap: 15px;

                margin: 20px 0;
                color: #aaa1bd;
                font-size: 12px;
            }

            .auth-divider::before,
            .auth-divider::after {
                content: "";
                flex: 1;
                height: 1px;
                background: #493c59;
            }


        @media (max-width: 480px) {
            .auth-box {
                padding: 28px 22px;
            }

            .brand-logo {
                width: 85px;
            }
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

        <?php if ($selected_role === 'admin'): ?>

            <h2>Administrator Login</h2>
            <p class="admin-note">
                Halaman khusus pengelola MAHINASA FEST.
            </p>

        <?php else: ?>

            <h2>Welcome Back!</h2>
            <p class="admin-note">
            </p>

        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] === 'google'): ?>
            <div class="error">
                Login Google gagal. Silakan coba kembali.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
            <div class="success">
                Registrasi berhasil! Silakan login.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] !== 'google'): ?>
            <div class="error">
                <?php
                if ($_GET['error'] === 'empty') {
                    echo "Email dan password wajib diisi.";
                } elseif ($_GET['error'] === 'role') {
                    echo "Akun tidak memiliki akses untuk login melalui halaman ini.";
                } else {
                    echo "Email atau password salah.";
                }
                ?>
            </div>
        <?php endif; ?>
        <?php if ($selected_role === 'user'): ?>
            <a href="process/google-login.php?action=login" class="google-button">
                <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg"
                    alt="Google">
                Lanjutkan dengan Google
            </a>

            <div class="auth-divider">ATAU</div>
        <?php endif; ?>

        <form action="process/login-process.php" method="POST">

            <input type="hidden" name="login_role"
                   value="<?= htmlspecialchars($selected_role) ?>">

            <div class="form-group">
                <label>Email</label>
                <input type="email"
                       name="email"
                       placeholder="Masukkan email kamu"
                       autocomplete="email"
                       required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password"
                       name="password"
                       placeholder="Masukkan password"
                       autocomplete="current-password"
                       required>
            </div>

            <button type="submit" class="login-button">
                LOGIN
            </button>

        </form>

        <?php if ($selected_role === 'user'): ?>

            <p class="auth-footer">
                Belum punya akun?
                <a href="register.php">Daftar sekarang</a>
            </p>

            <div class="admin-access">
                <a href="login.php?role=admin">
                    Login khusus administrator
                </a>
            </div>

        <?php else: ?>

            <p class="auth-footer">
                <a href="login.php">← Kembali ke login peserta</a>
            </p>

        <?php endif; ?>

    </div>
</div>

</body>
</html>