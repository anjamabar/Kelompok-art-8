<?php
session_start();

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'siswa') {
    header('Location: dashboard.php');
    exit();
}

// Jika tidak ada sesi, redirect ke halaman login utama
header('Location: ../index.php');
exit();
