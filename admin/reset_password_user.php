<?php
session_start();

// PERBAIKAN PATH 1: Redirect Login (Naik satu tingkat)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// PERBAIKAN PATH 2: Koneksi Database (Naik satu tingkat)
require_once '../config/db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    $password_baru = "123456";
    $hashed_password = password_hash($password_baru, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'user'");
    if ($stmt->execute([$hashed_password, $id])) {
        $_SESSION['flash_message'] = "Password akun telah berhasil di-reset menjadi: <b>$password_baru</b>";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "Gagal mereset password user!";
        $_SESSION['flash_type'] = "danger";
    }
} else {
    $_SESSION['flash_message'] = "ID user tidak valid!";
    $_SESSION['flash_type'] = "danger";
}

// Redirect kembali ke halaman Data User (Path sudah benar karena berada di folder yang sama)
header("Location: data_user.php");
exit();
?>