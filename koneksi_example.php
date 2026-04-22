<?php
// ============================================================
// KONFIGURASI DATABASE - TEMPLATE
// Salin file ini menjadi koneksi.php dan sesuaikan isinya
// JANGAN upload koneksi.php ke GitHub!
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Kosong untuk XAMPP default
define('DB_NAME', 'voting_bps');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
?>
