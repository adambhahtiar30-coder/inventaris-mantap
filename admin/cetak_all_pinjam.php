<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

// 1. AMBIL FILTER YANG SAMA SEPERTI DI HALAMAN WEB
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_kondisi = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

// 2. QUERY MENGAMBIL SEMUA DATA (Sesuai filter)
$sql = "SELECT 
            p.tanggal_pinjam AS tanggal, 
            b.nama_barang, 
            p.jumlah AS jumlah_barang, 
            u.nama AS nama_peminjam, 
            p.status AS status_kembali
        FROM peminjaman p 
        JOIN barang b ON p.barang_id = b.id 
        JOIN users u ON p.user_id = u.id 
        WHERE 1=1";

$params = [];

if (!empty($search)) {
    $sql .= " AND (b.nama_barang LIKE :search OR u.nama LIKE :search)";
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

// 3. URL LOGO AGAR 100% MUNCUL
$logo_url = 'http://mantap.test/auth/LOGO%20SMARD_2.png';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Laporan Peminjaman SMAN 1 Saradan</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 10px; background: #fff; }
        .header-container { display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 25px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        .header-container img { height: 80px; width: auto; }
        .header-text { text-align: center; }
        .header-text h1 { margin: 0; font-size: 28px; color: #000; }
        .header-text h4 { margin: 5px 0 0 0; font-size: 16px; color: #333; }
        .laporan-wrapper { position: relative; width: 100%; max-width: 1000px; margin: 0 auto; padding: 10px; background: #fff; }
        
        /* WATERMARK LOGO BESAR TRANSPARAN */
        .watermark-logo { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.10; z-index: 1; pointer-events: none; width: 70%; max-width: 500px; }
        
        .table-laporan { width: 100%; border-collapse: collapse; position: relative; z-index: 10; margin-top: 10px; }
        .table-laporan th, .table-laporan td { border: 1px solid #000; padding: 8px 6px; text-align: center; }
        
        .table-laporan th { background-color: #b30000 !important; color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; font-weight: bold; font-size: 13px; }
        .table-laporan td { font-size: 12px; }
        
        @media print { @page { margin: 1cm; } body { margin: 0; } .watermark-logo { opacity: 0.10 !important; } .table-laporan th { background-color: #b30000 !important; color: white !important; } }
    </style>
</head>
<body>

    <div class="header-container">
        <img src="<?= $logo_url; ?>" alt="Logo">
        <div class="header-text">
            <h1>Data Peminjam Barang</h1>
            <h4>SMAN 1 SARADAN</h4>
        </div>
    </div>

    <div class="laporan-wrapper">
        <img class="watermark-logo" src="<?= $logo_url; ?>" alt="Watermark">

        <table class="table-laporan">
            <thead>
                <tr>
                    <th colspan="6" style="font-size: 16px; padding: 12px 0; background-color: #b30000 !important; color: white !important; border: 1px solid #000;">Data Peminjam Barang SMA Negeri 1 Saradan</th>
                </tr>
                <tr>
                    <th style="width: 6%;">NO</th>
                    <th style="width: 15%;">Tanggal</th>
                    <th style="width: 25%;">Nama Barang</th>
                    <th style="width: 15%;">Jumlah</th>
                    <th style="width: 20%;">Nama Peminjam</th>
                    <th style="width: 19%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php $no = 1; foreach ($rows as $row): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                        <td style="text-align: left;"><?= htmlspecialchars($row['nama_barang']); ?></td>
                        <td><?= htmlspecialchars($row['jumlah_barang']); ?></td>
                        <td style="text-align: left;"><?= htmlspecialchars($row['nama_peminjam']); ?></td>
                        <td>
                            <?php 
                            $status = htmlspecialchars($row['status_kembali']);
                            if ($status == 'Dipinjam') echo 'BELUM';
                            elseif ($status == 'pending') echo 'Menunggu Verifikasi';
                            elseif ($status == 'Kembali') echo 'Selesai';
                            else echo $status;
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; font-style: italic; color: #666;">
                            Belum ada data peminjaman yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="footer-text" style="margin-top: 30px; font-size: 12px; color: #777; text-align: right;">
        Dicetak oleh Sistem Inventaris SMAN 1 Saradan pada <?= date('d-m-Y H:i:s'); ?>
    </div>

</body>
</html>