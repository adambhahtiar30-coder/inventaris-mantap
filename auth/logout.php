<?php
session_start();

// Hancurkan semua sesi
session_destroy();

// Arahkan kembali ke halaman login (berada di folder yang sama, jadi cukup login.php)
header("Location: login.php");
exit();
?>