<?php
session_start();

// 1. Panggil file koneksi database yang sudah dipisah
require_once '../config/db.php'; 

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] == 0) {
                $error = "Akun Anda telah dinonaktifkan.";
            } else {
                // 2. Simpan data penting ke session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];

                // 3. Redirect yang dinamis dan aman (pastikan folder admin & user sudah dibuat)
                if ($user['role'] == 'admin') {
                    // Arahkan ke folder admin di root
                    header("Location: ../admin/dashboard.php");
                } elseif ($user['role'] == 'user') {
                    // Arahkan ke folder user di root
                    header("Location: ../user/dashboard.php");
                } else {
                    // Jika role tidak dikenal (misal typo di database)
                    $error = "Role pengguna tidak valid!";
                }
                exit();
            }
        } else {
            $error = "Email atau Password yang Anda masukkan salah!";
        }
    } else {
        $error = "Semua field wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>MANTAP - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            background-color: #00addc; 
            background-image: url('2.png'); 
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-family: sans-serif;
            overflow-x: hidden;
        }
        .input-group-round {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }
        .input-group-round .form-control {
            border-radius: 50px;
            padding-left: 50px;
            padding-top: 15px;
            padding-bottom: 15px;
            font-size: 16px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .input-group-round .input-icon {
            position: absolute;
            left: 20px;
            color: #a0aec0;
            z-index: 10;
            font-size: 18px;
        }
        .btn-mantap { 
            background-color: #0a4da2; 
            color: white; 
            border-radius: 50px;
            padding-top: 15px;
            padding-bottom: 15px;
            font-weight: 600;
            font-size: 16px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.2);
            border: none;
            transition: background-color 0.2s ease;
        }
        .btn-mantap:hover { 
            background-color: #083c80; 
            color: white; 
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="row align-items-center justify-content-center flex-column-reverse flex-md-row g-4 g-lg-5">
            <div class="col-12 col-md-6 text-center">
                <img src="3.png" alt="Illustration" class="img-fluid" style="max-width: 85%; max-height: 400px; object-fit: contain;">
            </div>
            <div class="col-12 col-sm-9 col-md-5">
                <div class="p-3">
                    <div class="text-center mb-4">
                        <img src="LOGO SMARD_2.png" alt="Logo SMAN 1 Saradan" style="width: 120px; max-width: 100%; height: auto; object-fit: contain;">
                    </div>
                    <?php if($error): ?>
                        <div class="alert alert-danger rounded-5 text-center py-2 mb-4" style="font-size: 14px;"><?= htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <form action="" method="POST" class="d-flex flex-column gap-3">
                        <div class="input-group-round">
                            <span class="input-icon"><i class="fa-regular fa-user"></i></span>
                            <input type="text" name="email" class="form-control" required placeholder="Email atau ID Login">
                        </div>
                        <div class="input-group-round">
                            <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" required placeholder="Password">
                        </div>
                        <button type="submit" class="btn btn-mantap w-100 mt-2">Get Started</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>