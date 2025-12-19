<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

require_once __DIR__ . '/../config.php';

// Inisialisasi koneksi database
$koneksi = getDBConnection();

if (isset($_GET['id'])) {
    $id_jadwal = (int)$_GET['id'];
    
    // Validasi ID
    if ($id_jadwal > 0) {
        // Cek apakah jadwal ada
        $check_query = mysqli_prepare($koneksi, "SELECT id_jadwal FROM jadwal WHERE id_jadwal = ?");
        mysqli_stmt_bind_param($check_query, 'i', $id_jadwal);
        mysqli_stmt_execute($check_query);
        $result = mysqli_stmt_get_result($check_query);
        
        if (mysqli_num_rows($result) > 0) {
            // Hapus jadwal langsung (absensi tidak memiliki relasi langsung dengan jadwal)
            // Data absensi akan tetap ada sebagai histori
            $query = mysqli_prepare($koneksi, "DELETE FROM jadwal WHERE id_jadwal = ?");
            mysqli_stmt_bind_param($query, 'i', $id_jadwal);
            
            if (mysqli_stmt_execute($query)) {
                $_SESSION['success_message'] = 'Jadwal berhasil dihapus';
            } else {
                $_SESSION['error_message'] = 'Gagal menghapus jadwal: ' . mysqli_error($koneksi);
            }
        } else {
            $_SESSION['error_message'] = 'Jadwal tidak ditemukan';
        }
    } else {
        $_SESSION['error_message'] = 'ID jadwal tidak valid';
    }
} else {
    $_SESSION['error_message'] = 'ID jadwal tidak ditemukan';
}

header('Location: data_jadwal.php');
exit();
?>
