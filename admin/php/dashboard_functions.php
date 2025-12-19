<?php
// Fungsi untuk memeriksa login admin
function checkAdminLogin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $redirect_url = $base_url . '/ABSEN%20SISWA/admin/index.php';
        header('Location: ' . $redirect_url);
        exit();
    }
    return $_SESSION['user_id'];
}

// Fungsi untuk mendapatkan koneksi database
function getDatabaseConnection() {
    $conn = new mysqli('localhost', 'root', '', 'sekolah');
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    return $conn;
}