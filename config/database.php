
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
