<?php
session_start();

// Hancurkan semua data sesi
session_destroy();

// Kembalikan user ke halaman login
header("Location: ../auth/login.php");
exit();
?>