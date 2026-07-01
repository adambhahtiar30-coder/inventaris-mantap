<?php
session_start();

// 1. PROTEKSI HALAMAN (Hanya user)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. KONEKSI DB
require_once '../config/db.php';

$id_user_login = $_SESSION['user_id'];

// 3. AMBIL DATA DARI FORM
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_peminjaman = intval($_POST['id_peminjaman']);
    $nama_pengembali = trim($_POST['nama_pengembali']);
    $nama_penerima = trim($_POST['nama_penerima']);
    $tanggal_kembali = $_POST['tanggal_kembali'];
    $foto_bukti = null;

    // 4. PROSES UPLOAD FOTO
    if (isset($_FILES['foto_bukti']) && $_FILES['foto_bukti']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/bukti_pengembalian/';
        
        // Buat folder jika belum ada
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_info = pathinfo($_FILES['foto_bukti']['name']);
        $ext = strtolower($file_info['extension']);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($ext, $allowed)) {
            // Rename file agar unik
            $new_filename = 'bukti_' . time() . '_' . uniqid() . '.' . $ext;
            $target_file = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['foto_bukti']['tmp_name'], $target_file)) {
                $foto_bukti = 'bukti_pengembalian/' . $new_filename; // Simpan path relatif
            } else {
                header("Location: upload_kembali.php?msg=Gagal+upload+gambar");
                exit();
            }
        } else {
            header("Location: upload_kembali.php?msg=Format+gambar+tidak+didukung");
            exit();
        }
    } else {
        header("Location: upload_kembali.php?msg=Harap+upload+foto+bukti");
        exit();
    }

    // 5. SIMPAN KE DATABASE (Update tabel peminjaman)
    // Status diubah menjadi 'pending' dan stok BELUM kembali
    $stmt = $pdo->prepare("UPDATE peminjaman 
            SET nama_penerima = ?, 
                tanggal_kembali = ?, 
                foto_bukti = ?, 
                status = 'pending' 
            WHERE id = ? AND user_id = ?");

    if ($stmt->execute([$nama_penerima, $tanggal_kembali, $foto_bukti, $id_peminjaman, $id_user_login])) {
        // Redirect ke halaman pengembalian dengan pesan sukses
        header("Location: pengembalian.php?msg=Pengajuan+berhasil+dikirim,+menunggu+verifikasi+admin");
        exit();
    } else {
        header("Location: upload_kembali.php?msg=Gagal+menyimpan+data");
        exit();
    }
} else {
    header("Location: upload_kembali.php");
    exit();
}
?>