# MAHINASA FEST

**MAHINASA FEST** merupakan sebuah website pemesanan tiket acara festival musik yang dikembangkan untuk mempermudah proses pengelolaan acara dan pemesanan tiket secara online. Website ini menyediakan informasi acara, daftar penampil, denah lokasi, pemesanan tiket, hingga tiket digital yang dilengkapi dengan QR Code.

Website ini memiliki dua jenis pengguna, yaitu pengunjung dan administrator. Pengunjung dapat melakukan pemesanan serta melihat tiket yang telah dibeli, sedangkan administrator dapat mengelola informasi acara, kategori tiket, pesanan, pengguna, dan melakukan validasi tiket melalui QR Code Scanner.

## Fitur Utama

### 1. Fitur Pengguna

- **Registrasi dan Login:** Pengguna dapat membuat akun dan masuk ke dalam website.
- **Informasi Acara:** Menampilkan informasi dan detail acara MAHINASA FEST.
- **Line Up:** Menampilkan daftar penampil atau pengisi acara.
- **Denah Lokasi:** Menampilkan denah area festival.
- **Pemesanan Tiket:** Pengguna dapat memilih kategori dan melakukan pemesanan tiket.
- **Tiket Digital:** Menampilkan tiket yang telah dipesan dalam bentuk digital dengan QR Code.
- **Pengiriman E-Ticket melalui Email:** Sistem mengirimkan e-ticket beserta lampiran tiket digital setelah pembayaran berhasil diverifikasi oleh administrator.
- **Profil Pengguna:** Pengguna dapat melihat dan mengelola informasi akun.
- **Riwayat Tiket:** Menampilkan daftar pemesanan dan status tiket pengguna.

### 2. Fitur Administrator

- **Dashboard Admin:** Menampilkan ringkasan informasi dan aktivitas pengelolaan acara.
- **Manajemen Acara:** Mengelola informasi acara.
- **Manajemen Tiket:** Mengelola kategori, harga, dan kuota tiket.
- **Manajemen Pesanan:** Melihat dan mengelola data pemesanan tiket.
- **Manajemen Pengguna:** Mengelola data pengguna yang terdaftar.
- **QR Code Scanner:** Melakukan pemindaian dan validasi tiket digital.
- **Ekspor Data:** Mengekspor data tiket dan pemesanan.

## Teknologi yang Digunakan

- **PHP 8.3:** Digunakan untuk pengembangan sisi backend.
- **MySQL:** Digunakan sebagai sistem pengelolaan basis data.
- **HTML5:** Digunakan untuk menyusun struktur halaman website.
- **CSS3:** Digunakan untuk mengatur tampilan dan desain website.
- **JavaScript:** Digunakan untuk menambahkan interaksi pada website.
- **Composer:** Digunakan untuk mengelola dependensi PHP.
- **Brevo API:** Digunakan untuk mendukung pengiriman email transaksional, termasuk e-ticket kepada pengguna.
- **cURL:** Digunakan untuk menghubungkan aplikasi dengan layanan Brevo API.
- **Docker:** Digunakan untuk membangun lingkungan aplikasi pada proses deployment.
- **Laragon:** Digunakan sebagai lingkungan pengembangan lokal.
- **Railway:** Digunakan sebagai platform deployment aplikasi dan database.

## Cara Menjalankan Website

Berikut merupakan langkah-langkah untuk menjalankan website MAHINASA FEST pada komputer lokal.

### 1. Clone Repository

Buka terminal dan jalankan perintah berikut:

```bash
git clone https://github.com/25051204080-tech/mahinasa-fest.git
```

### 2. Pindahkan Folder Project

Pastikan folder project berada di dalam direktori Laragon:

```text
C:\laragon\www\mahinasa-fest
```

### 3. Jalankan Laragon

Buka aplikasi Laragon, kemudian aktifkan layanan:

- Apache
- MySQL

### 4. Buat Database

1. Buka phpMyAdmin melalui `http://localhost/phpmyadmin`.
2. Buat database baru dengan nama:

```text
mahinasa_fest
```

3. Impor file SQL database project ke dalam database tersebut.

### 5. Konfigurasi Database

Buat atau sesuaikan file `config/database.php` dengan konfigurasi database lokal.

Contoh konfigurasi:

```php
<?php
$host = getenv('DB_HOST') ?: '127.0.0.1';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') !== false
    ? getenv('DB_PASSWORD')
    : '';
$database = getenv('DB_NAME') ?: 'mahinasa_fest';
$port = (int) (getenv('DB_PORT') ?: 3306);

$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database,
    $port
);

if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    http_response_code(500);
    exit("Koneksi database gagal.");
}

mysqli_set_charset($conn, "utf8mb4");
```

### 6. Instalasi Dependensi

Buka terminal pada direktori project, kemudian jalankan:

```bash
composer install
```

### 7. Konfigurasi Email

Untuk mengaktifkan fitur pengiriman e-ticket melalui Brevo API, siapkan API Key dari akun Brevo.

Tambahkan environment variable berikut pada konfigurasi lingkungan aplikasi:

```env
BREVO_API_KEY=isi_api_key_brevo
```

Gunakan API Key milik sendiri dan jangan membagikannya secara publik atau mengunggahnya ke repository GitHub.

### 8. Jalankan Website

Buka browser dan akses alamat berikut:

```text
http://localhost/mahinasa-fest
```

Website MAHINASA FEST siap dijalankan secara lokal.

## Deployment Website

Website MAHINASA FEST telah di-deploy menggunakan Railway.

**Link Website:**

https://mahinasa-fest-production.up.railway.app/

Deployment menggunakan PHP 8.3, Apache, Docker, dan database MySQL yang terhubung dengan aplikasi melalui environment variables.

Layanan Brevo API digunakan untuk mendukung pengiriman e-ticket melalui email.

## Screenshot Website

Berikut merupakan beberapa tampilan dari website MAHINASA FEST.

### 1. Halaman Utama

![Halaman Utama](docs/screenshots/homepage.png)

### 2. Informasi Acara dan Line Up

![Informasi Acara](docs/screenshots/event.png)

![Informasi Acara](docs/screenshots/event1.png)

### 3. Halaman Pemesanan Tiket

![Pemesanan Tiket](docs/screenshots/booking.png)

### 4. Tiket Digital

![Tiket Digital](docs/screenshots/digital-ticket.png)

### 5. Dashboard Administrator

![Dashboard Admin](docs/screenshots/admin-dashboard.png)

### 6. QR Code Scanner

![QR Code Scanner](docs/screenshots/qr-scanner.png)

## Informasi Proyek

- **Nama Proyek:** MAHINASA FEST
- **Jenis Proyek:** Website Pemesanan Tiket Festival Musik
- **Bahasa Pemrograman:** PHP, JavaScript
- **Basis Data:** MySQL
- **Layanan Email:** Brevo API
- **Lingkungan Pengembangan:** Laragon
- **Platform Deployment:** Railway

---

Dikembangkan sebagai bagian dari proyek akademik.
