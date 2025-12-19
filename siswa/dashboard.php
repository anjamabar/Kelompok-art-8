<?php
session_start();

// Pastikan user sudah login dan memiliki role siswa
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'siswa') {
    header('Location: ../index.php');
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data siswa
$query = "SELECT s.*, k.nama_kelas FROM siswa s 
          LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
          WHERE s.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

// Hitung total kehadiran
$query = "SELECT 
            COUNT(CASE WHEN status = 'hadir' THEN 1 END) as total_hadir,
            COUNT(CASE WHEN status = 'izin' THEN 1 END) as total_izin,
            COUNT(CASE WHEN status = 'sakit' THEN 1 END) as total_sakit,
            COUNT(CASE WHEN status = 'alpa' THEN 1 END) as_total_alpa
          FROM absensi 
          WHERE id_siswa = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $siswa['id_siswa']);
$stmt->execute();
$absensi = $stmt->get_result()->fetch_assoc();

// Ambil jadwal hari ini
$hari_ini = date('N'); // 1 (Senin) sampai 7 (Minggu)
$nama_hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$nama_hari_ini = $nama_hari[$hari_ini % 7];

$query = "SELECT j.*, m.nama_mapel, m.id_mapel, g.nama_guru 
          FROM jadwal j 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          JOIN guru g ON m.id_guru = g.id_guru
          WHERE j.id_kelas = ? AND j.hari = ? 
          ORDER BY j.jam_mulai ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $siswa['id_kelas'], $nama_hari_ini);
$stmt->execute();
$jadwal_hari_ini = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - Sistem Absensi Sekolah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #27ae60;
            --secondary-color: #2ecc71;
            --dark-color: #2c3e50;
            --light-color: #f5f7fa;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
        }
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            min-height: 100vh;
            background-color: var(--dark-color);
            color: white;
            padding: 0;
        }
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li a {
            display: block;
            padding: 0.8rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        .sidebar-menu li a:hover, .sidebar-menu li.active a {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        .sidebar-menu li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .main-content {
            flex: 1;
            padding: 1.5rem;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-weight: 600;
        }
        .stat-card {
            border-left: 4px solid var(--primary-color);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card.hadir { border-left-color: #27ae60; }
        .stat-card.izin { border-left-color: #3498db; }
        .stat-card.sakit { border-left-color: #f39c12; }
        .stat-card.alpa { border-left-color: #e74c3c; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-10 p-4 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Dashboard</h3>
                    <div class="text-muted"><?= date('l, d F Y') ?></div>
                </div>

                <!-- Info Siswa -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Informasi Siswa</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <th width="120">Nama</th>
                                        <td><?= htmlspecialchars($siswa['nama_siswa']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Kelas</th>
                                        <td><?= htmlspecialchars($siswa['nama_kelas']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>wali kelass</th>
                                      
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Selamat datang di sistem absensi online. 
                                    Jangan lupa untuk melakukan absensi sesuai jadwal pelajaran.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistik Kehadiran -->
                <h5 class="mb-3">Statistik Kehadiran</h5>
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card hadir">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-1">Hadir</h6>
                                        <h3 class="mb-0"><?= $absensi['total_hadir'] ?? 0 ?></h3>
                                    </div>
                                    <div class="bg-success bg-opacity-10 p-3 rounded">
                                        <i class="bi bi-check-circle text-success" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card izin">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-1">Izin</h6>
                                        <h3 class="mb-0"><?= $absensi['total_izin'] ?? 0 ?></h3>
                                    </div>
                                    <div class="bg-info bg-opacity-10 p-3 rounded">
                                        <i class="bi bi-info-circle text-info" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card sakit">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-1">Sakit</h6>
                                        <h3 class="mb-0"><?= $absensi['total_sakit'] ?? 0 ?></h3>
                                    </div>
                                    <div class="bg-warning bg-opacity-10 p-3 rounded">
                                        <i class="bi bi-heart-pulse text-warning" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card alpa">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-1">Alpa</h6>
                                        <h3 class="mb-0"><?= $absensi['total_alpa'] ?? 0 ?></h3>
                                    </div>
                                    <div class="bg-danger bg-opacity-10 p-3 rounded">
                                        <i class="bi bi-x-circle text-danger" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Jadwal Hari Ini -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Jadwal Hari Ini (<?= $nama_hari_ini ?>)</h5>
                        <a href="jadwal.php" class="btn btn-sm btn-outline-primary">Lihat Semua Jadwal</a>
                    </div>
                    <div class="card-body">
                        <?php if (count($jadwal_hari_ini) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Jam</th>
                                            <th>Mata Pelajaran</th>
                                            <th>Guru</th>
                                            <th>Ruang</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($jadwal_hari_ini as $jadwal): ?>
                                            <tr>
                                                <td><?= date('H:i', strtotime($jadwal['jam_mulai'])) ?> - <?= date('H:i', strtotime($jadwal['jam_selesai'])) ?></td>
                                                <td><?= htmlspecialchars($jadwal['nama_mapel']) ?></td>
                                                <td><?= htmlspecialchars($jadwal['nama_guru']) ?></td>
                                                <td>Ruang <?= $jadwal['ruang'] ?? '-' ?></td>
                                                <td>
                                                    <?php
                                                    $now = time();
                                                    $jam_mulai = strtotime($jadwal['jam_mulai']);
                                                    $jam_selesai = strtotime($jadwal['jam_selesai']);
                                                    
                                                    if ($now < $jam_mulai) {
                                                        echo '<span class="badge bg-info">Akan Datang</span>';
                                                    } elseif ($now >= $jam_mulai && $now <= $jam_selesai) {
                                                        echo '<span class="badge bg-success">Sedang Berlangsung</span>';
                                                    } else {
                                                        echo '<span class="badge bg-secondary">Selesai</span>';
                                                    }
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">Tidak ada jadwal pelajaran hari ini.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update jam real-time
        function updateJam() {
            const now = new Date();
            const options = { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: false 
            };
            document.getElementById('jam').textContent = now.toLocaleTimeString('id-ID', options);
        }
        
        // Update jam setiap detik
        setInterval(updateJam, 1000);
        updateJam(); // Panggil sekali saat halaman dimuat
    </script>
</body>
</html>