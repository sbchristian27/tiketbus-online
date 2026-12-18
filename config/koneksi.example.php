<?php
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Untuk lokal XAMPP: 'http://localhost/tiketbus/'
// Untuk hosting root: '/' atau 'https://domain-kamu/'
define('BASE_URL', 'http://localhost/tiketbus/');

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_tiketbus';
$port = 3306;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db, $port);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Koneksi DB gagal: ' . $e->getMessage());
    http_response_code(500);
    die('Sistem sedang mengalami gangguan koneksi.');
}