<?php
require_once '../config/db.php';
session_start();

// 1. CEK LOGIN & ROLE (Wajib untuk keamanan)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT b.*, u.nama AS nama_admin FROM barang b 
        LEFT JOIN users u ON b.nama_uploader = u.nama 
        WHERE 1=1";
$params = [];
if (!empty($search)) {
    $sql .= " AND (b.nama_barang LIKE :search OR b.nama_uploader LIKE :search)";
    $params[':search'] = "%$search%";
}
$sql .= " ORDER BY b.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. HEADER UNTUK DOWNLOAD EXCEL
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Barang_Masuk_SMAN1.xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<table border="1" cellpadding="5" cellspacing="0" style="border-collapse: collapse;">
    <tr style="background: #b30000; color: white; font-weight: bold;">
        <th>NO</th><th>Tanggal</th><th>Nama Barang</th><th>Kondisi</th><th>Jumlah</th><th>Nama Upload</th>
    </tr>
    <?php $no=1; foreach($rows as $r): ?>
    <tr>
        <td><?= $no++; ?></td>
        <td><?= date('d-m-Y', strtotime($r['tanggal_masuk'])); ?></td>
        <td><?= htmlspecialchars($r['nama_barang']); ?></td>
        <td><?= htmlspecialchars($r['kondisi']); ?></td>
        <td><?= $r['jumlah']; ?></td>
        <td><?= htmlspecialchars($r['nama_admin'] ?? $r['nama_uploader']); ?></td>
    </tr>
    <?php endforeach; ?>
</table>