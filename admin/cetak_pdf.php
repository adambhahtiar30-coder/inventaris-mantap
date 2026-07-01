<?php
session_start();

// 1. TAMBAHKAN PROTEKSI HALAMAN (Hanya Admin yang boleh lihat)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. PERBAIKAN PATH KONEKSI DATABASE
require_once '../config/db.php';

$id_barang = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 3. QUERY DATABASE DENGAN JOIN
$rows = [];
if ($id_barang > 0) {
    $query = "
        SELECT 
            peminjaman.tanggal_pinjam AS tanggal, 
            barang.nama_barang, 
            peminjaman.jumlah AS jumlah_barang, 
            users.nama AS nama_peminjam, 
            peminjaman.status AS status_kembali
        FROM peminjaman
        JOIN barang ON peminjaman.barang_id = barang.id
        JOIN users ON peminjaman.user_id = users.id
        WHERE peminjaman.barang_id = :id_barang
        ORDER BY peminjaman.tanggal_pinjam DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute(['id_barang' => $id_barang]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Laporan Peminjaman SMAN 1 Saradan</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #fff; }
        .header-container { display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 25px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        .header-container img { height: 80px; width: auto; }
        .header-text { text-align: center; }
        .header-text h1 { margin: 0; font-size: 28px; color: #000; }
        .header-text h4 { margin: 5px 0 0 0; font-size: 16px; color: #333; }
        .laporan-wrapper { position: relative; width: 100%; max-width: 1000px; margin: 0 auto; padding: 20px; background: #fff; }
        
        /* WATERMARK LOGO BESAR TRANSPARAN */
        .watermark-logo { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.10; z-index: 1; pointer-events: none; width: 70%; max-width: 500px; }
        
        .table-laporan { width: 100%; border-collapse: collapse; position: relative; z-index: 10; margin-top: 10px; }
        .table-laporan th, .table-laporan td { border: 1px solid #000; padding: 10px 8px; text-align: center; }
        
        /* HEADER MERAH PUTIH */
        .table-laporan th { background-color: #b30000 !important; color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; font-weight: bold; font-size: 14px; }
        .table-laporan td { font-size: 14px; background-color: rgba(255, 255, 255, 0.8); }
        
        @media print { @page { margin: 1.5cm; } body { margin: 0; } .watermark-logo { opacity: 0.10 !important; } .table-laporan th { background-color: #b30000 !important; color: white !important; } }
    </style>
</head>
<body>

    <div class="header-container">
        <!-- PERBAIKAN PATH LOGO (Naik 1 level keluar admin) -->
        <img src="../auth/LOGO%20SMARD_2.png" alt="Logo">
        <div class="header-text">
            <h1>Data Peminjam Barang</h1>
            <h4>SMAN 1 SARADAN</h4>
        </div>
    </div>

    <div class="laporan-wrapper">
        <!-- PERBAIKAN PATH WATERMARK -->
        <img class="watermark-logo" src="../auth/LOGO%20SMARD_2.png" alt="Watermark">

        <table class="table-laporan">
            <thead>
                <!-- HEADER UTAMA MERAH -->
                <tr>
                    <th colspan="6" style="font-size: 18px; padding: 15px 0; background-color: #b30000 !important; color: white !important; border: 1px solid #000;">Data Peminjam Barang SMA Negeri 1 Saradan</th>
                </tr>
                <!-- NAMA KOLOM -->
                <tr>
                    <th style="width: 6%;">NO</th>
                    <th style="width: 15%;">Tanggal</th>
                    <th style="width: 25%;">Nama Barang</th>
                    <th style="width: 15%;">Jumlah Barang</th>
                    <th style="width: 20%;">Nama Peminjam</th>
                    <th style="width: 19%;">Kembali atau Belum</th>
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
                        <td><?= htmlspecialchars($row['status_kembali']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Tampilan jika tidak ada data peminjaman -->
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; font-style: italic; color: #666;">
                            Belum ada data peminjaman untuk barang ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="footer-text" style="margin-top: 40px; font-size: 12px; color: #777; text-align: right;">
        Dicetak oleh Sistem Inventaris SMAN 1 Saradan
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => { window.print(); }, 500);
        });
        window.onafterprint = function() {
            window.close();
        };
    </script>
</body>
</html>