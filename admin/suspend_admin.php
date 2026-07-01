<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: auth/login.php");
    exit();
}

require_once 'config/db.php';

$id = intval($_GET['id']);

// Balik status (1 jadi 0, 0 jadi 1), hanya untuk role admin
$stmt = $pdo->prepare("UPDATE users SET status = NOT status WHERE id = ? AND role = 'admin'");
$stmt->execute([$id]);

// Kirim notifikasi ke halaman Data Admin
$_SESSION['flash_message'] = "Status akun Admin telah berhasil diubah!";
$_SESSION['flash_type'] = "success";

header("Location: data_admin.php");
exit();
?>