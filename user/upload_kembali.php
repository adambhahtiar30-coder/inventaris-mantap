<?php
session_start();

// 1. SESSION AUTHENTICATION & PROTEKSI
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. KONEKSI DATABASE (PDO)
require_once '../config/db.php';

// 3. MENANGKAP ID PEMINJAMAN DARI URL
$id_peminjaman = isset($_GET['id']) ? intval($_GET['id']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Pengembalian Barang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* --- TEMA WARNA & BACKGROUND GARIS MELENGKUNG --- */
        body { 
            background-color: #4dd0e1; 
            /* Membuat garis melengkung putih menggunakan SVG */
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100%25' height='100%25'%3E%3Cpath d='M0,100 C200,200 400,50 600,150 C800,250 1000,100 1200,200 L1200,0 L0,0 Z' fill='none' stroke='rgba(255,255,255,0.3)' stroke-width='2'/%3E%3Cpath d='M-100,50 C100,150 300,0 500,100 C700,200 900,50 1100,150 L1100,0 L-100,0 Z' fill='none' stroke='rgba(255,255,255,0.2)' stroke-width='2'/%3E%3C/svg%3E");
            background-size: cover;
            background-position: center;
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* --- KONTANER UTAMA --- */
        .form-container { 
            width: 90%; max-width: 900px; margin: 40px auto; text-align: center; 
            position: relative; padding: 20px;
        }
        
        .logo-center { width: 80px; height: auto; margin-bottom: 15px; }
        .form-container h1 { 
            font-size: 32px; font-weight: 700; margin-bottom: 40px; color: #0a1e3f; 
            letter-spacing: 1px;
        }

        /* --- GRID FORM 2 KOLOM SIMETRIS --- */
        .grid-form { 
            display: grid; grid-template-columns: 1fr 1fr; gap: 25px 35px; text-align: left; 
        }
        
        .input-group { display: flex; flex-direction: column; }
        .input-group label { 
            font-size: 16px; font-weight: 600; margin-bottom: 8px; color: #0a1e3f; 
            margin-left: 5px;
        }

        /* --- STYLING INPUT (Putih, tanpa border) --- */
        .grid-form input[type="text"], 
        .grid-form input[type="date"] { 
            background: #ffffff; border: none; padding: 12px 15px; font-size: 15px; 
            width: 100%; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-radius: 4px; outline: none;
        }
        .input-italic { font-style: italic; }
        
        /* --- WRAPPER INPUT DATE DENGAN IKON KALENDER --- */
        .date-wrapper { position: relative; width: 100%; }
        .date-wrapper input[type="date"] { width: 100%; padding-right: 45px; }
        .date-wrapper i { 
            position: absolute; right: 15px; top: 50%; transform: translateY(-50%); 
            color: #111; font-size: 18px; pointer-events: none; 
        }

        /* --- AREA UPLOAD FOTO (Ikon Awan) --- */
        .upload-zone-box { margin-top: 0px; }
        .custom-file-upload { 
    display: flex; flex-direction: column; 
    align-items: flex-start; /* Agar rata kiri sesuai coretan garis vertikal biru */
    justify-content: center; 
    background: transparent; cursor: pointer; 
    padding: 0 0 10px 0; /* Hapus padding atas (20px), sisakan bawah 10px saja */
    text-align: left; 
    width: 100%;
}
        .custom-file-upload i { 
            font-size: 60px; color: #000000; margin-bottom: 5px; 
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));
        }
        .custom-file-upload span { font-size: 14px; font-weight: 600; color: #000000; }

        /* --- TOMBOL UPLOAD (Kiri bawah) --- */
       .btn-submit-white { 
    background-color: #ffffff; color: #000000; border: none; 
    padding: 10px 35px; /* Dikecilkan lebarnya, tidak full width */
    font-weight: 700; font-size: 15px; 
    cursor: pointer; border-radius: 4px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); 
    transition: 0.2s; 
    margin-top: 12px; /* Naik sedikit, tidak terdorong jauh ke bawah */
    align-self: flex-start; /* Menempel di sisi kiri form */
    letter-spacing: 0.5px;
}
        .btn-submit-white:hover { background-color: #f5f5f5; transform: translateY(-2px); }

        /* --- RESPONSIVE (Mobile) --- */
        @media (max-width: 768px) {
            .grid-form { grid-template-columns: 1fr; gap: 20px; }
            .btn-submit-white { width: 100%; }
        }
    </style>
</head>
<body>

    <div class="form-container">
        <!-- HEADER: LOGO & JUDUL -->
        <div class="header-form">
            <img src="../auth/LOGO%20SMARD_2.png" class="logo-center" alt="SMAN 1 Saradan">
            <h1>Upload Pengembalian Barang</h1>
        </div>

        <!-- FORM UPLOAD -->
        <!-- Action mengarah ke file backend yang akan kita buat setelah ini -->
        <form action="proses_upload_kembali.php" method="POST" enctype="multipart/form-data" class="grid-form">
            
            <!-- Input Hidden untuk ID Peminjaman -->
            <input type="hidden" name="id_peminjaman" value="<?= $id_peminjaman; ?>">
            
            <!-- BARIS 1 - KOLOM KIRI -->
            <div class="input-group">
                <label>Nama pengembalian</label>
                <input type="text" name="nama_pengembali" placeholder="Daniel" required class="input-italic" value="<?= htmlspecialchars($_SESSION['nama'] ?? ''); ?>">
            </div>

            <!-- BARIS 1 - KOLOM KANAN -->
            <div class="input-group">
                <label>Nama Penerima</label>
                <input type="text" name="nama_penerima" placeholder="Gallego" required>
            </div>

            <!-- BARIS 2 - KOLOM KIRI (Tanggal + Tombol Upload) -->
            <div class="input-group">
                <label>Tanggal</label>
                <div class="date-wrapper">
                    <input type="date" name="tanggal_kembali" value="<?= date('Y-m-d'); ?>" required>
                    <i class="fa-regular fa-calendar"></i>
                </div>
                
                <!-- Tombol Upload diletakkan di kolom kiri bawah -->
                <button type="submit" class="btn-submit-white">Upload</button>
            </div>

            <!-- BARIS 2 - KOLOM KANAN (Upload Foto) -->
            <div class="input-group upload-zone-box">
                <label class="invisible-label" style="color: transparent;">Upload Foto</label>
                <label for="file-upload" class="custom-file-upload">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <span>upload foto</span>
                </label>
                <input id="file-upload" type="file" name="foto_bukti" accept="image/*" required style="display:none;">
            </div>

        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>