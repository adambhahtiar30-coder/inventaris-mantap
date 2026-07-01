<?php
session_start();

// 1. PATH YANG BENAR (Naik satu level keluar dari folder proses)
require_once '../config/db.php';

// 2. PROTEKSI (Hanya user yang login yang boleh meminjam)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}

$id_user = $_SESSION['user_id'];
$id_barang = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_barang > 0) {
    // 3. CEK APAKAH STOK MASIH ADA
    $cek = $pdo->prepare("SELECT sisa_stok FROM barang WHERE id = ?");
    $cek->execute([$id_barang]);
    $stok = $cek->fetchColumn();

    if ($stok > 0) {
        // 4. KURANGI STOK DAN TAMBAH DATA PEMINJAMAN
        $pdo->beginTransaction(); // Memulai transaksi database agar aman

        try {
            // Kurangi sisa_stok dan tambah dipinjam
            $update = $pdo->prepare("UPDATE barang SET sisa_stok = sisa_stok - 1, dipinjam = dipinjam + 1 WHERE id = ?");
            $update->execute([$id_barang]);

            // Catat peminjaman ke tabel peminjaman
            $pinjam = $pdo->prepare("INSERT INTO peminjaman (user_id, barang_id, tanggal_pinjam, status) VALUES (?, ?, NOW(), 'Dipinjam')");
            $pinjam->execute([$id_user, $id_barang]);

            $pdo->commit(); // Simpan perubahan jika semua berhasil
            header("Location: ../user/dashboard.php?msg=pinjam_sukses");
        } catch (Exception $e) {
            $pdo->rollBack(); // Batalkan jika ada error
            header("Location: ../user/dashboard.php?msg=gagal_pinjam");
        }
    } else {
        header("Location: ../user/dashboard.php?msg=stok_habis");
    }
} else {
    header("Location: ../user/dashboard.php");
}
exit();
?>