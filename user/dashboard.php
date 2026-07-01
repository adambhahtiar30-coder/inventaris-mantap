<?php
session_start();

// 1. PROTEKSI SESI
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. KONEKSI DATABASE
$db_path = __DIR__ . '/../config/db.php';
if (!file_exists($db_path)) {
    die("Koneksi database gagal: File db.php tidak ditemukan.");
}
require_once $db_path;

$id_user_login = $_SESSION['user_id'];
$nama_user = $_SESSION['nama'];

// 3. QUERY STATISTIK
$queryTotal = $pdo->query("SELECT COUNT(*) as total FROM barang")->fetch();
$queryPinjam = $pdo->prepare("SELECT COUNT(*) as total FROM peminjaman WHERE user_id = ? AND status = 'Dipinjam'");
$queryPinjam->execute([$id_user_login]);
$totalPinjam = $queryPinjam->fetch();

// 4. QUERY GRID BARANG & SEARCH
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sqlBarang = "SELECT * FROM barang";
if (!empty($search)) {
    $sqlBarang .= " WHERE (nama_barang LIKE :search OR kondisi LIKE :search)";
}
$sqlBarang .= " ORDER BY id DESC";

$stmtBarang = $pdo->prepare($sqlBarang);
if (!empty($search)) {
    $stmtBarang->execute([':search' => "%$search%"]);
} else {
    $stmtBarang->execute();
}
$barangList = $stmtBarang->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-sidebar: #a1e3ee; --bg-navbar: #0a4da2; --bg-content: #7ce3e7; }
        body { background-color: var(--bg-content); font-family: sans-serif; overflow-x: hidden; }
        
        /* SIDEBAR & TOPBAR */
        .sidebar { width: 260px; background-color: var(--bg-sidebar); min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 100; padding-top: 20px; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 14px 22px; color: #2c3e50; text-decoration: none; font-weight: 500; transition: 0.3s; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background-color: #3ca9e2; color: white; border-radius: 0 50px 50px 0; margin-right: 15px; }
        .sidebar-menu li a i { margin-right: 15px; width: 25px; text-align: center; }
        
        .top-navbar { background-color: var(--bg-navbar); height: 75px; margin-left: 260px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; color: white; position: fixed; top: 0; right: 0; left: 0; z-index: 90; }
        .main-content { margin-left: 260px; padding: 110px 30px 30px 30px; }

        /* WIDGET STATISTIK */
        .widget-card { background: #eef5d9; border-radius: 50px; padding: 20px 20px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .widget-card h4 { margin: 0; font-weight: 600; font-size: 18px; color: #333; }
        .widget-card p { margin: 0; font-size: 32px; font-weight: bold; color: #0a4da2; }

        /* --- KARTU BARANG --- */
        .product-card { 
            background: transparent; 
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 18px; 
            padding: 20px 15px; 
            height: 100%; 
            display: flex; flex-direction: column; justify-content: space-between;
            text-align: left; /* Mengubah teks menjadi rata kiri */
        }
        .product-card .img-wrapper {
            height: 130px; display: flex; align-items: center; justify-content: center; margin-bottom: 10px;
        }
        .product-card .img-wrapper img { max-width: 100%; max-height: 100%; object-fit: contain; }

        /* JUDUL */
        .product-title { 
            color: #ffffff; font-size: 16px; font-weight: 800; text-transform: uppercase; 
            margin-bottom: 12px; text-align: center; /* Judul tetap di tengah */
        }

        /* --- INFO LAYOUT VERTIKAL (3 BARIS) --- */
        .info-vertical { 
            display: flex; 
            flex-direction: column; /* Susunan vertikal ke bawah */
            gap: 6px; 
            margin-bottom: 15px; 
            color: #ffffff;
            padding-left: 10px; /* Sedikit jarak dari tepi kiri kartu */
        }
        .info-item {
            display: flex;
            align-items: center;
            justify-content: flex-start; /* <-- PERBAIKAN DI SINI: Rata Kiri! */
            gap: 5px;
            font-size: 12px;
            font-weight: 600;
        }
        .info-item i { color: #ffffff; }

        /* --- TOMBOL AKSI --- */
        .actions-group { display: flex; gap: 12px; width: 100%; }
        
        .btn-pinjam { 
            flex: 1; background-color: #ff8726; color: white; border: none; border-radius: 50px; 
            padding: 10px 5px; font-size: 13px; font-weight: 800; text-decoration: none; text-align: center; 
            transition: 0.2s; cursor: pointer;
        }
        .btn-pinjam:hover:not(:disabled) { background-color: #e06d13; transform: scale(1.03); }
        .btn-pinjam:disabled { background-color: #ff8726; opacity: 0.5; cursor: not-allowed; transform: none; }

        .btn-kembali { 
            flex: 1; background-color: #00d41c; color: white; border: none; border-radius: 50px; 
            padding: 10px 5px; font-size: 13px; font-weight: 800; text-decoration: none; text-align: center; 
            transition: 0.2s; cursor: pointer;
        }
        .btn-kembali:hover:not(:disabled) { background-color: #00b518; transform: scale(1.03); }
        .btn-kembali:disabled { background-color: #00d41c; opacity: 0.5; cursor: not-allowed; transform: none; }

        @media (max-width: 991px) { .sidebar { width: 70px; } .sidebar-menu li a span { display: none; } .top-navbar, .main-content { margin-left: 70px; } }
    </style>
</head>
<body>

    <div class="sidebar">
        <ul class="sidebar-menu">
            <li class="active"><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="data_pinjam.php"><i class="fa-solid fa-box-open"></i> <span>Barang yang di Pinjam</span></a></li>
            <li><a href="pengembalian.php"><i class="fa-solid fa-undo-alt"></i> <span>Pengembalian Barang</span></a></li>
            <li><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <li><a href="logout.php" onclick="return confirm('Yakin ingin keluar?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 24px; font-weight: bold;">Dashboard User</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <form action="" method="GET" class="d-flex position-relative">
                <input type="text" name="search" class="form-control rounded-pill ps-4" placeholder="Search here..." value="<?= htmlspecialchars($search); ?>" style="padding-right: 40px;">
                <button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y border-0 bg-transparent text-white"><i class="fa-solid fa-search"></i></button>
            </form>
            <span style="font-weight: 600; font-size: 16px;"><?= strtoupper($nama_user); ?></span>
            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>

    <div class="main-content">
        <!-- WIDGET -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-3">
                <div class="widget-card">
                    <h4>Total Barang</h4>
                    <p><?= $queryTotal['total']; ?></p>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="widget-card">
                    <h4>Barang Pinjaman</h4>
                    <p><?= $totalPinjam['total']; ?></p>
                </div>
            </div>
        </div>

        <!-- GRID PRODUK -->
        <div class="row g-3">
            <?php if (count($barangList) > 0): ?>
                <?php foreach ($barangList as $brg): 
                    $gambar_file = '../uploads/barang/' . $brg['gambar'];
                    $src_gambar = (!empty($brg['gambar']) && file_exists($gambar_file)) ? $gambar_file : 'https://cdn-icons-png.flaticon.com/512/2716/2716608.png';
                    
                    $cekPinjam = $pdo->prepare("SELECT COUNT(*) as dipinjam FROM peminjaman WHERE user_id = ? AND barang_id = ? AND status = 'Dipinjam'");
                    $cekPinjam->execute([$id_user_login, $brg['id']]);
                    $isDipinjam = $cekPinjam->fetch()['dipinjam'];
                ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="product-card">
                        <div class="img-wrapper">
                            <img src="<?= $src_gambar; ?>" alt="Barang">
                        </div>
                        <div class="product-title"><?= strtoupper(htmlspecialchars($brg['nama_barang'])); ?></div>
                        
                        <!-- LAYOUT INFO VERTIKAL RATA KIRI -->
                        <div class="info-vertical">
                            <div class="info-item"><i class="fa-regular fa-circle-check"></i> Kondisi : <?= htmlspecialchars($brg['kondisi']); ?></div>
                            <div class="info-item"><i class="fa-regular fa-circle-check"></i> Status : <?= ($brg['sisa_stok'] > 0) ? 'Tersedia' : 'Habis'; ?></div>
                            <div class="info-item"><i class="fa-regular fa-circle-check"></i> Jumlah : <?= $brg['sisa_stok']; ?></div>
                        </div>

                        <!-- TOMBOL AKSI -->
                        <div class="actions-group">
                            <?php if ($brg['sisa_stok'] > 0): ?>
                                <button class="btn-pinjam" onclick="window.location.href='../proses/proses_pinjam.php?id=<?= $brg['id']; ?>'">PINJAM</button>
                            <?php else: ?>
                                <button class="btn-pinjam" disabled>PINJAM</button>
                            <?php endif; ?>

                            <?php if ($isDipinjam > 0): ?>
                                <button class="btn-kembali" onclick="window.location.href='../proses/proses_kembali.php?id=<?= $brg['id']; ?>'">KEMBALIKAN</button>
                            <?php else: ?>
                                <button class="btn-kembali" disabled>KEMBALIKAN</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted mt-5">
                    <h5>Belum ada data barang yang tersedia.</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>