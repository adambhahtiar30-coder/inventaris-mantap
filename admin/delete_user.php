<?php
session_start();

// PERBAIKAN PATH 1: Redirect jika tidak login (Naik satu tingkat)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// PERBAIKAN PATH 2: Koneksi Database (Naik satu tingkat)
require_once '../config/db.php';

$id = intval($_GET['id']);

// Logika Hapus User (Sudah Benar)
// (Karena tabel `peminjaman` punya ON DELETE CASCADE, data pinjaman user ini otomatis ikut terhapus)
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
$stmt->execute([$id]);

// Redirect kembali ke halaman Data User (Berada di folder yang sama, jadi path-nya sudah benar)
header("Location: data_user.php");
exit();
?>