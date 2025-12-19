<?php
session_start();
require_once '../php/dashboard_functions.php';
require_once '../php/siswa_functions.php';

// Check login and get database connection
$user_id = checkAdminLogin();
$conn = getDatabaseConnection();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID mata pelajaran tidak valid";
    header("Location: data_mapel.php");
    exit();
}

$id_mapel = (int)$_GET['id'];

// Cek apakah mapel digunakan di tabel jadwal
$check_query = "SELECT COUNT(*) as total FROM jadwal WHERE id_mapel = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, "i", $id_mapel);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if ($row['total'] > 0) {
    $_SESSION['error'] = "Tidak dapat menghapus mata pelajaran karena sudah digunakan dalam jadwal";
    header("Location: data_mapel.php");
    exit();
}

// Hapus data mapel
$query = "DELETE FROM mapel WHERE id_mapel = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_mapel);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Data mata pelajaran berhasil dihapus";
} else {
    $_SESSION['error'] = "Gagal menghapus data: " . mysqli_error($conn);
}

header("Location: data_mapel.php");
exit();
?>
