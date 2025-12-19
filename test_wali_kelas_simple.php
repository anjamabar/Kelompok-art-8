<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'guru') {
    die("Silakan login sebagai guru terlebih dahulu");
}

$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

echo "<h2>Debug Wali Kelas Sederhana</h2>";
echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>User Role: " . $_SESSION['user_role'] . "</p>";
echo "<p>User Name: " . ($_SESSION['nama'] ?? 'Unknown') . "</p>";

// Cek apakah guru adalah wali kelas
$query = "SELECT g.*, k.nama_kelas, k.id_kelas FROM guru g 
          LEFT JOIN kelas k ON g.id_guru = k.id_wali 
          WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$wali_kelas = $result->fetch_assoc();

echo "<h3>Hasil Query Wali Kelas:</h3>";
if ($wali_kelas) {
    echo "<pre>";
    print_r($wali_kelas);
    echo "</pre>";
    
    $is_wali_kelas = !empty($wali_kelas) && !empty($wali_kelas['id_kelas']);
    echo "<p><strong>Status Wali Kelas: " . ($is_wali_kelas ? 'YES' : 'NO') . "</strong></p>";
    
    if ($is_wali_kelas) {
        echo "<p>Kelas: " . $wali_kelas['nama_kelas'] . "</p>";
        
        // Cek siswa di kelas
        $siswa_query = "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = ?";
        $stmt = $conn->prepare($siswa_query);
        $stmt->bind_param("i", $wali_kelas['id_kelas']);
        $stmt->execute();
        $siswa_result = $stmt->get_result()->fetch_assoc();
        echo "<p>Total Siswa di Kelas: " . $siswa_result['total'] . "</p>";
        
        // Cek tabel peringatan_wali_kelas
        $table_check = $conn->query("SHOW TABLES LIKE 'peringatan_wali_kelas'");
        echo "<p>Tabel peringatan_wali_kelas ada: " . ($table_check->num_rows > 0 ? 'YES' : 'NO') . "</p>";
        
        if ($table_check->num_rows > 0) {
            $peringatan_query = "SELECT COUNT(*) as total FROM peringatan_wali_kelas WHERE id_kelas = ? AND id_guru = ?";
            $stmt = $conn->prepare($peringatan_query);
            $stmt->bind_param("ii", $wali_kelas['id_kelas'], $wali_kelas['id_guru']);
            $stmt->execute();
            $peringatan_result = $stmt->get_result()->fetch_assoc();
            echo "<p>Total Peringatan: " . $peringatan_result['total'] . "</p>";
        }
    }
} else {
    echo "<p>Tidak ada data guru untuk user ini!</p>";
}

$conn->close();
?>
