<?php
require_once 'config/db.php';

$email = 'adminbaru@test.com';
$new_pass = '123456';

// Ini akan membuat hash Bcrypt asli dari PHP komputer Anda (100% valid)
$hashed_password = password_hash($new_pass, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
if ($stmt->execute([$hashed_password, $email])) {
    echo "<div style='font-family: sans-serif; text-align: center; margin-top: 100px; padding: 30px; background: #d4edda; border: 1px solid #c3e6cb; color: #155724; border-radius: 10px; max-width: 500px; margin-left: auto; margin-right: auto;'>";
    echo "<h1 style='color: #155724;'>✅ BERHASIL!</h1>";
    echo "<p style='font-size: 18px;'>Password akun <b style='background: #fff; padding: 5px 10px; border-radius: 5px;'>$email</b> telah berhasil di-reset.</p>";
    echo "<p style='font-size: 20px; font-weight: bold;'>Password Baru Anda adalah: <span style='background: #fff; padding: 5px 15px; border-radius: 5px; border: 1px solid #ccc;'>123456</span></p>";
    echo "<br><a href='auth/login.php' style='background: #0a4da2; color: white; padding: 10px 20px; text-decoration: none; border-radius: 50px;'>Klik di sini untuk Login</a>";
    echo "</div>";
} else {
    echo "<div style='color: red; text-align: center; margin-top: 100px;'>Gagal memperbarui password. Pastikan email 'adminbaru@test.com' ada di database.</div>";
}
?>