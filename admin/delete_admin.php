<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: auth/login.php");
    exit();
}

require_once 'config/db.php';

$id = intval($_GET['id']);

// Hapus Admin dari database (Pastikan jangan sampai menghapus diri sendiri jika sedang login)
if ($id != $_SESSION['user_id']) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'");
    $stmt->execute([$id]);
    $_SESSION['flash_message'] = "Akun Admin berhasil dihapus.";
    $_SESSION['flash_type'] = "success";
} else {
    $_SESSION['flash_message'] = "Anda tidak bisa menghapus akun Anda sendiri yang sedang login!";
    $_SESSION['flash_type'] = "danger";
}

header("Location: data_admin.php");
exit();
?>