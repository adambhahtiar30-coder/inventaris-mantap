<?php
// --- MATIKAN ERROR DAN BERSIHKAN BUFFER ---
error_reporting(0);
ini_set('display_errors', 0);
while (ob_get_level() > 0) {
    ob_end_clean();
}

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';
require_once '../vendor/setasign/fpdf/fpdf.php'; 

class PDF extends FPDF {} // Kelas standar FPDF

// --- 1. PATH LOGO UTAMA ---
$logo_path = __DIR__ . '/../auth/LOGO SMARD_2.png';
// --- 2. PATH WATERMARK STATIS (Yang sudah kamu buat transparan) ---
$watermark_path = __DIR__ . '/../auth/LOGO_WATERMARK.png';

// --- 3. PROSES DATA PENGEMBALIAN ---
$id_peminjaman = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_peminjaman <= 0) die("ID transaksi tidak valid.");

$stmt = $pdo->prepare("
    SELECT p.tanggal_kembali, p.nama_penerima, b.nama_barang, b.kondisi, p.jumlah
    FROM peminjaman p 
    JOIN barang b ON p.barang_id = b.id 
    WHERE p.id = :id AND p.status = 'Kembali'
");
$stmt->execute([':id' => $id_peminjaman]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$data) die("Data pengembalian tidak ditemukan.");

// --- 4. FORMAT DATA ---
$tanggal_kembali = date('d-m-Y', strtotime($data['tanggal_kembali']));
$nama_penerima = htmlspecialchars($data['nama_penerima'] ?? '-');
$jumlah_kembali = $data['jumlah'] ?? 1;

// --- 5. SETUP FPDF ---
$pdf = new PDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetMargins(15, 15, 20);

// --- WATERMARK LOGO BESAR DI TENGAH (Jika file ada) ---
if (file_exists($watermark_path)) {
    $pdf->Image($watermark_path, 35, 68.5, 140, 160);
}

// --- KOP SURAT LOGO DI KIRI ---
$pdf->Image($logo_path, 15, 12, 18, 22);

$pdf->SetFont('Arial', 'B', 20);
$pdf->Cell(30); // Spacer untuk logo
$pdf->Cell(130, 10, 'Data Barang Kembali', 0, 1, 'C');

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(30);
$pdf->Cell(130, 6, 'SMAN 1 SARADAN', 0, 1, 'C');
$pdf->Ln(12);

// --- STRUKTUR TABEL MERAH MARUN ---
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(179, 0, 0);
$pdf->SetTextColor(255, 255, 255);

$pdf->Cell(15, 12, 'NO', 1, 0, 'C', true);
$pdf->Cell(30, 12, 'Tanggal', 1, 0, 'C', true);
$pdf->Cell(55, 12, 'Nama Barang', 1, 0, 'C', true);
$pdf->Cell(30, 12, 'Kondisi', 1, 0, 'C', true);
$pdf->Cell(20, 12, 'Jumlah', 1, 0, 'C', true);
$pdf->Cell(40, 12, 'Nama Penerima', 1, 1, 'C', true);

// --- DATA ---
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 10);

$pdf->Cell(15, 10, '1', 1, 0, 'C');
$pdf->Cell(30, 10, $tanggal_kembali, 1, 0, 'C');
$pdf->Cell(55, 10, $data['nama_barang'], 1, 0, 'C');
$pdf->Cell(30, 10, $data['kondisi'], 1, 0, 'C');
$pdf->Cell(20, 10, $jumlah_kembali, 1, 0, 'C');
$pdf->Cell(40, 10, $nama_penerima, 1, 1, 'C');

// --- FOOTER DOKUMEN ---
$pdf->Ln(15);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 5, 'Dicetak oleh Sistem Inventaris SMAN 1 Saradan pada ' . date('d-m-Y H:i:s'), 0, 1, 'R');

// --- KELUARKAN PDF ---
$pdf->Output('D', 'Data_Barang_Kembali.pdf');
exit();
?>