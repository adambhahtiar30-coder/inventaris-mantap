<?php
session_start();

// 1. PROTEKSI HALAMAN (Hanya User yang login)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. KONEKSI DB (PAKAI __DIR__ AGAR TAHAN BANTING SEPERTI ADMIN)
$db_path = __DIR__ . '/../config/db.php';
if (!file_exists($db_path)) {
    die("Koneksi database gagal! File db.php tidak ditemukan.");
}
require_once $db_path;

$id_user = $_SESSION['user_id'];

// 3. AMBIL SEMUA DATA PEMINJAMAN MILIK USER INI
$sql = "SELECT 
            p.tanggal_pinjam, 
            p.tanggal_kembali, 
            p.status, 
            b.nama_barang, 
            b.kondisi, 
            p.jumlah 
        FROM peminjaman p 
        JOIN barang b ON p.barang_id = b.id 
        WHERE p.user_id = :user_id 
        ORDER BY p.tanggal_pinjam DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $id_user]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- URL LOGO (SAMA PERSIS SEPERTI ADMIN) ---
$logo_url = 'http://mantap.test/auth/LOGO%20SMARD_2.png';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Peminjaman Saya</title>
    <style>
        @page { size: portrait; margin: 1.5cm; }
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #fff; }
        .header-container { display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 25px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        .header-container img { height: 70px; width: auto; }
        .header-text { text-align: center; }
        .header-text h1 { margin: 0; font-size: 26px; color: #000; }
        .header-text h4 { margin: 5px 0 0 0; font-size: 16px; color: #333; }

        .laporan-wrapper { position: relative; width: 100%; max-width: 1000px; margin: 0 auto; padding: 20px; background: #fff; min-height: 70vh; }
        .watermark-logo { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.10; z-index: 1; pointer-events: none; width: 50%; max-width: 350px; }
        .table-laporan { position: relative; z-index: 10; width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table-laporan th, .table-laporan td { border: 1px solid #000; padding: 8px 6px; text-align: center; }
        .table-laporan th { background-color: #b30000 !important; color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; font-weight: bold; font-size: 14px; }
        .table-laporan td { font-size: 13px; }
        
        .footer { margin-top: 30px; text-align: right; font-size: 12px; color: #777; }

        @media print { 
            body { margin: 0; } 
            .watermark-logo { position: fixed !important; top: 50%; left: 50%; transform: translate(-50%, -50%) !important; opacity: 0.10 !important; } 
            .table-laporan th { background-color: #b30000 !important; color: white !important; } 
            .laporan-wrapper { min-height: auto; } 
        }
    </style>
</head>
<body>

    <div class="header-container">
        <img src="<?= $logo_url; ?>" alt="Logo">
        <div class="header-text">
            <h1>Laporan Peminjaman Saya</h1>
            <h4>SMAN 1 SARADAN</h4>
        </div>
    </div>

    <div class="laporan-wrapper">
        <img class="watermark-logo" src="<?= $logo_url; ?>" alt="Watermark">

        <table class="table-laporan">
            <thead>
                <tr>
                    <th colspan="6" style="font-size: 16px; padding: 12px 0; background-color: #b30000 !important; color: white !important; border: 1px solid #000;">Riwayat Peminjaman Saya</th>
                </tr>
                <tr>
                    <th style="width: 6%;">NO</th>
                    <th style="width: 15%;">Tanggal Pinjam</th>
                    <th style="width: 25%;">Nama Barang</th>
                    <th style="width: 12%;">Kondisi</th>
                    <th style="width: 10%;">Jumlah</th>
                    <th style="width: 32%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php $no = 1; foreach ($rows as $r): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= date('d-m-Y', strtotime($r['tanggal_pinjam'])); ?></td>
                        <td style="text-align: left;"><?= htmlspecialchars($r['nama_barang']); ?></td>
                        <td><?= htmlspecialchars($r['kondisi']); ?></td>
                        <td><?= $r['jumlah']; ?></td>
                        <td>
                            <?php 
                            $status = htmlspecialchars($r['status']);
                            if ($status == 'Dipinjam') echo 'Belum Kembali';
                            elseif ($status == 'pending') echo 'Menunggu Verifikasi Admin';
                            elseif ($status == 'Kembali') echo 'Selesai';
                            else echo $status;
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; font-style: italic; color: #666;">
                            Kamu belum memiliki data peminjaman.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="footer">
        Dicetak oleh Sistem Inventaris SMAN 1 Saradan pada <?= date('d-m-Y H:i:s'); ?>
    </div>

    <!-- AUTO PRINT SEPERTI ADMIN -->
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