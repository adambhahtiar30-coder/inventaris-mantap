<?php
// config/db.php
$host = 'localhost';
$db   = 'mantap_inventory';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (\PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>