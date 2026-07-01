<?php
session_start();

// 1. AUTHENTICATION & PROTECTION
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. DATABASE CONNECTION (PDO)
require_once '../config/db.php';

$id_user_login = $_SESSION['user_id'];
$nama_user = $_SESSION['nama'];

// 3. AMBIL DATA USER TERKINI
$stmt = $pdo->prepare("SELECT id, nama, email, avatar FROM users WHERE id = ?");
$stmt->execute([$id_user_login]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    // Jika data tidak ditemukan, logout saja
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

// 4. HANDLE POST REQUEST (Update Nama & Password)
$status_msg = '';
$status_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // --- UPDATE PROFIL (Nama & Foto) ---
    if (isset($_POST['action']) && $_POST['action'] == 'update_profile') {
        $nama_baru = trim($_POST['nama']);
        $avatar_baru = $user_data['avatar']; // default ke yang lama

        // Upload foto (jika ada)
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($ext, $allowed)) {
                // Hapus foto lama jika ada
                if (!empty($user_data['avatar']) && file_exists('../' . $user_data['avatar'])) {
                    unlink('../' . $user_data['avatar']);
                }
                $new_filename = 'user_' . $id_user_login . '_' . time() . '.' . $ext;
                $target_file = $upload_dir . $new_filename;
                if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
                    $avatar_baru = 'uploads/avatars/' . $new_filename;
                }
            }
        }

        // Update database
        $update = $pdo->prepare("UPDATE users SET nama = ?, avatar = ? WHERE id = ?");
        if ($update->execute([$nama_baru, $avatar_baru, $id_user_login])) {
            $_SESSION['nama'] = $nama_baru;
            $status_msg = "Profil berhasil diperbarui!";
            $status_type = "success";
        } else {
            $status_msg = "Gagal memperbarui profil.";
            $status_type = "danger";
        }
        // Redirect agar refresh
        header("Location: settings.php?msg=" . urlencode($status_msg) . "&type=" . $status_type);
        exit();
    }

    // --- UPDATE PASSWORD ---
    elseif (isset($_POST['action']) && $_POST['action'] == 'change_password') {
        $password_lama = trim($_POST['password_lama']);
        $password_baru = trim($_POST['password_baru']);
        $konfirmasi = trim($_POST['konfirmasi_password']);

        // Validasi
        if (empty($password_lama) || empty($password_baru) || empty($konfirmasi)) {
            $status_msg = "Semua field password wajib diisi.";
            $status_type = "danger";
        } elseif ($password_baru !== $konfirmasi) {
            $status_msg = "Konfirmasi password baru tidak cocok.";
            $status_type = "danger";
        } else {
            // Ambil password hash dari database
            $stmt_pass = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt_pass->execute([$id_user_login]);
            $hash_lama = $stmt_pass->fetchColumn();

            if (password_verify($password_lama, $hash_lama)) {
                $hash_baru = password_hash($password_baru, PASSWORD_BCRYPT);
                $update_pass = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($update_pass->execute([$hash_baru, $id_user_login])) {
                    $status_msg = "Password berhasil diubah!";
                    $status_type = "success";
                } else {
                    $status_msg = "Gagal mengubah password.";
                    $status_type = "danger";
                }
            } else {
                $status_msg = "Password lama salah!";
                $status_type = "danger";
            }
        }
        header("Location: settings.php?msg=" . urlencode($status_msg) . "&type=" . $status_type);
        exit();
    }
}

// Ambil status dari URL jika ada redirect
if (isset($_GET['msg'])) {
    $status_msg = $_GET['msg'];
    $status_type = $_GET['type'] ?? 'info';
}

// Path avatar
$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
$avatar_path = $default_avatar;
if (!empty($user_data['avatar']) && file_exists('../' . $user_data['avatar'])) {
    $avatar_path = '../' . $user_data['avatar'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - MANTAP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-sidebar: #a1e3ee; --bg-navbar: #2da5da; --bg-content: #7ce3e7; }
        body { background-color: var(--bg-content); font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        
        /* SIDEBAR USER */
        .sidebar { width: 260px; background-color: var(--bg-sidebar); min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 100; padding-top: 20px; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 14px 22px; color: #2c3e50; text-decoration: none; font-weight: 500; transition: 0.3s; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background-color: #3ca9e2; color: white; border-radius: 0 50px 50px 0; margin-right: 15px; }
        .sidebar-menu li a i { margin-right: 15px; width: 25px; text-align: center; }
        
        .top-navbar { background-color: var(--bg-navbar); height: 75px; margin-left: 260px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; color: white; position: fixed; top: 0; right: 0; left: 0; z-index: 90; }
        .main-content { margin-left: 260px; padding: 110px 30px 30px 30px; }

        /* KONTANER SETTINGS */
        .settings-card {
            background: linear-gradient(135deg, #2da5da, #0d87d4);
            border-radius: 12px;
            padding: 25px 30px;
            color: white;
            margin-bottom: 25px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .settings-card .profile-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.6);
            object-fit: cover;
        }
        .settings-card .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .settings-card .info-item:last-child { border-bottom: none; }
        
        .btn-white {
            background-color: white;
            color: #0a4da2;
            border: none;
            border-radius: 50px;
            padding: 8px 25px;
            font-weight: 700;
            transition: 0.2s;
        }
        .btn-white:hover { background-color: #f8f9fa; transform: scale(1.05); }
        
        @media (max-width: 991px) { .sidebar { width: 70px; } .sidebar-menu li a span { display: none; } .top-navbar, .main-content { margin-left: 70px; } }
    </style>
</head>
<body>

    <!-- SIDEBAR USER -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="barang_dipinjam.php"><i class="fa-solid fa-box-open"></i> <span>Barang yang di Pinjam</span></a></li>
            <li><a href="pengembalian.php"><i class="fa-solid fa-undo-alt"></i> <span>Pengembalian Barang</span></a></li>
        </ul>
        <ul class="sidebar-menu mt-auto mb-3">
            <li class="active"><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <li><a href="logout.php" onclick="return confirm('Yakin ingin keluar?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <!-- TOPBAR -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 28px; font-weight: bold;">Settings</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-semibold" style="font-size: 16px;"><?= strtoupper($nama_user ?? 'USER'); ?></span>
            <img src="<?= $avatar_path; ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        
        <!-- NOTIFIKASI -->
        <?php if (!empty($status_msg)): ?>
            <div class="alert alert-<?= $status_type; ?> alert-dismissible fade show mb-4">
                <?= htmlspecialchars($status_msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- BOX 1: PROFIL -->
        <div class="settings-card">
            <div class="d-flex align-items-center gap-4">
                <img src="<?= $avatar_path; ?>" class="profile-img" alt="Avatar">
                <div>
                    <div style="font-size: 20px; font-weight: 600;">Nama:</div>
                    <div style="font-size: 24px; font-weight: bold;"><?= htmlspecialchars($user_data['nama']); ?></div>
                </div>
            </div>
            <button class="btn-white" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                Ubah
            </button>
        </div>

        <!-- BOX 2: WILAYAH -->
        <div class="settings-card" style="flex-direction: column; align-items: stretch;">
            <h4 style="font-weight: bold; margin-bottom: 15px;">Akun</h4>
            <div class="info-item">
                <span>Bahasa</span>
                <span>Indonesia</span>
            </div>
            <div class="info-item">
                <span>Wilayah</span>
                <span>Jawa timur</span>
            </div>
        </div>

        <!-- BOX 3: AKUN & PASSWORD -->
        <div class="settings-card" style="flex-direction: column; align-items: stretch;">
            <div class="info-item">
                <span>Email/id</span>
                <span><?= htmlspecialchars($user_data['email']); ?></span>
            </div>
            <div class="info-item">
                <span>Ubah Password</span>
                <button class="btn-white" style="padding: 4px 15px; font-size: 14px;" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    Ubah
                </button>
            </div>
        </div>

    </div>

    <!-- MODAL EDIT PROFIL -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #2da5da; color: white;">
                    <h5 class="modal-title"><i class="fa-regular fa-pen-to-square"></i> Edit Profil</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user_data['nama']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Ganti Foto Profil</label>
                            <input type="file" name="foto_profil" class="form-control" accept="image/*">
                            <div class="form-text text-muted">Kosongkan jika tidak ingin mengganti foto.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" style="background-color: #2da5da; border: none;">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL UBAH PASSWORD -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #2da5da; color: white;">
                    <h5 class="modal-title"><i class="fa-solid fa-key"></i> Ubah Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password Lama</label>
                            <input type="password" name="password_lama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password Baru</label>
                            <input type="password" name="password_baru" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Konfirmasi Password Baru</label>
                            <input type="password" name="konfirmasi_password" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" style="background-color: #2da5da; border: none;">Simpan Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>