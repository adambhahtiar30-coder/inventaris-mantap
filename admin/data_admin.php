<?php
session_start();

// PERBAIKAN PATH 1: Redirect Login (Naik satu tingkat keluar admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// PERBAIKAN PATH 2: Koneksi database
require_once '../config/db.php';

// AMBIL DATA NAMA & AVATAR DARI SESSION USER YANG SEDANG LOGIN
$id_user = $_SESSION['user_id'];
$stmt_avatar = $pdo->prepare("SELECT nama, avatar FROM users WHERE id = ?");
$stmt_avatar->execute([$id_user]);
$admin_data = $stmt_avatar->fetch(PDO::FETCH_ASSOC);

// Tentukan jalur avatar
$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
$avatar_path = $default_avatar;
// Cek jika avatar ada di database dan file benar-benar ada secara fisik
if (!empty($admin_data['avatar']) && file_exists('../' . $admin_data['avatar'])) {
    $avatar_path = '../' . $admin_data['avatar'];
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// QUERY AMBIL DATA ADMIN LAINNYA
$sql = "SELECT id, nama, email, password, created_at, status FROM users WHERE role = 'admin'";
$params = [];

if (!empty($search)) {
    $sql .= " AND (nama LIKE :search OR email LIKE :search)";
    $params[':search'] = "%$search%";
}
$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list_admin = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Admin</title>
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

        .control-area { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .search-wrapper { position: relative; width: 350px; }
        .search-wrapper input { border-radius: 50px; padding-left: 20px; padding-right: 40px; border: none; height: 40px; }
        .search-wrapper button { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #2da5da; }
        .btn-add-user { width: 50px; height: 50px; border-radius: 50%; background: white; border: none; display: flex; justify-content: center; align-items: center; font-size: 24px; color: #2da5da; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: 0.2s; text-decoration: none; }
        .btn-add-user:hover { transform: scale(1.05); background: #f8f9fa; color: #3ca9e2; }

        .table-wrap { background: white; border-radius: 15px; padding: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .table-custom { width: 100%; border-collapse: collapse; }
        .table-custom thead th { background-color: #3ca9e2; color: white; font-weight: 600; padding: 15px 10px; text-align: center; border-radius: 10px 10px 0 0; }
        .table-custom tbody td { padding: 18px 10px; text-align: center; border-bottom: 1px solid #e9ecef; vertical-align: middle; font-size: 15px; font-weight: 600; color: #333; }
        .table-custom tbody tr:last-child td { border-bottom: none; }

        .action-btn { background: transparent; border: none; font-size: 20px; transition: 0.2s; margin: 0 5px; }
        .action-btn:hover { transform: scale(1.1); }
        .btn-suspend { color: #333; }
        .btn-suspend.inactive { color: #6c757d; }
        .btn-delete { color: #dc3545; }
        
        /* Avatar Topbar */
        .top-avatar { width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover; }
    </style>
</head>
<body>

    <!-- NOTIFIKASI FLASH MESSAGE -->
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div style="position: fixed; top: 90px; left: 50%; transform: translateX(-50%); z-index: 9999; width: 50%; max-width: 600px; padding: 15px 20px; border-radius: 8px; text-align: center; font-weight: 600; background-color: <?= ($_SESSION['flash_type'] == 'success') ? '#d4edda' : '#f8d7da'; ?>; color: <?= ($_SESSION['flash_type'] == 'success') ? '#155724' : '#721c24'; ?>; border: 1px solid <?= ($_SESSION['flash_type'] == 'success') ? '#c3e6cb' : '#f5c6cb'; ?>;">
            <?= $_SESSION['flash_message']; ?>
            <button onclick="this.parentElement.style.display='none';" style="margin-left: 15px; background: none; border: none; font-weight: bold; cursor: pointer; font-size: 20px; color: inherit;">&times;</button>
        </div>
        <?php unset($_SESSION['flash_message']); unset($_SESSION['flash_type']); ?>
    <?php endif; ?>

    <!-- SIDEBAR KIRI -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <!-- PERBAIKAN LINK DASHBOARD -->
            <li><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="upload_barang.php"><i class="fa-solid fa-cloud-upload-alt"></i> <span>upload barang</span></a></li>
            <li><a href="data_barang_masuk.php"><i class="fa-solid fa-archive"></i> <span>Data barang barang Masuk</span></a></li>
            <li><a href="data_barang_pinjam.php"><i class="fa-solid fa-folder-open"></i> <span>Data barang di Pinjam</span></a></li>
            <li><a href="data_user.php"><i class="fa-solid fa-user"></i> <span>Data User</span></a></li>
            <li class="active"><a href="data_admin.php"><i class="fa-solid fa-user-shield"></i> <span>Data Admin</span></a></li>
        </ul>
        <!-- SETTINGS & LOGOUT -->
        <ul class="sidebar-menu mt-auto mb-3">
            <li><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <!-- PERBAIKAN PATH LOGOUT -->
            <li><a href="../auth/logout.php" onclick="return confirm('Keluar sistem?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <!-- TOP BAR HEADER -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <!-- PERBAIKAN PATH LOGO -->
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 24px; font-weight: 500;">Data admin</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-semibold" style="font-size: 16px;"><?= strtoupper($admin_data['nama'] ?? $_SESSION['nama'] ?? 'NAMA ACON'); ?></span>
            <img src="<?= $avatar_path; ?>" class="top-avatar" alt="Avatar">
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- Search & Tambah Admin -->
        <div class="control-area">
            <div class="search-wrapper">
                <form method="GET">
                    <input type="text" name="search" placeholder="Cari Nama / Email Admin..." value="<?= htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>
            <!-- PERBAIKAN PATH TAMBAH ADMIN -->
            <a href="../auth/register_admin.php" class="btn-add-user" title="Tambah Admin Baru">
                <i class="fa-solid fa-user-plus"></i>
            </a>
        </div>

        <!-- Tabel Data Admin -->
        <div class="table-wrap">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th style="width: 15%;">Tanggal</th>
                        <th style="width: 25%;">Nama</th>
                        <th style="width: 20%;">Id/Email</th>
                        <th style="width: 20%;">Password</th>
                        <th style="width: 20%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($list_admin) > 0): ?>
                        <?php foreach($list_admin as $a): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($a['created_at'])); ?></td>
                                <td><?= htmlspecialchars($a['nama']); ?></td>
                                <td><?= htmlspecialchars($a['email']); ?></td>
                                <td style="letter-spacing: 1px; color: #888;">••••••••</td>
                                <td>
                                    <!-- Perbaikan link suspend dan delete (file ada di folder yang sama) -->
                                    <a href="suspend_admin.php?id=<?= $a['id']; ?>" class="action-btn btn-suspend <?= ($a['status'] == 0) ? 'inactive' : ''; ?>" title="<?= ($a['status'] == 1) ? 'Nonaktifkan Admin' : 'Aktifkan Kembali Admin'; ?>">
                                        <i class="fa-solid fa-eye-slash"></i>
                                    </a>
                                    <a href="delete_admin.php?id=<?= $a['id']; ?>" class="action-btn btn-delete" title="Hapus Akun Admin" onclick="return confirm('Apakah Anda yakin ingin menghapus akun pengelola/admin ini?')">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada Admin yang terdaftar.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>