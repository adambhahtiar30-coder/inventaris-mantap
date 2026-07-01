<?php
session_start();

// 1. PROTEKSI HALAMAN (Hanya Admin yang boleh akses)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php"); // Berada di folder yang sama (auth/)
    exit();
}

// 2. KONEKSI DB (Pakai __DIR__ agar 100% anti-error)
$db_path = __DIR__ . '/../config/db.php';
if (!file_exists($db_path)) {
    die("Koneksi database gagal: File db.php tidak ditemukan.");
}
require_once $db_path;

$error = '';

// 3. PROSES BACKEND SAAT TOMBOL DIKLIK
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email_id = trim($_POST['email_id']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi input
    if (empty($nama_lengkap) || empty($email_id) || empty($password) || empty($confirm_password)) {
        $error = "Semua field harus diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        // Cek apakah Email sudah terdaftar
        $cek_email = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $cek_email->execute([$email_id]);

        if ($cek_email->fetch()) {
            $error = "Email / ID Login sudah terdaftar! Gunakan email lain.";
        } else {
            // Enkripsi password
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            // Simpan ke tabel users dengan role = 'admin'
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role, status) VALUES (?, ?, ?, 'admin', 1)");
            if ($stmt->execute([$nama_lengkap, $email_id, $hashed_password])) {
                // 4. SET FLASH MESSAGE & REDIRECT KE HALAMAN DATA ADMIN
                $_SESSION['flash_message'] = "Admin baru berhasil ditambahkan!";
                $_SESSION['flash_type'] = "success";
                header("Location: ../admin/data_admin.php");
                exit();
            } else {
                $error = "Terjadi kesalahan sistem saat menyimpan data. Coba lagi.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Data Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* --- TEMA DAN BACKGROUND (Sesuai Mockup) --- */
        body {
            background-color: #7ce3e7;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            /* Dekorasi Garis Melengkung */
            position: relative;
            overflow: hidden;
        }
        /* Garis lengkung estetis di latar belakang */
        body::before, body::after {
            content: '';
            position: absolute;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }
        body::before {
            width: 80vw;
            height: 80vh;
            top: -20vh;
            left: -20vw;
        }
        body::after {
            width: 60vw;
            height: 60vh;
            bottom: -10vh;
            right: -10vw;
        }

        /* --- KONTENER UTAMA --- */
        .wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 800px;
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .logo-area { margin-bottom: 10px; }
        .logo-area img { height: 80px; width: auto; }

        .main-title {
            font-size: 38px;
            font-weight: 600;
            color: #000;
            margin-bottom: 35px;
            text-align: center;
            letter-spacing: 0.5px;
        }

        /* --- FORM INPUT 2 KOLOM --- */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px 40px;
            width: 100%;
            margin-bottom: 30px;
        }

        .input-group {
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .input-group label {
            font-size: 16px;
            font-weight: 500;
            color: #000;
            margin-bottom: 6px;
        }
        .input-group input {
            width: 100%;
            padding: 14px 18px;
            padding-right: 45px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            background-color: #ffffff;
            outline: none;
            box-sizing: border-box;
        }
        .input-group input::placeholder { color: #888; font-style: italic; }

        /* --- TOMBOL SHOW/HIDE PASSWORD --- */
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 42px; /* Mengikuti posisi input */
            cursor: pointer;
            color: #333;
            font-size: 18px;
        }

        /* --- TOMBOL SUBMIT --- */
        .submit-area { width: 100%; display: flex; justify-content: flex-start; margin-top: 10px; }
        .btn-upload {
            background-color: #ffffff;
            border: none;
            padding: 12px 35px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            color: #000;
            cursor: pointer;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
            transition: 0.2s ease;
        }
        .btn-upload:hover { transform: scale(1.02); box-shadow: 0 6px 12px rgba(0,0,0,0.1); }

        /* --- PESAN ERROR --- */
        .alert-box {
            width: 100%;
            padding: 12px 18px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 650px) { .form-grid { grid-template-columns: 1fr; gap: 20px; } .main-title { font-size: 28px; } }
    </style>
</head>
<body>

    <div class="wrapper">
        
        <!-- 1. LOGO & JUDUL -->
        <div class="logo-area">
            <!-- PATH LOGO DIPERBAIKI (Berada di folder yang sama) -->
            <img src="LOGO%20SMARD_2.png" alt="Logo SMA Negeri 1 Saradan">
        </div>
        <h1 class="main-title">Upload Data Admin</h1>

        <!-- 2. PESAN ERROR -->
        <?php if (!empty($error)): ?>
            <div class="alert-box"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- 3. FORM INPUT 2 KOLOM -->
        <form method="POST" class="form-grid">
            
            <!-- Kiri Atas: Nama Lengkap -->
            <div class="input-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Daniel Gallego" required>
            </div>

            <!-- Kanan Atas: Email,id -->
            <div class="input-group">
                <label for="email_id">Email,id</label>
                <input type="text" id="email_id" name="email_id" placeholder="hello@reallygreatsite.com" required>
            </div>

            <!-- Kiri Bawah: Password -->
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="**********" required>
                <i class="fa-solid fa-eye-slash toggle-password" onclick="togglePassword('password', this)"></i>
            </div>

            <!-- Kanan Bawah: Confirm Password -->
            <div class="input-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="**********" required>
                <i class="fa-solid fa-eye-slash toggle-password" onclick="togglePassword('confirm_password', this)"></i>
            </div>

            <!-- 4. TOMBOL SUBMIT -->
            <div class="submit-area">
                <button type="submit" class="btn-upload">Upload</button>
            </div>

        </form>

    </div>

    <!-- SCRIPT JAVASCRIPT FUNGSI SHOW/HIDE PASSWORD -->
    <script>
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            } else {
                input.type = "password";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            }
        }
    </script>

</body>
</html>