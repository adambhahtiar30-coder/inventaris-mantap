<?php
session_start();

// 1. PROTEKSI HALAMAN (Khusus Admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. KONEKSI DB
require_once '../config/db.php';

// AMBIL DATA PROFIL ADMIN (Untuk Avatar di Topbar)
$id_user = $_SESSION['user_id'];
$stmt_avatar = $pdo->prepare("SELECT nama, avatar FROM users WHERE id = ?");
$stmt_avatar->execute([$id_user]);
$user_data = $stmt_avatar->fetch(PDO::FETCH_ASSOC);
$default_avatar = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
$avatar_path = $default_avatar;
if (!empty($user_data['avatar']) && file_exists('../' . $user_data['avatar'])) {
    $avatar_path = '../' . $user_data['avatar'];
}

// 3. FITUR FILTER & PENCARIAN
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_kondisi = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

// 4. QUERY SQL JOIN
$sql = "SELECT 
            p.id AS peminjaman_id, 
            p.tanggal_pinjam, 
            p.jumlah AS jumlah_pinjam, 
            p.status, 
            p.foto_bukti,
            b.id AS barang_id, 
            b.nama_barang, 
            b.kondisi AS kondisi_barang, 
            u.nama AS nama_peminjam 
        FROM peminjaman p 
        JOIN barang b ON p.barang_id = b.id 
        JOIN users u ON p.user_id = u.id 
        WHERE 1=1";

$params = [];
if (!empty($search)) { $sql .= " AND (b.nama_barang LIKE :search OR u.nama LIKE :search)"; $params[':search'] = "%$search%"; }
if (!empty($filter_kondisi)) { $sql .= " AND b.kondisi = :kondisi"; $params[':kondisi'] = $filter_kondisi; }
if (!empty($filter_status)) { $sql .= " AND p.status = :status"; $params[':status'] = $filter_status; }

$sql .= " ORDER BY p.tanggal_pinjam DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list_pinjam = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Barang Pinjam - MANTAP</title>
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

        /* STYLE STATUS */
        .status-select { border: none; border-radius: 50px; padding: 5px 10px; font-weight: bold; width: 100%; cursor: pointer; outline: none; }
        .status-dipinjam { background-color: #ffc107; color: #856404; }
        .status-kembali { background-color: #28a745; color: white; }
        .status-pending { background-color: #17a2b8; color: white; }

        /* TOMBOL SETUJUI / TOLAK */
        .action-pending { display: flex; gap: 8px; justify-content: center; }
        .btn-setujui { background-color: #28a745; color: white; border: none; border-radius: 50px; padding: 5px 15px; font-size: 13px; font-weight: bold; transition: 0.2s; }
        .btn-setujui:hover { background-color: #218838; color: white; }
        .btn-tolak { background-color: #dc3545; color: white; border: none; border-radius: 50px; padding: 5px 15px; font-size: 13px; font-weight: bold; transition: 0.2s; }
        .btn-tolak:hover { background-color: #c82333; color: white; }
        
        .kondisi-select { border: 1px solid #ddd; border-radius: 20px; padding: 2px 8px; font-size: 13px; cursor: pointer; outline: none; }

        /* --- TAMBAHAN: TOMBOL LIAT BUKTI --- */
        .btn-lihat-bukti {
            background: #17a2b8; color: white; border: none; border-radius: 50px;
            padding: 4px 12px; font-size: 12px; font-weight: bold; text-decoration: none;
            transition: 0.2s; cursor: pointer;
        }
        .btn-lihat-bukti:hover { background: #138496; color: white; }

        /* MODAL PREVIEW BUKTI */
        .modal-img-container { text-align: center; padding: 10px; }
        .modal-img-container img { max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 8px; }

        @media (max-width: 991px) { .sidebar { width: 70px; } .sidebar-menu li a span { display: none; } .top-navbar, .main-content { margin-left: 70px; } }
    </style>
</head>
<body>

    <!-- SIDEBAR ADMIN -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="upload_barang.php"><i class="fa-solid fa-cloud-upload-alt"></i> <span>Upload Barang</span></a></li>
            <li><a href="data_barang_masuk.php"><i class="fa-solid fa-archive"></i> <span>Data Barang Masuk</span></a></li>
            <li class="active"><a href="data_barang_pinjam.php"><i class="fa-solid fa-folder-open"></i> <span>Data Barang Dipinjam</span></a></li>
            <li><a href="data_user.php"><i class="fa-solid fa-user"></i> <span>Data User</span></a></li>
            <li><a href="data_admin.php"><i class="fa-solid fa-user-shield"></i> <span>Data Admin</span></a></li>
        </ul>
        <ul class="sidebar-menu mt-auto mb-3">
            <li><a href="settings.php"><i class="fa-solid fa-cog"></i> <span>Settings</span></a></li>
            <li><a href="../auth/logout.php" onclick="return confirm('Keluar sistem?')"><i class="fa-solid fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <!-- TOPBAR -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <img src="../auth/LOGO%20SMARD_2.png" style="height: 40px;" alt="Logo">
            <span style="font-size: 24px; font-weight: bold;">Data Barang Dipinjam</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <form action="" method="GET" class="d-flex position-relative" style="max-width: 350px;">
                <input type="text" name="search" class="form-control rounded-pill ps-4" placeholder="Cari Barang / Peminjam..." value="<?= htmlspecialchars($search); ?>" style="padding-right: 40px;">
                <button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y border-0 bg-transparent"><i class="fa-solid fa-search"></i></button>
            </form>
            <span class="fw-semibold"><?= strtoupper($user_data['nama'] ?? $_SESSION['nama'] ?? 'ACON'); ?></span>
            <img src="<?= $avatar_path; ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.5); object-fit: cover;">
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- TOMBOL EXPORT -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="global-print-box">
                <a href="cetak_all_pinjam.php<?= (!empty($search) ? '?search='.$search : ''); ?>" target="_blank"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                <div class="divider"></div>
                <a href="export_all_pinjam.php<?= (!empty($search) ? '?search='.$search : ''); ?>"><i class="fa-solid fa-file-excel"></i> EXCEL</a>
            </div>
        </div>

        <!-- DROPDOWN FILTER -->
        <form id="form_filter" method="GET" class="d-flex flex-wrap gap-3 mb-4">
            <a href="data_barang_pinjam.php" class="filter-pill text-decoration-none <?= (empty($filter_kondisi) && empty($filter_status)) ? 'border border-primary border-2' : ''; ?>"><span>Semua Data barang</span></a>
            
            <div class="filter-pill">
                <span>Perkodisi</span>
                <select name="kondisi" onchange="document.getElementById('form_filter').submit()">
                    <option value="">-- Pilih --</option>
                    <option value="Baik" <?= ($filter_kondisi == 'Baik') ? 'selected' : ''; ?>>Baik</option>
                    <option value="Perlu Perbaikan" <?= ($filter_kondisi == 'Perlu Perbaikan') ? 'selected' : ''; ?>>Perlu Perbaikan</option>
                </select>
                <i class="fa-solid fa-chevron-down text-muted ms-1" style="font-size: 12px;"></i>
            </div>

            <div class="filter-pill">
                <span>Status Pinjam</span>
                <select name="status" onchange="document.getElementById('form_filter').submit()">
                    <option value="">-- Status --</option>
                    <option value="Dipinjam" <?= ($filter_status == 'Dipinjam') ? 'selected' : ''; ?>>Belum Kembali</option>
                    <option value="pending" <?= ($filter_status == 'pending') ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
                    <option value="Kembali" <?= ($filter_status == 'Kembali') ? 'selected' : ''; ?>>Sudah Kembali</option>
                </select>
                <i class="fa-solid fa-chevron-down text-muted ms-1" style="font-size: 12px;"></i>
            </div>
        </form>

        <!-- TABEL DATA -->
        <div class="table-responsive">
            <table class="table table-custom table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 11%;">Tanggal</th>
                        <th style="width: 17%;">Nama Barang</th>
                        <th style="width: 11%;">Kodisi</th>
                        <th style="width: 9%;">Jumlah</th>
                        <th style="width: 16%;">Peminjam</th>
                        <th style="width: 15%;">Bukti</th>
                        <th style="width: 21%;">Aksi (Status)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($list_pinjam) > 0): ?>
                        <?php foreach($list_pinjam as $p): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($p['tanggal_pinjam'])); ?></td>
                            <td class="fw-bold text-start ps-3"><?= htmlspecialchars($p['nama_barang']); ?></td>
                            
                            <!-- KOLOM KONDISI -->
                            <td>
                                <select class="kondisi-select" onchange="updateKondisi(<?= $p['barang_id']; ?>, this.value)">
                                    <option value="Baik" <?= ($p['kondisi_barang'] == 'Baik') ? 'selected' : ''; ?>>Baik</option>
                                    <option value="Perlu Perbaikan" <?= ($p['kondisi_barang'] == 'Perlu Perbaikan') ? 'selected' : ''; ?>>Perlu Perbaikan</option>
                                </select>
                            </td>

                            <td><span class="fw-bold fs-5"><?= $p['jumlah_pinjam']; ?></span></td>
                            <td class="text-start ps-3"><?= htmlspecialchars($p['nama_peminjam']); ?></td>
                            
                           <!-- KOLOM BUKTI (Perbaikan Path Modal) -->
<td>
    <?php if (!empty($p['foto_bukti'])): 
        // 1. Buat URL Absolut agar 100% akurat
        $bukti_url = 'http://mantap.test/uploads/' . $p['foto_bukti'];
    ?>
        <button class="btn-lihat-bukti" onclick="showBuktiModal('<?= $bukti_url; ?>')">
            📷 Lihat Bukti
        </button>
    <?php else: ?>
        <span class="text-muted" style="font-size: 12px;">-</span>
    <?php endif; ?>
</td>
                            
                            <!-- KOLOM AKSI (Logika Verifikasi) -->
                            <td>
                                <?php if ($p['status'] == 'Dipinjam'): ?>
                                    <!-- Status Belum Kembali (Dropdown) -->
                                    <select class="status-select status-dipinjam" onchange="updateStatus(<?= $p['peminjaman_id']; ?>, <?= $p['barang_id']; ?>, this.value)">
                                        <option value="Dipinjam" selected>BELUM</option>
                                        <option value="Kembali">KEMBALI</option>
                                    </select>

                                <?php elseif ($p['status'] == 'pending'): ?>
                                    <!-- Status Menunggu Verifikasi (Tombol Setujui / Tolak) -->
                                    <div class="action-pending">
                                        <button class="btn-setujui" onclick="updateStatus(<?= $p['peminjaman_id']; ?>, <?= $p['barang_id']; ?>, 'Kembali')">✅ Setujui</button>
                                        <button class="btn-tolak" onclick="updateStatus(<?= $p['peminjaman_id']; ?>, <?= $p['barang_id']; ?>, 'Dipinjam')">❌ Tolak</button>
                                    </div>

                                <?php elseif ($p['status'] == 'Kembali'): ?>
                                    <!-- Status Selesai -->
                                    <span class="badge bg-success rounded-pill px-3 py-2"><i class="fa-solid fa-check-circle"></i> Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data peminjaman.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL POP-UP UNTUK LIHAT BUKTI FOTO -->
    <div class="modal fade" id="buktiModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #17a2b8; color: white;">
                    <h5 class="modal-title"><i class="fa-regular fa-image"></i> Bukti Pengembalian</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-img-container">
                    <img id="buktiImageDisplay" src="" alt="Bukti Pengembalian">
                </div>
            </div>
        </div>
    </div>
    
        <!-- JAVASCRIPT AJAX & MODAL -->
    <script>
        // Fungsi Update Status (Setujui / Tolak / Kembali)
        function updateStatus(id_pinjam, id_barang, status_baru) {
            let pesan = '';
            if(status_baru === 'Kembali') {
                pesan = 'Yakin ingin menyetujui pengembalian barang ini? Stok akan otomatis bertambah.';
            } else if(status_baru === 'Dipinjam') {
                pesan = 'Yakin ingin menolak pengembalian ini? Status akan kembali ke Dipinjam.';
            } else {
                pesan = 'Yakin ingin mengubah status peminjaman ini?';
            }
            
            if(!confirm(pesan)) return;
            
            fetch('update_status_pinjam.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id_pinjam=' + id_pinjam + '&id_barang=' + id_barang + '&status=' + status_baru
            })
            .then(response => response.text())
            .then(data => {
                if(data.trim() === 'success') {
                    location.reload();
                } else {
                    alert('Terjadi kesalahan: ' + data);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal menghubungi server.');
            });
        }

        // Fungsi Update Kondisi Barang
        function updateKondisi(id_barang, kondisi_baru) {
            fetch('update_kondisi_barang.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id_barang=' + id_barang + '&kondisi=' + kondisi_baru
            })
            .then(response => response.text())
            .then(data => {
                if(data.trim() !== 'success') {
                    alert('Gagal mengupdate kondisi: ' + data);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal menghubungi server.');
            });
        }

        // Fungsi Menampilkan Modal Bukti Foto (Dengan Penanganan Error)
        function showBuktiModal(imageSrc) {
            const imgElement = document.getElementById('buktiImageDisplay');
            imgElement.src = imageSrc;
            imgElement.onerror = function() {
                this.src = 'https://via.placeholder.com/300x300?text=Foto+Tidak+Ditemukan';
            };
            const myModal = new bootstrap.Modal(document.getElementById('buktiModal'));
            myModal.show();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>