<?php
session_start();

// PERBAIKAN PATH 1: Naik satu tingkat keluar admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// PERBAIKAN PATH 2: Koneksi database
require_once '../config/db.php';

$id_user = $_SESSION['user_id'];

// 1. Ambil Data Admin Saat Ini
$stmt = $pdo->prepare("SELECT nama, email, avatar FROM users WHERE id = ?");
$stmt->execute([$id_user]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    $admin = ['nama' => '', 'email' => '', 'avatar' => null];
}

// LOGIKA AVATAR YANG BENAR (Path dari folder admin)
$avatar_path_in_db = $admin['avatar'] ?? '';
$avatar_full_path = '../' . $avatar_path_in_db;
$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';

if (!empty($avatar_path_in_db) && file_exists($avatar_full_path)) {
    $avatar_path = $avatar_full_path;
} else {
    $avatar_path = $default_avatar;
}

$message = '';
$msg_type = '';

// 2. LOGIKA BACKEND
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_profile') {
    $nama_baru = trim($_POST['nama']);
    $avatar_baru = $admin['avatar']; // Default ke yang lama (path di database)
    $upload_success = false;

    // Proses Upload Foto Jika Ada
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK && $_FILES['foto_profil']['size'] > 0) {
        // PERBAIKAN PATH UPLOAD: Naik satu level ke luar admin
        $upload_dir = '../uploads/avatars/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_info = pathinfo($_FILES['foto_profil']['name']);
        $ext = strtolower($file_info['extension']);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($ext, $allowed)) {
            // Hapus foto lama jika ada (selain default)
            $old_avatar_path = '../' . $admin['avatar'];
            if (!empty($admin['avatar']) && file_exists($old_avatar_path) && strpos($admin['avatar'], 'default') === false) {
                unlink($old_avatar_path);
            }
            
            $new_filename = 'admin_' . $id_user . '_' . time() . '.' . $ext;
            $target_file = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
                // Simpan path relatif (tanpa '../') ke database
                $avatar_baru = 'uploads/avatars/' . $new_filename;
                $upload_success = true;
            } else {
                $message = "Gagal menyimpan file foto. Cek izin folder 'uploads/avatars/'!";
                $msg_type = "danger";
            }
        } else {
            $message = "Format file tidak didukung! Hanya JPG, PNG, GIF.";
            $msg_type = "danger";
        }
    }

    // Update Nama dan Avatar ke Database
    if (empty($message)) {
        $update = $pdo->prepare("UPDATE users SET nama = ?, avatar = ? WHERE id = ?");
        if ($update->execute([$nama_baru, $avatar_baru, $id_user])) {
            $_SESSION['nama'] = $nama_baru;
            
            if ($upload_success) {
                $message = "Profil dan Foto berhasil diperbarui!";
                $msg_type = "success";
            } else {
                $message = "Nama berhasil diperbarui. (Foto tidak diubah)";
                $msg_type = "success";
            }
        } else {
            $message = "Terjadi kesalahan database saat menyimpan.";
            $msg_type = "danger";
        }
    }
    
    header("Location: settings.php?msg=" . urlencode($message) . "&type=" . $msg_type);
    exit();
}

// Tangkap pesan dari URL
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $msg_type = $_GET['type'] ?? 'info';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Settings</title>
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
        
        .top-navbar { background-color: var(--bg-navbar); height: 75px; margin-left: 260px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; color: white; }
        .main-content { margin-left: 260px; padding: 110px 30px 30px 30px; }

        .settings-card {
            background: linear-gradient(135deg, #2da5da, #0d87d4);
            border-radius: 12px;
            padding: 30px 40px;
            color: white;
            margin-bottom: 30px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }

        .settings-card .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.6);
            object-fit: cover;
        }

        .settings-label { font-size: 18px; font-weight: 500; }
        
        .btn-ubah {
            background-color: white;
            color: #000;
            border: none;
            border-radius: 50px;
            padding: 8px 25px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: 0.2s;
            text-decoration: none;
        }
        .btn-ubah:hover { transform: scale(1.05); background-color: #f8f9fa; }

        .info-value { font-size: 16px; font-weight: 500; }

        @media (max-width: 768px) {
            .settings-card { padding: 20px; text-align: center; }
            .flex-md-row { flex-direction: column !important; gap: 15px; }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR KIRI -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <!-- PERBAIKAN LINK: dashboard.php (bukan admin_dashboard.php) -->
            <li><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="upload_barang.php"><i class="fa-solid fa-cloud-upload-alt"></i> <span>upload barang</span></a></li>
            <li><a href="data_barang_masuk.php"><i class="fa-solid fa-archive"></i> <span>Data barang barang Masuk</span></a></li>
            <li><a href="data_barang_pinjam.php"><i class="fa-solid fa-folder-open"></i> <span>Data barang di Pinjam</span></a></li>
            <li><a href="data_user.php"><i class="fa-solid fa-user"></i> <span>Data User</span></a></li>
            <li><a href="data_admin.php"><i class="fa-solid fa-user-shield"></i> <span>Data Admin</span></a></li>
            <li class="active"><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
        </ul>
        <ul class="sidebar-menu mt-auto mb-3">
            <!-- PERBAIKAN PATH LOGOUT -->
            <li><a href="../auth/logout.php" onclick="return confirm('Keluar sistem?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <!-- TOP BAR HEADER -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <!-- PERBAIKAN PATH LOGO -->
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 28px; font-weight: 500;">Settings</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-semibold" style="font-size: 16px;"><?= strtoupper($_SESSION['nama'] ?? 'ACON'); ?></span>
            <img src="<?= $avatar_path; ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        
        <!-- NOTIFIKASI -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $msg_type; ?> alert-dismissible fade show mb-4" role="alert">
                <?= htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- PANEL 1 -->
        <div class="settings-card">
            <div class="d-flex align-items-center flex-md-row justify-content-between">
                <div class="d-flex align-items-center gap-4">
                    <img src="<?= $avatar_path; ?>" class="profile-img" alt="Avatar">
                    <div>
                        <div class="settings-label">Nama:</div>
                        <div style="font-size: 22px; font-weight: bold;"><?= htmlspecialchars($admin['nama'] ?? ''); ?></div>
                    </div>
                </div>
                <button class="btn-ubah" data-bs-toggle="modal" data-bs-target="#editProfileModal">Ubah</button>
            </div>
        </div>

        <!-- PANEL 2 -->
        <div class="settings-card">
            <div class="d-flex align-items-center flex-md-row justify-content-between">
                <div class="settings-label" style="font-size: 18px;">
                    <div>Bahasa</div>
                    <div class="mt-2">Wilayah</div>
                </div>
                <div class="info-value" style="font-size: 18px;">
                    <div>Indonesia</div>
                    <div class="mt-2">Jawa timur</div>
                </div>
            </div>
        </div>

    </div>

    <!-- MODAL EDIT PROFIL -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #2da5da; color: white;">
                    <h5 class="modal-title"><i class="fa-regular fa-pen-to-square"></i> Edit Profil Admin</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($admin['nama'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Ganti Foto Profil</label>
                            <input type="file" name="foto_profil" class="form-control" accept="image/*">
                            <div class="form-text text-muted">Kosongkan jika tidak ingin mengganti foto.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>