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

// --- TAMBAHAN LOGIKA UNTUK MENGAMBIL FOTO PROFIL TERBARU ---
$stmt_user = $pdo->prepare("SELECT nama, avatar FROM users WHERE id = ?");
$stmt_user->execute([$id_user_login]);
$user_data = $stmt_user->fetch(PDO::FETCH_ASSOC);

// Tentukan path avatar
$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
$avatar_path = $default_avatar;
if (!empty($user_data['avatar']) && file_exists('../' . $user_data['avatar'])) {
    $avatar_path = '../' . $user_data['avatar'];
}
// Gunakan nama dari database agar selalu update
$nama_tampil = !empty($user_data['nama']) ? $user_data['nama'] : $nama_user;
// -------------------------------------------------------

// 3. FITUR PENCARIAN (Search Bar)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// 4. QUERY DATA JOIN (Hanya milik user yang sedang login)
$sql = "SELECT 
            p.id AS peminjaman_id, 
            p.tanggal_pinjam, 
            p.status,
            b.nama_barang, 
            b.kondisi, 
            b.gambar 
        FROM peminjaman p 
        INNER JOIN barang b ON p.barang_id = b.id 
        WHERE p.user_id = :user_id";

$params = [':user_id' => $id_user_login];

// Tambahkan filter pencarian jika ada
if (!empty($search)) {
    $sql .= " AND b.nama_barang LIKE :search";
    $params[':search'] = "%$search%";
}
$sql .= " ORDER BY p.tanggal_pinjam DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list_pinjam = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang Pinjaman - MANTAP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-sidebar: #a1e3ee; --bg-navbar: #2da5da; --bg-content: #7ce3e7; }
        body { background-color: var(--bg-content); font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        
        .sidebar { width: 260px; background-color: var(--bg-sidebar); min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 100; padding-top: 20px; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 14px 22px; color: #2c3e50; text-decoration: none; font-weight: 500; transition: 0.3s; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background-color: #3ca9e2; color: white; border-radius: 0 50px 50px 0; margin-right: 15px; }
        .sidebar-menu li a i { margin-right: 15px; width: 25px; text-align: center; }
        
        .top-navbar { 
            background-color: var(--bg-navbar); height: 75px; margin-left: 260px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; color: white; position: fixed; top: 0; right: 0; left: 0; z-index: 90; 
        }
        .main-content { margin-left: 260px; padding: 110px 30px 30px 30px; }

        .table-responsive { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-top: 20px; }
        .table-custom thead th { background-color: #0a4da2; color: white; font-weight: 700; border-bottom: none; padding: 15px 10px; text-align: center; font-size: 15px; }
        .table-custom tbody td { vertical-align: middle; text-align: center; padding: 14px 10px; border-bottom: 1px solid #e9ecef; }
        .table-custom tbody tr:last-child td { border-bottom: none; }

        .preview-actions { display: flex; justify-content: center; gap: 10px; }
        .preview-actions .btn-icon { 
            background: #1a1a1a; color: white; 
            width: 38px; height: 38px; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            text-decoration: none; font-size: 16px; transition: 0.2s; border: none;
        }
        .preview-actions .btn-icon:hover { transform: scale(1.1); background: #333; color: white; }

        .preview-modal-body { text-align: center; padding: 20px; }
        .preview-modal-body img { max-width: 100%; height: auto; max-height: 70vh; object-fit: contain; }

        @media (max-width: 991px) { .sidebar { width: 70px; } .sidebar-menu li a span { display: none; } .top-navbar, .main-content { margin-left: 70px; } }
    </style>
</head>
<body>

    <!-- SIDEBAR USER -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li class="active"><a href="data_pinjam.php"><i class="fa-solid fa-box-open"></i> <span>Barang yang di Pinjam</span></a></li>
            <li><a href="pengembalian.php"><i class="fa-solid fa-undo-alt"></i> <span>Pengembalian Barang</span></a></li>
        </ul>
        <ul class="sidebar-menu mt-auto mb-3">
            <li><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <li><a href="logout.php" onclick="return confirm('Yakin ingin keluar?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <!-- TOPBAR (SEKARANG MENGGUNAKAN AVATAR DARI DATABASE) -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 26px; font-weight: bold;">Data Barang Pinjaman</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <form action="" method="GET" class="d-flex position-relative" style="max-width: 300px;">
                <input type="text" name="search" class="form-control rounded-pill ps-4" placeholder="Cari Barang..." value="<?= htmlspecialchars($search); ?>" style="padding-right: 40px;">
                <button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y border-0 bg-transparent text-white"><i class="fa-solid fa-search"></i></button>
            </form>
            <!-- Nama dan Foto dari database -->
            <span class="fw-semibold" style="font-size: 16px;"><?= strtoupper($nama_tampil ?? 'USER'); ?></span>
            <img src="<?= $avatar_path; ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- TABEL DATA -->
        <div class="table-responsive">
            <table class="table table-custom table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 13%;">Tanggal</th>
                        <th style="width: 25%;">Nama Barang</th>
                        <th style="width: 14%;">Kodisi</th>
                        <th style="width: 18%;">Gambar</th>
                        <th style="width: 15%;">Privew</th>
                        <th style="width: 15%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($list_pinjam) > 0): ?>
                        <?php foreach ($list_pinjam as $p): 
                            // Logika gambar placeholder
                            $gambar_file = '../uploads/barang/' . $p['gambar'];
                            if (!empty($p['gambar']) && file_exists($gambar_file)) {
                                $src_gambar = $gambar_file;
                            } else {
                                $src_gambar = 'https://cdn-icons-png.flaticon.com/512/2716/2716608.png';
                            }
                        ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($p['tanggal_pinjam'])); ?></td>
                            <td class="fw-bold text-start ps-3"><?= htmlspecialchars($p['nama_barang']); ?></td>
                            <td>
                                <span class="badge bg-<?= ($p['kondisi'] == 'Baik') ? 'success' : 'danger'; ?> rounded-pill px-3 py-2">
                                    <?= $p['kondisi']; ?>
                                </span>
                            </td>
                            <td>
                                <img src="<?= $src_gambar; ?>" style="width: 55px; height: auto; object-fit: contain; border-radius: 5px;">
                            </td>
                            
                            <!-- KOLOM PRIVEW -->
                            <td>
                                <div class="preview-actions">
                                    <!-- Preview Gambar -->
                                    <button class="btn-icon" onclick="showImageModal('<?= $src_gambar; ?>', '<?= htmlspecialchars($p['nama_barang']); ?>')">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    
                                    <!-- LOGIKA TOMBOL PDF: HANYA MUNCUL JIKA STATUS == 'Dipinjam' -->
                                    <?php if ($p['status'] == 'Dipinjam'): ?>
                                        <a href="cetak_pdf_pinjam.php?id=<?= $p['peminjaman_id']; ?>" target="_blank" class="btn-icon">
                                            <i class="fa-regular fa-file-pdf"></i>
                                        </a>
                                    <?php else: ?>
                                        <!-- Jika sudah 'Kembali', ganti dengan ikon Selesai (Centang Hijau) -->
                                        <span style="display: flex; align-items: center; justify-content: center; width: 38px; height: 38px;">
                                            <i class="fa-solid fa-check-circle text-success" style="font-size: 20px;"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- KOLOM AKSI -->
                            <td>
                                <?php if ($p['status'] == 'Dipinjam'): ?>
                                    <a href="upload_kembali.php?id=<?= $p['peminjaman_id']; ?>" class="btn btn-warning rounded-pill fw-bold text-white" style="background-color: #f39c12; border: none; padding: 5px 15px;">
                                        Kembalikan
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted"><i class="fa-solid fa-check-circle text-success"></i> Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data peminjaman.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL POP-UP PREVIEW GAMBAR -->
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #2da5da; color: white;">
                    <h5 class="modal-title"><i class="fa-regular fa-image"></i> <span id="modalImageTitle">Preview Barang</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body preview-modal-body">
                    <img id="modalImageDisplay" src="" alt="Preview Barang">
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT MODAL & BOOTSTRAP -->
    <script>
        function showImageModal(imageSrc, barangName) {
            document.getElementById('modalImageDisplay').src = imageSrc;
            document.getElementById('modalImageTitle').innerText = barangName;
            const myModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
            myModal.show();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>