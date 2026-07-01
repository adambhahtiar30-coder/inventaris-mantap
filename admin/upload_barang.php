<?php
session_start();

// 1. Perbaikan Path Redirect (Keluar folder admin, masuk auth)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. Perbaikan Path Koneksi DB (Naik satu tingkat)
require_once '../config/db.php';

// AMBIL NAMA & AVATAR UNTUK TOPBAR
$id_user = $_SESSION['user_id'];
$stmt_avatar = $pdo->prepare("SELECT nama, avatar FROM users WHERE id = ?");
$stmt_avatar->execute([$id_user]);
$user_data = $stmt_avatar->fetch(PDO::FETCH_ASSOC);

$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
$avatar_path = $default_avatar;
if (!empty($user_data['avatar']) && file_exists('../' . $user_data['avatar'])) {
    $avatar_path = '../' . $user_data['avatar'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_barang = $_POST['nama_barang'];
    $tanggal = $_POST['tanggal'];
    $jumlah = intval($_POST['jumlah']);
    $nama_upload = $_POST['nama_upload'];
    $kondisi = $_POST['kondisi'];
    $gambar_path = null;
    
    // 3. Perbaikan Path Upload Gambar
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file_info = pathinfo($_FILES['foto']['name']);
        $ext = strtolower($file_info['extension']);
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($ext, $allowed_ext)) {
            // Folder tujuan naik 1 level keluar admin, lalu masuk uploads/barang
            $upload_dir = '../uploads/barang/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            // Simpan nama file saja (tanpa path), agar dashboard kita bisa menambahkan path-nya sendiri
            $new_filename = time() . '_' . uniqid() . '.' . $ext;
            $target_file = $upload_dir . $new_filename;
            
            if ($_FILES['foto']['size'] > 1048576) {
                // (Logika kompresi gambar yang sudah kamu punya tetap saya pertahankan)
                list($width, $height) = getimagesize($_FILES['foto']['tmp_name']);
                $src = null;
                if ($ext == 'jpg' || $ext == 'jpeg') $src = imagecreatefromjpeg($_FILES['foto']['tmp_name']);
                else if ($ext == 'png') $src = imagecreatefrompng($_FILES['foto']['tmp_name']);
                else if ($ext == 'gif') $src = imagecreatefromgif($_FILES['foto']['tmp_name']);
                if ($src) {
                    $quality = 80; $success_save = false;
                    while ($quality > 20 && !$success_save) {
                        ob_start();
                        if ($ext == 'jpg' || $ext == 'jpeg') imagejpeg($src, null, $quality);
                        else if ($ext == 'png') imagepng($src, null, round(9 * ($quality / 100)));
                        else if ($ext == 'gif') imagegif($src);
                        $compressed_data = ob_get_contents(); ob_end_clean();
                        if (strlen($compressed_data) < 1048576) { file_put_contents($target_file, $compressed_data); $success_save = true; } else { $quality -= 10; }
                    }
                    imagedestroy($src);
                    if (!$success_save) {
                        $new_width = $width * 0.7; $new_height = $height * 0.7;
                        $dst = imagecreatetruecolor($new_width, $new_height);
                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                        imagejpeg($dst, $target_file, 70); imagedestroy($dst);
                    }
                    $gambar_path = $new_filename; // Simpan nama file saja
                }
            } else {
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                    $gambar_path = $new_filename; // Simpan nama file saja
                }
            }
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO barang (nama_barang, tanggal_masuk, jumlah, nama_uploader, kondisi, gambar, dipinjam, sisa_stok) VALUES (?, ?, ?, ?, ?, ?, 0, ?)");
    $stmt->execute([$nama_barang, $tanggal, $jumlah, $nama_upload, $kondisi, $gambar_path, $jumlah]);
    
    // 4. Perbaikan Redirect (Kembali ke dashboard.php, bukan admin_dashboard.php)
    header("Location: dashboard.php"); 
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Upload Barang</title>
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
        .upload-label { font-weight: 600; color: #0a1e3f; }
        .form-control { border: none; border-radius: 4px; padding: 12px 15px; height: auto; }
        .upload-icon-wrapper { position: relative; display: inline-block; margin-top: 5px; }
        .upload-icon-wrapper input[type="file"] { position: absolute; left: 0; top: 0; opacity: 0; width: 100%; height: 100%; cursor: pointer; }
        .btn-upload-icon { width: 60px; height: 60px; border-radius: 50%; background-color: #0b4ca1; color: white; border: none; display: flex; align-items: center; justify-content: center; font-size: 24px; transition: 0.2s; }
        .btn-upload-icon:hover { transform: scale(1.05); background-color: #0a3a7a; }
        .upload-text { display: inline-block; margin-left: 15px; font-weight: 500; color: #0a1e3f; vertical-align: middle; }
        .btn-simpan { background-color: #3ca9e2; color: white; border: none; padding: 10px 30px; font-weight: 600; border-radius: 4px; transition: 0.2s; }
        .btn-simpan:hover { background-color: #2d8fc2; color: white; }
        .btn-batal { background-color: #6c757d; color: white; border: none; padding: 10px 30px; font-weight: 600; border-radius: 4px; transition: 0.2s; text-decoration: none; }
        .btn-batal:hover { background-color: #5a6268; color: white; }
    </style>
</head>
<body>
    <div class="sidebar">
        <ul class="sidebar-menu">
            <!-- Perbaikan Link Dashboard -->
            <li><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li class="active"><a href="upload_barang.php"><i class="fa-solid fa-cloud-upload-alt"></i> <span>upload barang</span></a></li>
            <li><a href="data_barang_masuk.php"><i class="fa-solid fa-archive"></i> <span>Data barang barang Masuk</span></a></li>
            <li><a href="data_barang_pinjam.php"><i class="fa-solid fa-folder-open"></i> <span>Data barang di Pinjam</span></a></li>
            <li><a href="data_user.php"><i class="fa-solid fa-user"></i> <span>Data User</span></a></li>
            <li><a href="data_admin.php"><i class="fa-solid fa-user-shield"></i> <span>Data Admin</span></a></li>
        </ul>
        <ul class="sidebar-menu mt-auto mb-3">
            <li><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <!-- Perbaikan Path Logout -->
            <li><a href="../auth/logout.php" onclick="return confirm('Keluar sistem?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <!-- Perbaikan Path Logo -->
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 28px; font-weight: 500;">Upload Barang</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-semibold"><?= strtoupper($_SESSION['nama'] ?? 'ACON'); ?></span>
            <img src="<?= $avatar_path; ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>
    <div class="main-content">
        <form method="POST" enctype="multipart/form-data">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="mb-4"><label class="upload-label mb-2">Nama Barang</label><input type="text" name="nama_barang" class="form-control" placeholder="Contoh: Laptop ASUS G122" required></div>
                    <div class="mb-4"><label class="upload-label mb-2">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d'); ?>" required></div>
                    <div class="mb-4"><label class="upload-label mb-2">Kondisi barang</label><select name="kondisi" class="form-control"><option value="Baik">Baik</option><option value="Perlu Perbaikan">Perlu Perbaikan</option></select></div>
                    <div class="mt-4">
                        <div class="upload-icon-wrapper"><input type="file" name="foto" accept="image/*" required id="fotoInput"><button type="button" class="btn-upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></button></div>
                        <span class="upload-text" id="fileNameDisplay">upload foto</span>
                        <div class="mt-2 text-muted small" style="font-size: 12px;">*Disarankan gambar di bawah 5MB. Sistem akan otomatis mengkompres jika ukuran > 1MB.</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-4"><label class="upload-label mb-2">Jumlah barang</label><input type="number" name="jumlah" class="form-control" placeholder="Jumlah unit" required></div>
                    <div class="mb-4"><label class="upload-label mb-2">Nama Upload</label><input type="text" name="nama_upload" class="form-control" placeholder="Nama admin/teknisi" required></div>
                    <div class="d-flex gap-3 mt-4 pt-3">
                        <a href="dashboard.php" class="btn-batal">Batal</a>
                        <button type="submit" class="btn-simpan">Simpan Aset</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <script>document.getElementById('fotoInput').addEventListener('change', function() { var fileName = this.files[0] ? this.files[0].name : 'upload foto'; document.getElementById('fileNameDisplay').textContent = fileName; });</script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>