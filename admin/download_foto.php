<?php
require_once 'config/db.php';
$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT gambar FROM barang WHERE id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if ($data && file_exists($data['gambar'])) {
    $path = $data['gambar'];
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'.basename($path).'"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
} else {
    die("Gambar tidak ditemukan.");
}