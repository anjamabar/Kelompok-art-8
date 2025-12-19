<?php
session_start();

// Cek apakah user sudah login dan memiliki role admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

// Koneksi database
$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data admin
$admin_id = $_SESSION['user_id'];
$query = "SELECT * FROM admin WHERE id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Hitung total siswa
$query = "SELECT COUNT(*) as total FROM siswa";
$result = $conn->query($query);
$total_siswa = $result->fetch_assoc()['total'];

// Hitung total guru
$query = "SELECT COUNT(*) as total FROM guru";
$result = $conn->query($query);
$total_guru = $result->fetch_assoc()['total'];

// Hitung total kelas
$query = "SELECT COUNT(*) as total FROM kelas";
$result = $conn->query($query);
$total_kelas = $result->fetch_assoc()['total'];

// Hitung total mapel
$query = "SELECT COUNT(*) as total FROM mapel";
$result = $conn->query($query);
$total_mapel = $result->fetch_assoc()['total'];

// Set judul halaman
$page_title = "Dashboard Admin";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Sistem Absensi Sekolah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
     <!-- Replace the entire sidebar section in dashboard.php with this: -->
<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Dashboard Admin</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Cards -->
            <div class="card-container">
                <div class="card">
                    <h3>Total Siswa</h3>
                    <p>Jumlah siswa terdaftar</p>
                    <div class="number"><?php echo number_format($total_siswa); ?></div>
                    <a href="data_siswa.php" class="btn">Lihat Detail</a>
                </div>
                <div class="card">
                    <h3>Total Guru</h3>
                    <p>Jumlah guru terdaftar</p>
                    <div class="number"><?php echo number_format($total_guru); ?></div>
                    <a href="data_guru.php" class="btn">Lihat Detail</a>
                </div>
                <div class="card">
                    <h3>Kelas</h3>
                    <p>Jumlah kelas aktif</p>
                    <div class="number"><?php echo number_format($total_kelas); ?></div>
                    <a href="data_kelas.php" class="btn">Lihat Detail</a>
                </div>
                <div class="card">
                    <h3>Mata Pelajaran</h3>
                    <p>Total mata pelajaran</p>
                    <div class="number"><?php echo number_format($total_mapel); ?></div>
                    <a href="data_mapel.php" class="btn">Lihat Detail</a>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <h3>Aktivitas Terbaru</h3>
                <p>Belum ada aktivitas terbaru</p>
            </div>
        </main>
    </div>
</body>
</html>
