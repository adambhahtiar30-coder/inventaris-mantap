<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Akses ditolak.");
}

require_once 'config/db.php';

$id = intval($_GET['id']);
// Balik status (1 jadi 0, 0 jadi 1)
$stmt = $pdo->prepare("UPDATE users SET status = NOT status WHERE id = ?");
$stmt->execute([$id]);

header("Location: data_user.php");
exit();
?>