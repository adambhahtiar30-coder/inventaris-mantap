<?php
session_start();

// PERBAIKAN PATH 1: Redirect login naik satu level
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// PERBAIKAN PATH 2: Koneksi DB naik satu level
require_once '../config/db.php';

$id_user = $_SESSION['user_id'];
$stmt_avatar = $pdo->prepare("SELECT nama, avatar FROM users WHERE id = ?");
$stmt_avatar->execute([$id_user]);
$user_data = $stmt_avatar->fetch(PDO::FETCH_ASSOC);

$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
$avatar_path = $default_avatar;
if (!empty($user_data['avatar']) && file_exists('../' . $user_data['avatar'])) {
    $avatar_path = '../' . $user_data['avatar'];
}

// FILTER & PENCARIAN
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_kondisi = isset($_GET['kondisi']) ? $_GET['kondisi'] : '';
$filter_jumlah = isset($_GET['jumlah']) ? $_GET['jumlah'] : '';

$sql = "SELECT * FROM barang WHERE 1=1";
$params = [];
if (!empty($search)) { $sql .= " AND (nama_barang LIKE :search OR nama_uploader LIKE :search)"; $params[':search'] = "%$search%"; }
if (!empty($filter_kondisi)) { $sql .= " AND kondisi = :kondisi"; $params[':kondisi'] = $filter_kondisi; }
if ($filter_jumlah == 'asc') { $sql .= " ORDER BY jumlah ASC"; } elseif ($filter_jumlah == 'desc') { $sql .= " ORDER BY jumlah DESC"; } else { $sql .= " ORDER BY id DESC"; }

$stmt = $pdo->prepare($sql); $stmt->execute($params); $list_barang_masuk = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Barang Masuk</title>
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
        .global-print-box { background: #2c3e50; border-radius: 50px; display: inline-flex; align-items: center; padding: 5px 10px; gap: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .global-print-box a { color: white; text-decoration: none; font-weight: 600; font-size: 13px; padding: 6px 12px; border-radius: 30px; transition: 0.2s; display: flex; align-items: center; gap: 6px; }
        .global-print-box a:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .global-print-box .divider { width: 1px; height: 25px; background: rgba(255,255,255,0.2); }
        .filter-pill { background: white; border: none; border-radius: 50px; padding: 8px 20px; font-weight: 500; font-size: 14px; color: #333; box-shadow: 0 2px 4px rgba(0,0,0,0.05); min-width: 160px; display: inline-flex; align-items: center; justify-content: space-between; }
        .filter-pill select { border: none; background: transparent; outline: none; width: 100%; cursor: pointer; }
        .table-responsive { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .table-custom thead th { background-color: #198754; color: white; font-weight: 600; border-bottom: none; padding: 15px 10px; text-align: center; }
        .table-custom tbody td { vertical-align: middle; text-align: center; padding: 12px 10px; }
        .table-custom tbody tr:nth-child(even) { background-color: #f8f9fa; }
        .action-btn { color: #333; background: transparent; border: none; margin: 0 3px; transition: 0.2s; font-size: 16px; }
        .action-btn:hover { transform: scale(1.1); }
        .btn-edit { color: #0d6efd; } .btn-delete { color: #dc3545; }
        .btn-audit { color: #6c757d; } .btn-download { color: #0dcaf0; }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="upload_barang.php"><i class="fa-solid fa-cloud-upload-alt"></i> <span>upload barang</span></a></li>
            <li class="active"><a href="data_barang_masuk.php"><i class="fa-solid fa-archive"></i> <span>Data barang barang Masuk</span></a></li>
            <li><a href="data_barang_pinjam.php"><i class="fa-solid fa-folder-open"></i> <span>Data barang di Pinjam</span></a></li>
            <li><a href="data_user.php"><i class="fa-solid fa-user"></i> <span>Data User</span></a></li>
            <li><a href="data_admin.php"><i class="fa-solid fa-user-shield"></i> <span>Data Admin</span></a></li>
        </ul>
        <ul class="sidebar-menu mt-auto mb-3">
            <li><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <!-- PERBAIKAN PATH LOGOUT -->
            <li><a href="../auth/logout.php" onclick="return confirm('Keluar sistem?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <!-- TOP BAR -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <!-- PERBAIKAN PATH LOGO -->
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 24px; font-weight: 500;">Data barang Masuk</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-semibold"><?= strtoupper($_SESSION['nama'] ?? 'ACON'); ?></span>
            <img src="<?= $avatar_path; ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>

    <!-- KONTEN -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="global-print-box"><a href="cetak_all_barang_masuk.php<?= (!empty($search) ? '?search='.$search : ''); ?>" target="_blank"><i class="fa-solid fa-file-pdf"></i> PDF</a><div class="divider"></div><a href="export_all_barang_masuk.php<?= (!empty($search) ? '?search='.$search : ''); ?>"><i class="fa-solid fa-file-excel"></i> EXCEL</a></div>
            <div style="position: relative; width: 350px;"><form method="GET"><input type="text" name="search" class="form-control rounded-pill ps-4" placeholder="Cari Barang / Uploader..." value="<?= htmlspecialchars($search); ?>" style="padding-right: 40px;"><button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y border-0 bg-transparent"><i class="fa-solid fa-search"></i></button></form></div>
        </div>
        <div class="d-flex flex-wrap gap-3 mb-4">
            <a href="data_barang_masuk.php" class="filter-pill text-decoration-none <?= (empty($filter_kondisi) && empty($filter_jumlah)) ? 'border border-primary border-2' : ''; ?>"><span>Semua Data barang</span></a>
            <div class="filter-pill"><span>Perkodisi</span><select name="kondisi" onchange="this.form.submit()" form="form_filter"><option value="">-- Pilih --</option><option value="Baik" <?= ($filter_kondisi == 'Baik') ? 'selected' : ''; ?>>Baik</option><option value="Perlu Perbaikan" <?= ($filter_kondisi == 'Perlu Perbaikan') ? 'selected' : ''; ?>>Perlu Perbaikan</option></select><i class="fa-solid fa-chevron-down text-muted ms-1" style="font-size: 12px;"></i></div>
            <div class="filter-pill"><span>Perjumlah</span><select name="jumlah" onchange="this.form.submit()" form="form_filter"><option value="">-- Urutkan --</option><option value="asc" <?= ($filter_jumlah == 'asc') ? 'selected' : ''; ?>>Sedikit ke Banyak</option><option value="desc" <?= ($filter_jumlah == 'desc') ? 'selected' : ''; ?>>Banyak ke Sedikit</option></select><i class="fa-solid fa-chevron-down text-muted ms-1" style="font-size: 12px;"></i></div>
        </div>
        <form id="form_filter" method="GET"></form>
        <div class="table-responsive"><table class="table table-custom table-hover mb-0"><thead><tr><th style="width: 12%;">Tanggal</th><th style="width: 20%;">Nama Barang</th><th style="width: 12%;">Kodisi Barang</th><th style="width: 11%;">Jumlah barang</th><th style="width: 17%;">Nama Upload</th><th style="width: 28%;">Priview</th></tr></thead><tbody><?php if (count($list_barang_masuk) > 0): ?><?php foreach($list_barang_masuk as $b): ?><tr><td><?= date('d M Y', strtotime($b['tanggal_masuk'])); ?></td><td class="fw-bold text-start ps-3"><?= htmlspecialchars($b['nama_barang']); ?></td><td><span class="badge bg-<?= ($b['kondisi'] == 'Baik') ? 'success' : 'danger'; ?> rounded-pill px-3 py-2"><?= $b['kondisi']; ?></span></td><td><span class="fw-bold fs-5"><?= $b['jumlah']; ?></span></td><td class="text-start ps-3"><?= htmlspecialchars($b['nama_uploader']); ?></td><td><button class="action-btn btn-edit" title="Detail/Priview"><i class="fa-regular fa-eye"></i></button><a href="hapus_barang.php?id=<?= $b['id']; ?>" class="action-btn btn-delete" title="Hapus Data" onclick="return confirm('Yakin ingin menghapus barang ini? Data tidak bisa dikembalikan.')"><i class="fa-solid fa-trash-can"></i></a><button class="action-btn btn-audit" title="Lihat Log/Audit"><i class="fa-regular fa-file-lines"></i></button><a href="download_foto.php?id=<?= $b['id']; ?>" class="action-btn btn-download" title="Download Foto Asli"><i class="fa-solid fa-cloud-arrow-down"></i></a></td></tr><?php endforeach; ?><?php else: ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada data barang masuk yang ditemukan.</td></tr><?php endif; ?></tbody></table></div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>