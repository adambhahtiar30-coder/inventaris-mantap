<?php
session_start();

// 1. PROTEKSI HALAMAN (Hanya Admin yang boleh mengakses)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. PERBAIKAN PATH KONEKSI DATABASE (Naik satu tingkat keluar admin)
require_once '../config/db.php';

// 3. AMBIL FILTER PENCARIAN DARI URL
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_kondisi = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

// 4. QUERY MENGAMBIL DATA (Sesuai filter)
$sql = "SELECT 
            p.tanggal_pinjam, 
            p.jumlah AS jumlah_pinjam, 
            p.status, 
            b.nama_barang, 
            b.kondisi, 
            users.nama AS nama_peminjam
        FROM peminjaman p
        JOIN barang b ON p.barang_id = b.id
        JOIN users ON p.user_id = users.id
        WHERE 1=1";

$params = [];

if (!empty($search)) {
    $sql .= " AND (b.nama_barang LIKE :search OR users.nama LIKE :search)";
    $params[':search'] = "%$search%";
}
if (!empty($filter_kondisi)) {
    $sql .= " AND b.kondisi = :kondisi";
    $params[':kondisi'] = $filter_kondisi;
}
if (!empty($filter_status)) {
    $sql .= " AND p.status = :status";
    $params[':status'] = $filter_status;
}

$sql .= " ORDER BY p.tanggal_pinjam DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 5. HEADER UNTUK DOWNLOAD EXCEL
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Peminjaman_SMAN1.xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<table border="1" cellpadding="5" cellspacing="0" style="border-collapse: collapse;">
    <tr style="background: #b30000; color: white; font-weight: bold;">
        <th>NO</th>
        <th>Tanggal Pinjam</th>
        <th>Nama Barang</th>
        <th>Kondisi</th>
        <th>Jumlah</th>
        <th>Nama Peminjam</th>
        <th>Status</th>
    </tr>
    <?php $no=1; foreach($rows as $r): ?>
    <tr>
        <td><?= $no++; ?></td>
        <td><?= date('d-m-Y', strtotime($r['tanggal_pinjam'])); ?></td>
        <td><?= htmlspecialchars($r['nama_barang']); ?></td>
        <td><?= htmlspecialchars($r['kondisi']); ?></td>
        <td><?= $r['jumlah_pinjam']; ?></td>
        <td><?= htmlspecialchars($r['nama_peminjam']); ?></td>
        <td><?= htmlspecialchars($r['status']); ?></td>
    </tr>
    <?php endforeach; ?>
</table>