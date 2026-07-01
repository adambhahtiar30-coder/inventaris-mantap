<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. KONEKSI DATABASE
$host = 'localhost';
$db   = 'mantap_inventory';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
} catch (\PDOException $e) {
    $pdo = null;
}

$rows = [];
$id_barang = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 2. QUERY DATABASE DENGAN JOIN
try {
    if ($pdo && $id_barang > 0) {
        $query = "
            SELECT 
                peminjaman.tanggal_pinjam AS tanggal, 
                barang.nama_barang, 
                peminjaman.jumlah AS jumlah_barang, 
                users.name AS nama_peminjam, 
                peminjaman.status AS status_kembali
            FROM peminjaman
            JOIN barang ON peminjaman.id_barang = barang.id
            JOIN users ON peminjaman.user_id = users.id
            WHERE peminjaman.id_barang = :id_barang
            ORDER BY peminjaman.tanggal_pinjam DESC
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute(['id_barang' => $id_barang]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (\PDOException $e) {}

// 3. DATA DUMMY
if (empty($rows)) {
    $rows = [
        ['tanggal' => date('Y-m-d'), 'nama_barang' => 'LAPTOP ASUS G122 (Sampel)', 'jumlah_barang' => 2, 'nama_peminjam' => 'ACON ADMIN', 'status_kembali' => 'Belum'],
        ['tanggal' => date('Y-m-d', strtotime('-1 day')), 'nama_barang' => 'LAPTOP ASUS G122 (Sampel)', 'jumlah_barang' => 1, 'nama_peminjam' => 'Budi Santoso', 'status_kembali' => 'Sudah Kembali']
    ];
}

// 4. HEADER EXCEL
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Peminjaman_SMAN1_Saradan.xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body>

    <!-- TABEL LANGSUNG DI BARIS PERTAMA, TANPA JUDUL DI LUAR TABEL -->
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt;">
        <thead>
            <!-- BARIS PERTAMA: HEADER JUDUL BESAR MERAH -->
            <tr>
                <th colspan="6" style="background-color: #b30000; color: #ffffff; font-weight: bold; font-size: 16pt; text-align: center; padding: 12px; border: 1px solid #000;">
                    Data Peminjam Barang SMA Negeri 1 Saradan
                </th>
            </tr>
            <!-- BARIS KEDUA: NAMA KOLOM MERAH (Kolom sudah diperlebar) -->
            <tr>
                <th style="background-color: #b30000; color: #ffffff; border: 1px solid #000; text-align: center; width: 5%;">NO</th>
                <th style="background-color: #b30000; color: #ffffff; border: 1px solid #000; text-align: center; width: 15%;">Tanggal</th>
                <th style="background-color: #b30000; color: #ffffff; border: 1px solid #000; text-align: center; width: 30%;">Nama Barang</th>
                <th style="background-color: #b30000; color: #ffffff; border: 1px solid #000; text-align: center; width: 12%;">Jumlah Barang</th>
                <th style="background-color: #b30000; color: #ffffff; border: 1px solid #000; text-align: center; width: 23%;">Nama Peminjam</th>
                <th style="background-color: #b30000; color: #ffffff; border: 1px solid #000; text-align: center; width: 15%;">Kembali/Belum</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($rows as $row): ?>
            <tr>
                <td style="border: 1px solid #000; text-align: center;"><?= $no++; ?></td>
                <td style="border: 1px solid #000; text-align: center;"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td style="border: 1px solid #000; text-align: left; padding-left: 10px;"><?= htmlspecialchars($row['nama_barang']); ?></td>
                <td style="border: 1px solid #000; text-align: center;"><?= htmlspecialchars($row['jumlah_barang']); ?></td>
                <td style="border: 1px solid #000; text-align: left; padding-left: 10px;"><?= htmlspecialchars($row['nama_peminjam']); ?></td>
                <td style="border: 1px solid #000; text-align: center;"><?= htmlspecialchars($row['status_kembali']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <br>
    <!-- FOOTER KECIL DI BAWAH TABEL -->
    <table width="100%">
        <tr>
            <td style="font-size: 9pt; color: #555555; font-family: Arial, sans-serif; text-align: left;">
                *Diterbitkan oleh Sistem Inventaris SMAN 1 Saradan
            </td>
        </tr>
    </table>

</body>
</html>