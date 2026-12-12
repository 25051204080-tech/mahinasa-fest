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

- **PHP:** Digunakan untuk pengembangan sisi backend.
- **MySQL:** Digunakan sebagai sistem pengelolaan basis data.
- **HTML5:** Digunakan untuk menyusun struktur halaman website.
- **CSS3:** Digunakan untuk mengatur tampilan dan desain website.
- **JavaScript:** Digunakan untuk menambahkan interaksi pada website.
- **Composer:** Digunakan untuk mengelola dependensi PHP.
- **PHPMailer:** Digunakan untuk mendukung pengiriman email.
- **Laragon:** Digunakan sebagai lingkungan pengembangan lokal.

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

$host = "localhost";
$username = "root";
$password = "";
$database = "mahinasa_fest";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

?>
```

### 6. Instalasi Dependensi

Buka terminal pada direktori project, kemudian jalankan:

```bash
composer install
```

### 7. Jalankan Website

Buka browser dan akses alamat berikut:

```text
http://localhost/mahinasa-fest
```

Website MAHINASA FEST siap dijalankan secara lokal.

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
- **Lingkungan Pengembangan:** Laragon

---

Dikembangkan sebagai bagian dari proyek akademik.
