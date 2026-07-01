<?php
session_start();

// 1. PATH YANG BENAR
require_once '../config/db.php';

// 2. PROTEKSI
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}

$id_user = $_SESSION['user_id'];
$id_barang = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_barang > 0) {
    $pdo->beginTransaction();

    try {
        // 3. UPDATE STATUS PEMINJAMAN MENJADI 'Kembali'
        $updatePinjam = $pdo->prepare("UPDATE peminjaman SET status = 'Kembali', tanggal_kembali = NOW() WHERE user_id = ? AND barang_id = ? AND status = 'Dipinjam'");
        $updatePinjam->execute([$id_user, $id_barang]);

        // 4. KEMBALIKAN STOK (sisa_stok +1, dipinjam -1)
        $updateStok = $pdo->prepare("UPDATE barang SET sisa_stok = sisa_stok + 1, dipinjam = dipinjam - 1 WHERE id = ?");
        $updateStok->execute([$id_barang]);

        $pdo->commit();
        header("Location: ../user/dashboard.php?msg=kembali_sukses");
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: ../user/dashboard.php?msg=gagal_kembali");
    }
} else {
    header("Location: ../user/dashboard.php");
}
exit();
?>