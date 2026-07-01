<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// --- PERBAIKAN: PANGGIL FILE FPDF LANGSUNG DARI VENDOR ---
require_once '../vendor/setasign/fpdf/fpdf.php'; 

$id_peminjaman = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_peminjaman <= 0) die("ID peminjaman tidak valid.");

$stmt = $pdo->prepare("SELECT p.tanggal_pinjam, p.status, b.nama_barang, b.kondisi, p.jumlah FROM peminjaman p JOIN barang b ON p.barang_id = b.id WHERE p.id = :id");
$stmt->execute([':id' => $id_peminjaman]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$data) die("Data tidak ditemukan.");

// Setup FPDF
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetMargins(15, 15, 15);

// --- WATERMARK LOGO BESAR DI TENGAH HALAMAN ---
$pdf->SetAlpha(0.12); // Transparansi 12%
$pdf->Image('../auth/LOGO%20SMARD_2.png', 35, 68.5, 140, 160);
$pdf->SetAlpha(1.0);

// --- KOP SURAT LOGO DI KIRI ---
$pdf->Image('../auth/LOGO%20SMARD_2.png', 15, 12, 18, 22);

$pdf->SetFont('Arial', 'B', 20);
$pdf->Cell(30); // Spacer untuk logo
$pdf->Cell(130, 10, 'Data Barang Pinjam', 0, 1, 'C');

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(30);
$pdf->Cell(130, 6, 'SMAN 1 SARADAN', 0, 1, 'C');
$pdf->Ln(10);

// --- STRUKTUR TABEL MERAH MARUN ---
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(179, 0, 0);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(15, 12, 'NO', 1, 0, 'C', true);
$pdf->Cell(30, 12, 'Tanggal', 1, 0, 'C', true);
$pdf->Cell(50, 12, 'Nama Barang', 1, 0, 'C', true);
$pdf->Cell(30, 12, 'Kondisi', 1, 0, 'C', true);
$pdf->Cell(25, 12, 'Jumlah', 1, 0, 'C', true);
$pdf->Cell(40, 12, 'Status', 1, 1, 'C', true);

// --- DATA ---
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 10);
$status_text = ($data['status'] == 'Dipinjam') ? 'Pinjam' : (($data['status'] == 'pending') ? 'Menunggu Verifikasi' : 'Kembali');

$pdf->Cell(15, 10, '1', 1, 0, 'C');
$pdf->Cell(30, 10, date('d-m-Y', strtotime($data['tanggal_pinjam'])), 1, 0, 'C');
$pdf->Cell(50, 10, $data['nama_barang'], 1, 0, 'C');
$pdf->Cell(30, 10, $data['kondisi'], 1, 0, 'C');
$pdf->Cell(25, 10, $data['jumlah'], 1, 0, 'C');
$pdf->Cell(40, 10, $status_text, 1, 1, 'C');

$pdf->Output('D', 'Data_Barang_Pinjam.pdf');
exit();
?>