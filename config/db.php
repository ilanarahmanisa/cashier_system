<?php
// config/db.php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'dashboard_wifi';

// Membuat koneksi
$conn = new mysqli($host, $user, $password, $dbname);

// Periksa koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
// index.php
?>