<?php
session_start();

// Check if user is logged in and has guru role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'guru') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get kelas parameter
$kelas_id = $_GET['kelas'] ?? '';

if (empty($kelas_id)) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit();
}

// Connect to database
$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

// Get current guru info
$guru_query = "SELECT g.* FROM guru g WHERE g.id_user = ?";
$stmt = $conn->prepare($guru_query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

// Verify that this guru is wali kelas for the requested class or has access
$kelas_query = "SELECT * FROM kelas WHERE id_kelas = ? AND id_wali = ?";
$stmt = $conn->prepare($kelas_query);
$stmt->bind_param("ii", $kelas_id, $guru['id_guru']);
$stmt->execute();
$kelas_check = $stmt->get_result()->fetch_assoc();

if (!$kelas_check) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Access denied']);
    exit();
}

// Get students for the selected class
$siswa_query = "SELECT s.id_siswa, s.nama_siswa, s.nis 
               FROM siswa s 
               WHERE s.id_kelas = ? 
               ORDER BY s.nama_siswa";
$stmt = $conn->prepare($siswa_query);
$stmt->bind_param("i", $kelas_id);
$stmt->execute();
$siswa_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

header('Content-Type: application/json');
echo json_encode($siswa_list);

$conn->close();
?>
