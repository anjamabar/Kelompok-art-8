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

// Ambil data peringatan untuk siswa ini
$peringatan_query = "SELECT pw.*, g.nama_guru, k.nama_kelas as nama_kelas
                    FROM peringatan_wali_kelas pw 
                    JOIN guru g ON pw.id_guru = g.id_guru
                    JOIN kelas k ON pw.id_kelas = k.id_kelas
                    WHERE pw.id_siswa = ? 
                    ORDER BY pw.tanggal DESC";
$stmt = $conn->prepare($peringatan_query);
$stmt->bind_param("i", $siswa['id_siswa']);
$stmt->execute();
$peringatan_list = $stmt->get_result();

$page_title = "Peringatan Siswa";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Sistem Absensi Sekolah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/dark-theme.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        :root {
            --primary-color: #3498db;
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
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            padding: 1.5rem;
            margin-left: 260px;
            width: calc(100% - 260px);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .warning-card {
            border-left: 4px solid #dc3545;
            background: rgba(220, 53, 69, 0.1);
            color: #212529 !important;
            margin-bottom: 1rem;
            padding: 1rem;
            border-radius: 8px;
        }
        
        .warning-mild {
            border-left-color: #ffc107;
            background: rgba(255, 193, 7, 0.1);
            color: #212529 !important;
        }
        
        .warning-moderate {
            border-left-color: #fd7e14;
            background: rgba(253, 126, 20, 0.1);
            color: #212529 !important;
        }
        
        .warning-severe {
            border-left-color: #dc3545;
            background: rgba(220, 53, 69, 0.1);
            color: #212529 !important;
        }
        
        .severity-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .severity-mild {
            background: #ffc107;
            color: #212529;
        }
        
        .severity-moderate {
            background: #fd7e14;
            color: white;
        }
        
        .severity-severe {
            background: #dc3545;
            color: white;
        }
        
        .stat-card {
            border-left: 4px solid var(--primary-color);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #28a745;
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
        
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
        }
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
                    <h3>Peringatan Saya</h3>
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
                                        <th>NIS</th>
                                        <td><?= htmlspecialchars($siswa['nis'] ?? '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th>Kelas</th>
                                        <td><?= htmlspecialchars($siswa['nama_kelas'] ?? 'Belum ada kelas') ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistik Peringatan -->
                <h5 class="mb-3">Statistik Peringatan</h5>
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card" style="border-left-color: #3498db;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-1">Total Peringatan</h6>
                                        <h3 class="mb-0"><?= $peringatan_list->num_rows ?></h3>
                                    </div>
                                    <div class="bg-info bg-opacity-10 p-3 rounded">
                                        <i class="bi bi-exclamation-triangle text-info" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card" style="border-left-color: #ffc107;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-1">Ringan</h6>
                                        <h3 class="mb-0"><?php 
                                            $mild_count = 0;
                                            $peringatan_list->data_seek(0);
                                            while($peringatan = $peringatan_list->fetch_assoc()) {
                                                if($peringatan['tingkat_keparahan'] === 'ringan') $mild_count++;
                                            }
                                            $peringatan_list->data_seek(0);
                                            echo $mild_count;
                                        ?></h3>
                                    </div>
                                    <div class="bg-warning bg-opacity-10 p-3 rounded">
                                        <i class="bi bi-exclamation-triangle text-warning" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card" style="border-left-color: #dc3545;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-1">Sedang & Berat</h6>
                                        <h3 class="mb-0"><?php 
                                            $serious_count = 0;
                                            while($peringatan = $peringatan_list->fetch_assoc()) {
                                                if($peringatan['tingkat_keparahan'] === 'sedang' || $peringatan['tingkat_keparahan'] === 'berat') $serious_count++;
                                            }
                                            $peringatan_list->data_seek(0);
                                            echo $serious_count;
                                        ?></h3>
                                    </div>
                                    <div class="bg-danger bg-opacity-10 p-3 rounded">
                                        <i class="bi bi-exclamation-triangle text-danger" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daftar Peringatan -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Daftar Peringatan</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($peringatan_list->num_rows > 0): ?>
                            <?php while($peringatan = $peringatan_list->fetch_assoc()): ?>
                                <div class="warning-card warning-<?php echo $peringatan['tingkat_keparahan']; ?>">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="d-flex align-items-center mb-2">
                                                <span class="severity-badge severity-<?php echo $peringatan['tingkat_keparahan']; ?> me-2">
                                                    <?php echo ucfirst($peringatan['tingkat_keparahan']); ?>
                                                </span>
                                                <small class="text-muted">
                                                    <i class="bi bi-calendar me-1"></i>
                                                    <?php echo date('d M Y H:i', strtotime($peringatan['tanggal'])); ?>
                                                </small>
                                            </div>
                                            <h6 class="mb-2">
                                                <i class="bi bi-tag me-2"></i><?php echo htmlspecialchars($peringatan['jenis_peringatan']); ?>
                                            </h6>
                                            <p class="mb-2"><?php echo htmlspecialchars($peringatan['deskripsi']); ?></p>
                                            <small class="text-muted">
                                                <i class="bi bi-person-badge me-1"></i>
                                                Diberikan oleh: <?php echo htmlspecialchars($peringatan['nama_guru']); ?> 
                                                (Wali Kelas <?php echo htmlspecialchars($peringatan['nama_kelas']); ?>)
                                            </small>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <div class="mt-3 mt-md-0">
                                                <span class="badge bg-<?php echo $peringatan['status'] === 'aktif' ? 'danger' : 'secondary'; ?>">
                                                    <?php echo ucfirst($peringatan['status'] ?? 'aktif'); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-check-circle"></i>
                                <h5 class="mt-3">Tidak Ada Peringatan</h5>
                                <p>Bagus! Kamu tidak memiliki peringatan saat ini. Tetap pertahankan perilaku baikmu!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>