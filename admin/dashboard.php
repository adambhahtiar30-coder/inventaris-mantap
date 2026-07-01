<?php
session_start();

// 1. PROTEKSI HALAMAN (Hanya Admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. KONEKSI DB
require_once '../config/db.php';

// 3. AMBIL DATA PROFIL ADMIN UNTUK TOPBAR
$id_user = $_SESSION['user_id'];
$stmt_avatar = $pdo->prepare("SELECT nama, avatar FROM users WHERE id = ?");
$stmt_avatar->execute([$id_user]);
$user_data = $stmt_avatar->fetch(PDO::FETCH_ASSOC);

$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
$avatar_path = $default_avatar;
if (!empty($user_data['avatar']) && file_exists('../' . $user_data['avatar'])) {
    $avatar_path = '../' . $user_data['avatar'];
}

// 4. STATISTIK DASHBOARD
$statQuery = $pdo->query("
    SELECT 
        COUNT(*) as total_barang,
        COUNT(DISTINCT nama_barang) as total_kategori,
        SUM(CASE WHEN kondisi = 'Baik' THEN 1 ELSE 0 END) as kondisi_baik,
        SUM(CASE WHEN kondisi = 'Perlu Perbaikan' THEN 1 ELSE 0 END) as perlu_perbaikan
    FROM barang
")->fetch(PDO::FETCH_ASSOC);

$total_barang   = $statQuery['total_barang'];
$total_kategori = $statQuery['total_kategori'];
$kondisi_baik   = $statQuery['kondisi_baik'];
$perlu_perbaikan = $statQuery['perlu_perbaikan'];

$list_barang = $pdo->query("SELECT * FROM barang ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - MANTAP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-sidebar: #a1e3ee; --bg-navbar: #2da5da; --bg-content: #7ce3e7; }
        body { background-color: var(--bg-content); font-family: 'Segoe UI', sans-serif; }
        
        .sidebar { width: 260px; background-color: var(--bg-sidebar); min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 100; padding-top: 20px; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 14px 22px; color: #2c3e50; text-decoration: none; font-weight: 500; transition: 0.3s; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background-color: #3ca9e2; color: white; border-radius: 0 50px 50px 0; margin-right: 15px; }
        .sidebar-menu li a i { margin-right: 15px; width: 25px; text-align: center; }
        
        .top-navbar { background-color: var(--bg-navbar); height: 75px; margin-left: 260px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; color: white; position: fixed; top: 0; right: 0; left: 0; z-index: 90; }
        .main-content { margin-left: 260px; padding: 110px 30px 30px 30px; }
        
        .stat-card { background-color: white; border-radius: 20px; padding: 15px 20px; box-shadow: 0 4px 8px rgba(0,0,0,0.05); text-align: center; }
        .stat-card .value { font-size: 22px; font-weight: 700; }
        
        .barang-card { background-color: #d4f1f9; border-radius: 18px; padding: 20px 15px; height: 100%; border: 2px solid #8cd9e0; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .img-container { height: 120px; display: flex; align-items: center; justify-content: center; margin-bottom: 10px; }
        .barang-title { font-size: 14px; font-weight: 700; color: #0b4ca1; min-height: 40px; text-align: center; display: flex; align-items: center; justify-content: center; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; margin-bottom: 15px; font-size: 12px; font-weight: 600; }
        
        .btn-pdf { background-color: #ff7e26; color: white; border-radius: 50px; padding: 5px 0; width: 75px; font-weight: 600; text-decoration: none; text-align: center; display: inline-block; }
        .btn-excel { background-color: #f59e0b; color: white; border-radius: 50px; padding: 5px 0; width: 75px; font-weight: 600; text-decoration: none; text-align: center; display: inline-block; }
        .btn-pdf:hover, .btn-excel:hover { color: white; opacity: 0.8; }
        
        @media (max-width: 991px) { .sidebar { width: 70px; } .sidebar-menu li a span { display: none; } .top-navbar, .main-content { margin-left: 70px; } }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li class="active"><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="upload_barang.php"><i class="fa-solid fa-cloud-upload-alt"></i> <span>Upload Barang</span></a></li>
            <li><a href="data_barang_masuk.php"><i class="fa-solid fa-archive"></i> <span>Data Barang Masuk</span></a></li>
            <li><a href="data_barang_pinjam.php"><i class="fa-solid fa-folder-open"></i> <span>Data Barang Dipinjam</span></a></li>
            <li><a href="data_user.php"><i class="fa-solid fa-user"></i> <span>Data User</span></a></li>
            <li><a href="data_admin.php"><i class="fa-solid fa-user-shield"></i> <span>Data Admin</span></a></li>
        </ul>
        <ul class="sidebar-menu mt-auto mb-3">
            <li><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <li><a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <!-- TOPBAR -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 24px; font-weight: bold;">Dashboard Admin</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span style="font-weight: 600; font-size: 16px;"><?= strtoupper($user_data['nama'] ?? $_SESSION['nama'] ?? 'ADMIN'); ?></span>
            <img src="<?= $avatar_path; ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>

    <!-- MAIN CONTENT (INILAH DASHBOARD YANG SEHARUSNYA) -->
    <div class="main-content">
        <!-- KARTU STATISTIK -->
        <div class="row g-3 mb-5">
            <div class="col-6 col-md-3"><div class="stat-card"><div class="text-muted">Total Barang</div><div class="value text-primary"><?= $total_barang; ?></div></div></div>
            <div class="col-6 col-md-3"><div class="stat-card"><div class="text-muted">Kategori</div><div class="value text-primary"><?= $total_kategori; ?></div></div></div>
            <div class="col-6 col-md-3"><div class="stat-card"><div class="text-muted">Kondisi Baik</div><div class="value text-success"><?= $kondisi_baik; ?></div></div></div>
            <div class="col-6 col-md-3"><div class="stat-card"><div class="text-muted">Perlu Perbaikan</div><div class="value text-danger"><?= $perlu_perbaikan; ?></div></div></div>
        </div>

        <!-- GRID BARANG -->
        <div class="row g-4">
            <?php if(count($list_barang) > 0): ?>
                <?php foreach ($list_barang as $b): 
                    $sisa_stok = $b['jumlah'] - $b['dipinjam'];
                    $gambar_barang = !empty($b['gambar']) ? '../uploads/barang/' . $b['gambar'] : 'https://cdn-icons-png.flaticon.com/512/428/428001.png';
                ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <div class="barang-card text-center">
                        <div class="img-container">
                            <img src="<?= $gambar_barang; ?>" style="max-height: 100%; max-width: 100%; object-fit: contain; border-radius: 10px;" alt="Gambar Barang">
                        </div>
                        <div class="barang-title"><?= strtoupper($b['nama_barang']); ?></div>
                        <div class="info-grid">
                            <div><i class="fa-regular fa-circle-check text-success"></i> <?= $b['kondisi']; ?></div>
                            <div><i class="fa-regular fa-user text-primary"></i> Dipinjam: <?= $b['dipinjam']; ?></div>
                            <div><i class="fa-solid fa-list-check text-primary"></i> Jumlah: <?= $b['jumlah']; ?></div>
                            <div><i class="fa-solid fa-calculator text-warning"></i> Sisa: <?= $sisa_stok; ?></div>
                        </div>
                        <div class="d-flex justify-content-center gap-2">
                            <a href="cetak_pdf.php?id=<?= $b['id']; ?>" target="_blank" class="btn-pdf"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                            <a href="export_excel.php?id=<?= $b['id']; ?>" class="btn-excel"><i class="fa-solid fa-file-excel"></i> EXCEL</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted mt-5">
                    <h5>Belum ada data barang. Silakan <a href="upload_barang.php">Upload Barang</a> terlebih dahulu!</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>