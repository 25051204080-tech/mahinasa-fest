<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireUser();

$events_query = mysqli_query(
    $conn,
    "SELECT * FROM events
     WHERE status = 'published'
     ORDER BY event_date ASC"
);

$events = [];

if ($events_query) {
    while ($event = mysqli_fetch_assoc($events_query)) {
        $events[] = $event;
    }
}

$tickets_query = mysqli_query(
    $conn,
    "SELECT ticket_types.*, events.title AS event_title,
            events.event_date, events.location
     FROM ticket_types
     JOIN events ON ticket_types.event_id = events.id
     WHERE events.status = 'published'
     ORDER BY ticket_types.price ASC"
);

$tickets = [];

if ($tickets_query) {
    while ($ticket = mysqli_fetch_assoc($tickets_query)) {
        $tickets[] = $ticket;
    }
}

function formatRupiah($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }

    return date('d F Y', strtotime($tanggal));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MAHINASA FEST - Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="user-dashboard">


<header class="navbar user-navbar">
    <button
        type="button"
        class="user-menu-toggle"
        id="userMenuToggle"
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

    <nav class="nav-menu" id="userNavMenu">
        <a href="#about">About</a>
        <a href="#lineup">Line Up</a>
        <a href="#denah">Denah</a>
        <a href="#tickets">Pesan Tiket</a>
        <a href="profile.php">Profile</a>
        <a href="../process/logout.php" class="logout-btn">Logout</a>
    </nav>
</header>

<div
    class="user-menu-overlay"
    id="userMenuOverlay"
    aria-hidden="true"
></div>

<section class="hero">
    <div class="hero-content">
        <span class="hero-label">THE BIGGEST FESTIVAL EXPERIENCE</span>

        <h1>MAHINASA <span>FEST</span></h1>

        <div class="hero-date">20 Desember 2026</div>

        <a href="#tickets" class="hero-button">
            PESAN TIKET SEKARANG
        </a>
    </div>
</section>

<section class="about-section" id="about">
    <div class="section-heading">
        <h2>Tentang MAHINASA FEST</h2>
    <div class="description">
        <p>
            MAHINASA FEST merupakan festival hiburan yang menghadirkan
            perpaduan antara musik, pertunjukan, dan pengalaman kebersamaan
            dalam satu rangkaian acara. Mengusung semangat perayaan dan
            kreativitas, MAHINASA FEST menjadi ruang bagi para penikmat
            musik untuk berkumpul, menikmati penampilan spesial, serta
            menciptakan momen berkesan bersama.
        </p>

        <p>
            Dengan menghadirkan konser musik sebagai salah satu daya tarik
            utama, pengunjung akan disuguhkan penampilan dari guest star,
            musisi, dan berbagai pertunjukan menarik yang siap menghidupkan
            suasana. Mulai dari alunan musik yang menemani setiap momen
            hingga kemeriahan panggung utama, setiap bagian acara dirancang
            untuk memberikan pengalaman festival yang penuh energi.
        </p>

        <p>
            Tidak hanya menjadi tempat menikmati musik, MAHINASA FEST juga
            menghadirkan suasana yang mempertemukan berbagai kalangan
            melalui hiburan, interaksi, dan semangat kebersamaan. Setiap
            penampilan, setiap lagu, dan setiap momen menjadi bagian dari
            pengalaman yang ingin terus dikenang.
        </p>

        <p class="about-closing">
            Rasakan atmosfernya, nikmati musiknya, dan jadilah bagian dari
            kemeriahan MAHINASA FEST!
        </p>
    </div>
</section>
    <br>
    <br>
    <br>


<section class="lineup-section" id="lineup">
    <div class="section-heading">
        <h2>Line Up</h2>
    </div>

    <div class="guest-grid">

        <div class="guest-item">
            <img src="../assets/images/tulus.webp"
                 alt="Tulus"
                 class="guest-image">
        </div>

        <div class="guest-item">
            <img src="../assets/images/hindia.webp"
                 alt="Hindia"
                 class="guest-image">
        </div>

        <div class="guest-item">
            <img src="../assets/images/upcoming.webp"
                 alt="Coming Soon"
                 class="guest-image">
        </div>

    </div>
</section>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>

<section class="denah-section" id="denah">
    <div class="section-heading">
        <h2>Denah Acara</h2>
    </div>

    <div class="denah-container">
        <img
            src="../assets/images/layoutvenue.jpg"
            alt="Denah MAHINASA FEST"
        >
    </div>
</section>
    <br>
    <br>
    <br>


<section class="ticket-section" id="tickets">
    <div class="section-heading">
        <h2>Pilih Tiketmu</h2>
    </div>

    <div class="ticket-grid">

        <?php if (!empty($tickets)): ?>

            <?php
            $ticketImages = [
                '../assets/images/ticket-1.webp',
                '../assets/images/ticket-2.webp',
                '../assets/images/ticket-3.webp'
            ];
            ?>

            <?php foreach ($tickets as $index => $ticket): ?>

                <div class="ticket-item">

                    <img
                        src="<?= $ticketImages[$index] ?? '../assets/images/ticket-1.webp' ?>"
                        alt="<?= htmlspecialchars($ticket['ticket_name']) ?>"
                        class="ticket-image"
                    >

                    <div class="ticket-action">

                        <span class="ticket-quota">
                            Kuota:
                            <?= max(
                                0,
                                (int) $ticket['quota'] - (int) $ticket['sold']
                            ) ?>
                            tiket
                        </span>

                        <?php if ((int) $ticket['quota'] > (int) $ticket['sold']): ?>

                            <a
                                href="../booking.php?ticket_id=<?= (int) $ticket['id'] ?>"
                                class="ticket-button"
                            >
                                Pesan Tiket
                            </a>

                        <?php else: ?>

                            <button class="ticket-button sold-out" disabled>
                                Sold Out
                            </button>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-ticket">
                <p>Belum ada kategori tiket yang tersedia.</p>
            </div>

        <?php endif; ?>

    </div>
</section>
<br>
<br>
<br>

<footer class="footer">
    <h2>MAHINASA FEST</h2>
    <p>
        &copy; <?= date('Y') ?> MAHINASA FEST
    </p>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('userMenuToggle');
    const overlay = document.getElementById('userMenuOverlay');
    const menu = document.getElementById('userNavMenu');

    if (!toggle || !overlay || !menu) {
        console.error('Elemen navbar user tidak ditemukan.');
        return;
    }

    function openMenu() {
        document.body.classList.add('user-menu-open');
        toggle.setAttribute('aria-expanded', 'true');
    }

    function closeMenu() {
        document.body.classList.remove('user-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function (event) {
        event.stopPropagation();

        if (document.body.classList.contains('user-menu-open')) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    overlay.addEventListener('click', closeMenu);

    menu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });
});
</script>

</body>
</html>
