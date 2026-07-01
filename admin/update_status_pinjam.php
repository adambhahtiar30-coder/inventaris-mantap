<?php
session_start();

// Proteksi: Hanya admin yang bisa mengubah status via AJAX
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die('Unauthorized');
}

require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pinjam = $_POST['id_pinjam'];
    $id_barang = $_POST['id_barang'];
    $status_baru = $_POST['status'];

    // Ambil status saat ini dari database
    $check = $pdo->prepare("SELECT status FROM peminjaman WHERE id = ?");
    $check->execute([$id_pinjam]);
    $current_status = $check->fetchColumn();

    if (!$current_status) {
        echo 'Data tidak ditemukan';
        exit();
    }

    // --- LOGIKA BERDASARKAN STATUS SAAT INI DAN STATUS BARU ---
    
    // 1. Jika admin menyetujui pengembalian (dari pending -> Kembali, atau Dipinjam -> Kembali langsung)
    if ($status_baru == 'Kembali') {
        // Update status menjadi Kembali dan catat tanggal kembali
        $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'Kembali', tanggal_kembali = NOW() WHERE id = ?");
        $stmt->execute([$id_pinjam]);

        // Tambahkan stok barang (hanya jika sebelumnya Dipinjam atau pending)
        // Karena jika sebelumnya pending, stok belum dikurangi, tapi kita tetap tambah agar aman.
        // Sebenarnya, saat user klik Kembalikan di dashboard, stok belum dikurangi. 
        // Tapi logika kita saat ini: stok dikurangi saat user klik Pinjam. 
        // Jika user klik Kembalikan, stok belum kembali sampai admin setujui.
        // Jadi, saat admin setujui (status_baru = Kembali), kita harus menambah stok.
        // Namun jika sebelumnya status Dipinjam dan admin ubah ke Kembali (tanpa pending), stok harus ditambah.
        // Karena stok sudah dikurangi saat pinjam. Maka di sini kita tambah.
        $stmt2 = $pdo->prepare("UPDATE barang SET dipinjam = dipinjam - 1, sisa_stok = sisa_stok + 1 WHERE id = ?");
        $stmt2->execute([$id_barang]);

        echo 'success';
        exit();
    }

    // 2. Jika admin menolak pengembalian (dari pending -> Dipinjam)
    if ($status_baru == 'Dipinjam' && $current_status == 'pending') {
        // Kembalikan status ke Dipinjam (stok tetap, tidak berubah)
        $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'Dipinjam', tanggal_kembali = NULL WHERE id = ?");
        $stmt->execute([$id_pinjam]);
        
        echo 'success';
        exit();
    }

    // 3. Jika admin membatalkan pengembalian yang sudah disetujui (Kembali -> Dipinjam)
    if ($status_baru == 'Dipinjam' && $current_status == 'Kembali') {
        // Kembalikan status ke Dipinjam dan kurangi stok kembali
        $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'Dipinjam', tanggal_kembali = NULL WHERE id = ?");
        $stmt->execute([$id_pinjam]);

        $stmt2 = $pdo->prepare("UPDATE barang SET dipinjam = dipinjam + 1, sisa_stok = sisa_stok - 1 WHERE id = ?");
        $stmt2->execute([$id_barang]);

        echo 'success';
        exit();
    }

    // Jika kombinasi tidak dikenali
    echo 'Invalid action';
}
?>