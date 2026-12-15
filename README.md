# MAHINASA FEST

**MAHINASA FEST** merupakan website pemesanan tiket acara festival musik yang dikembangkan untuk mempermudah proses pengelolaan acara dan pemesanan tiket secara online. Website ini menyediakan informasi acara, daftar penampil, denah lokasi, pemesanan tiket, hingga tiket digital yang dilengkapi dengan QR Code.

Website ini memiliki dua jenis pengguna, yaitu pengunjung dan administrator. Pengunjung dapat melakukan registrasi, login, pemesanan tiket, serta melihat tiket yang telah dibeli. Administrator dapat mengelola informasi acara, kategori tiket, pesanan, pengguna, dan melakukan validasi tiket melalui QR Code Scanner.

## Fitur Utama

### 1. Fitur Pengguna

- **Registrasi:** Pengguna dapat membuat akun baru menggunakan formulir pendaftaran.
- **Login Email dan Password:** Pengguna dapat masuk menggunakan email dan password yang telah terdaftar.
- **Google Login:** Pengguna dapat masuk atau mendaftar menggunakan akun Google melalui Google OAuth 2.0.
- **Pengaitan Akun Google:** Sistem mendukung pengaitan akun Google dengan akun pengguna lama berdasarkan email yang telah terverifikasi.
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
- **Login Administrator:** Administrator menggunakan autentikasi email dan password. Fitur Google Login hanya tersedia untuk pengunjung.

## Teknologi yang Digunakan

- **PHP 8.3:** Digunakan untuk pengembangan sisi backend.
- **MySQL:** Digunakan sebagai sistem pengelolaan basis data.
- **HTML5:** Digunakan untuk menyusun struktur halaman website.
- **CSS3:** Digunakan untuk mengatur tampilan dan desain website.
- **JavaScript:** Digunakan untuk menambahkan interaksi pada website.
- **Composer:** Digunakan untuk mengelola dependensi PHP.
- **Google OAuth 2.0:** Digunakan untuk autentikasi pengguna melalui akun Google.
- **Google API Client:** Library PHP untuk mengintegrasikan layanan autentikasi Google.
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

Pastikan tabel `users` memiliki kolom `google_id` untuk menyimpan identitas akun Google yang terhubung.

Jika kolom tersebut belum tersedia, jalankan:

```sql
ALTER TABLE users
ADD COLUMN google_id VARCHAR(255) NULL UNIQUE;
```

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

Perintah tersebut akan menginstal seluruh library yang dibutuhkan aplikasi, termasuk Google API Client.

### 7. Konfigurasi Google Login

Untuk mengaktifkan fitur Google Login, siapkan OAuth Client melalui Google Cloud Console.

Buat OAuth Client dengan tipe **Web Application**, kemudian atur alamat berikut.

**Authorized JavaScript origins untuk localhost:**

```text
http://localhost
```

**Authorized redirect URI untuk localhost:**

```text
http://localhost/mahinasa-fest/process/google-callback.php
```

Untuk deployment Railway, tambahkan juga:

```text
https://mahinasa-fest-production.up.railway.app
```

**Authorized redirect URI Railway:**

```text
https://mahinasa-fest-production.up.railway.app/process/google-callback.php
```

Buat file `.env` pada direktori utama project untuk menyimpan kredensial Google:

```env
GOOGLE_CLIENT_ID=isi_client_id_google
GOOGLE_CLIENT_SECRET=isi_client_secret_google
```

Gunakan Client ID dan Client Secret milik sendiri. Jangan membagikan kredensial tersebut atau mengunggah file `.env` ke repository GitHub.

Pastikan akun Google yang digunakan telah mendapatkan izin akses apabila aplikasi masih berada dalam mode pengujian.

### 8. Konfigurasi Email

Untuk mengaktifkan fitur pengiriman e-ticket melalui Brevo API, siapkan API Key dari akun Brevo.

Tambahkan environment variable berikut:

```env
BREVO_API_KEY=isi_api_key_brevo
```

Gunakan API Key milik sendiri dan jangan membagikannya secara publik atau mengunggahnya ke repository GitHub.

### 9. Jalankan Website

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

Layanan Brevo API digunakan untuk mendukung pengiriman e-ticket melalui email, sedangkan Google OAuth 2.0 digunakan untuk autentikasi pengunjung.

### Environment Variables Railway

Tambahkan variabel berikut pada service PHP aplikasi di Railway:

```env
DB_HOST=isi_host_database
DB_USER=isi_username_database
DB_PASSWORD=isi_password_database
DB_NAME=isi_nama_database
DB_PORT=isi_port_database

BREVO_API_KEY=isi_api_key_brevo

GOOGLE_CLIENT_ID=isi_client_id_google
GOOGLE_CLIENT_SECRET=isi_client_secret_google
```

Sesuaikan nilai database dengan kredensial MySQL Railway. Jangan memasukkan kredensial rahasia ke dalam repository.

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
- **Autentikasi:** Email dan Password, Google OAuth 2.0
- **Layanan Email:** Brevo API
- **Lingkungan Pengembangan:** Laragon
- **Platform Deployment:** Railway
- **Repository:** https://github.com/25051204080-tech/mahinasa-fest
- **Website:** https://mahinasa-fest-production.up.railway.app/

---

Dikembangkan sebagai bagian dari proyek akademik.
