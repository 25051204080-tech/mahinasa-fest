
<?php
require_once 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: user/dashboard.php");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MAHINASA FEST</title>

    <link rel="stylesheet" href="assets/css/landing.css">
</head>

<body>

    <main class="landing" style="
    min-height: 100vh;
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
">
    <section class="landing-content" style="
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    ">
            <p class="eyebrow">
                THE BIGGEST FESTIVAL EXPERIENCE
            </p>

            <h1>
                MAHINASA <span>FEST</span>
            </h1>

            <p class="event-date">
                20 Desember 2026
            </p>
            <br>

            <div class="landing-actions">

                <a href="login.php?role=user" class="btn-primary">
                    Masuk sekarang
                </a>

                <a href="register.php" class="btn-register">
                    Belum punya akun? Daftar
                </a>

            </div>

        </section>

    </main>

</body>
</html>
