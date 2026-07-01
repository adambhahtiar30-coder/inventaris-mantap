<?php
require_once 'config/db.php';

// Ambil ID barang dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Query mengambil 1 data spesifik berdasarkan ID
$stmt = $pdo->prepare("SELECT * FROM barang WHERE id = :id");
$stmt->execute([':id' => $id]);
$barang = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika data tidak ditemukan
if (!$barang) {
    die("<h3 style='text-align:center; margin-top:50px;'>Data barang dengan ID $id tidak ditemukan.</h3>");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Detail Barang Masuk</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #fff; }
        
        /* HEADER ATAS (Logo & Judul) */
        .header-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }
        .header-container img { height: 80px; width: auto; }
        .header-text { text-align: center; }
        .header-text h1 { margin: 0; font-size: 28px; color: #000; }
        .header-text h4 { margin: 5px 0 0 0; font-size: 16px; color: #333; }

        /* WRAPPER UNTUK WATERMARK */
        .laporan-wrapper {
            position: relative;
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
        }

        /* WATERMARK LOGO BESAR TRANSPARAN */
        .watermark-logo {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.10; /* Transparansi sangat tipis */
            z-index: 1;
            pointer-events: none; /* Agar tidak mengganggu klik */
            width: 70%;
            max-width: 500px;
        }

        /* TABEL DATA (1 BARIS) */
        .table-laporan {
            width: 100%;
            border-collapse: collapse;
            position: relative;
            z-index: 10; /* Agar tabel berada di atas watermark */
            margin-top: 10px;
        }
        .table-laporan th, .table-laporan td {
            border: 1px solid #000;
            padding: 10px 8px;
            text-align: center;
        }
        .table-laporan th {
            background-color: #b30000 !important; /* Merah */
            color: white !important;
            -webkit-print-color-adjust: exact; /* Agar warna merah tetap muncul saat diprint */
            print-color-adjust: exact;
            font-weight: bold;
            font-size: 14px;
        }
        .table-laporan td {
            font-size: 14px;
            background-color: rgba(255, 255, 255, 0.8);
        }

        /* SCRIPT OTOMATIS PRINT SAAT HALAMAN DIBUKA */
        @media print {
            @page { margin: 1.5cm; }
            body { margin: 0; }
            .watermark-logo { opacity: 0.10 !important; }
            .table-laporan th { background-color: #b30000 !important; color: white !important; }
        }
    </style>
</head>
<body>

    <div class="header-container">
        <img src="auth/LOGO%20SMARD_2.png" alt="Logo">
        <div class="header-text">
            <h1>Data Barang Masuk</h1>
            <h4>SMAN 1 SARADAN</h4>
        </div>
    </div>

    <div class="laporan-wrapper">
        <!-- WATERMARK LOGO DI TENGAH -->
        <img class="watermark-logo" src="auth/LOGO%20SMARD_2.png" alt="Watermark">

        <!-- TABEL 1 BARIS -->
        <table class="table-laporan">
            <thead>
                <tr>
                    <th style="width: 8%;">NO</th>
                    <th style="width: 15%;">Tanggal</th>
                    <th style="width: 25%;">Nama Barang</th>
                    <th style="width: 15%;">Kondisi</th>
                    <th style="width: 12%;">Jumlah</th>
                    <th style="width: 25%;">Nama Upload</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td><?= date('d-m-Y', strtotime($barang['tanggal_masuk'])); ?></td>
                    <td style="text-align: left; padding-left: 15px;"><?= htmlspecialchars($barang['nama_barang']); ?></td>
                    <td><?= htmlspecialchars($barang['kondisi']); ?></td>
                    <td><?= htmlspecialchars($barang['jumlah']); ?></td>
                    <td style="text-align: left; padding-left: 15px;"><?= htmlspecialchars($barang['nama_uploader']); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <script>
        // Begitu halaman ini dibuka, otomatis memunculkan jendela Print Preview
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => { window.print(); }, 500);
        });
        
        // Setelah user menekan Print atau Cancel, tab akan menutup sendiri
        window.onafterprint = function() {
            window.close();
        };
    </script>
</body>
</html>