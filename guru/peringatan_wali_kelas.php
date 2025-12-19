<?php
session_start();

// Pastikan user sudah login dan memiliki role guru
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'guru') {
    header('Location: ../index.php');
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Cek apakah guru adalah wali kelas
$query = "SELECT g.*, k.nama_kelas, k.id_kelas FROM guru g 
          LEFT JOIN kelas k ON g.id_guru = k.id_wali 
          WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$wali_kelas = $stmt->get_result()->fetch_assoc();

// Jika bukan wali kelas, redirect ke dashboard
if (!$wali_kelas['id_kelas']) {
    header('Location: dashboard.php');
    exit();
}

// Handle tambah peringatan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_warning'])) {
    $id_siswa = $_POST['id_siswa'];
    $jenis_peringatan = $_POST['jenis_peringatan'];
    $deskripsi = $_POST['deskripsi'];
    $tingkat_keparahan = $_POST['tingkat_keparahan'];
    
    $insert_query = "INSERT INTO peringatan_wali_kelas 
                    (id_kelas, id_siswa, id_guru, jenis_peringatan, deskripsi, tingkat_keparahan) 
                    VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("iiisss", 
        $wali_kelas['id_kelas'], $id_siswa, $wali_kelas['id_guru'], 
        $jenis_peringatan, $deskripsi, $tingkat_keparahan
    );
    
    if ($stmt->execute()) {
        $success_message = "Peringatan berhasil ditambahkan!";
    } else {
        $error_message = "Gagal menambahkan peringatan: " . $conn->error;
    }
}

// Handle hapus peringatan
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id_peringatan = $_GET['id'];
    
    // Hanya hapus peringatan dari kelas yang diampu oleh wali kelas ini
    $delete_query = "DELETE FROM peringatan_wali_kelas 
                    WHERE id_peringatan = ? AND id_kelas = ? AND id_guru = ?";
    
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("iii", $id_peringatan, $wali_kelas['id_kelas'], $wali_kelas['id_guru']);
    
    if ($stmt->execute()) {
        $success_message = "Peringatan berhasil dihapus!";
        header("Location: peringatan_wali_kelas.php?success=1");
        exit();
    } else {
        $error_message = "Gagal menghapus peringatan: " . $conn->error;
    }
}

// Ambil data siswa di kelas tersebut
$siswa_query = "SELECT s.* FROM siswa s WHERE s.id_kelas = ? ORDER BY s.nama_siswa";
$stmt = $conn->prepare($siswa_query);
$stmt->bind_param("i", $wali_kelas['id_kelas']);
$stmt->execute();
$siswa_list = $stmt->get_result();

// Ambil data peringatan
$peringatan_query = "SELECT pw.*, s.nama_siswa, s.nis 
                    FROM peringatan_wali_kelas pw 
                    JOIN siswa s ON pw.id_siswa = s.id_siswa 
                    WHERE pw.id_kelas = ? AND pw.id_guru = ? 
                    ORDER BY pw.tanggal DESC";
$stmt = $conn->prepare($peringatan_query);
$stmt->bind_param("ii", $wali_kelas['id_kelas'], $wali_kelas['id_guru']);
$stmt->execute();
$peringatan_list = $stmt->get_result();

$page_title = "Peringatan Wali Kelas";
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
        /* Container layout untuk sidebar */
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            margin-left: 260px;
            width: calc(100% - 260px);
            overflow-y: auto;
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
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .warning-card {
            border-left: 4px solid #dc3545;
            background: rgba(220, 53, 69, 0.1);
            color: white !important;
        }
        .warning-mild {
            border-left-color: #ffc107;
            background: rgba(255, 193, 7, 0.1);
            color: white !important;
        }
        .warning-moderate {
            border-left-color: #fd7e14;
            background: rgba(253, 126, 20, 0.1);
            color: white !important;
        }
        .warning-severe {
            border-left-color: #dc3545;
            background: rgba(220, 53, 69, 0.1);
            color: white !important;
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
        .stats-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-hover));
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }
        .table thead th {
            color: white !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1><i class="bi bi-exclamation-triangle me-2"></i>Peringatan Wali Kelas</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['nama'] ?? 'Guru'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama'] ?? 'G', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Alerts -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i>
                    Operasi berhasil dilakukan!
                </div>
            <?php endif; ?>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <h5><i class="bi bi-people me-2"></i>Total Siswa</h5>
                        <h3><?php echo $siswa_list->num_rows; ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
                        <h5><i class="bi bi-exclamation-triangle me-2"></i>Ringan</h5>
                        <h3><?php 
                            $mild_count = 0;
                            while($peringatan = $peringatan_list->fetch_assoc()) {
                                if($peringatan['tingkat_keparahan'] === 'ringan') $mild_count++;
                            }
                            $peringatan_list->data_seek(0);
                            echo $mild_count;
                        ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, #fd7e14, #e55a00);">
                        <h5><i class="bi bi-exclamation-triangle me-2"></i>Sedang</h5>
                        <h3><?php 
                            $moderate_count = 0;
                            while($peringatan = $peringatan_list->fetch_assoc()) {
                                if($peringatan['tingkat_keparahan'] === 'sedang') $moderate_count++;
                            }
                            $peringatan_list->data_seek(0);
                            echo $moderate_count;
                        ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card" style="background: linear-gradient(135deg, #dc3545, #c82333);">
                        <h5><i class="bi bi-exclamation-triangle me-2"></i>Berat</h5>
                        <h3><?php 
                            $severe_count = 0;
                            while($peringatan = $peringatan_list->fetch_assoc()) {
                                if($peringatan['tingkat_keparahan'] === 'berat') $severe_count++;
                            }
                            $peringatan_list->data_seek(0);
                            echo $severe_count;
                        ?></h3>
                    </div>
                </div>
            </div>

            <!-- Add Warning Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-plus-circle me-2"></i>Tambah Peringatan Baru</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="id_siswa">Pilih Siswa *</label>
                                    <select name="id_siswa" id="id_siswa" class="form-control" required>
                                        <option value="">-- Pilih Siswa --</option>
                                        <?php while($siswa = $siswa_list->fetch_assoc()): ?>
                                            <option value="<?php echo $siswa['id_siswa']; ?>">
                                                <?php echo htmlspecialchars($siswa['nama_siswa'] . ' (' . $siswa['nis'] . ')'); ?>
                                            </option>
                                        <?php endwhile; ?>
                                        <?php $siswa_list->data_seek(0); ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="jenis_peringatan">Jenis Peringatan *</label>
                                    <select name="jenis_peringatan" id="jenis_peringatan" class="form-control" required>
                                        <option value="">-- Pilih Jenis --</option>
                                        <option value="Keterlambatan">Keterlambatan</option>
                                        <option value="Tidak Hadir">Tidak Hadir</option>
                                        <option value="Pelanggaran">Pelanggaran</option>
                                        <option value="Nilai Rendah">Nilai Rendah</option>
                                        <option value="Tugas Tidak Dikumpulkan">Tugas Tidak Dikumpulkan</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tingkat_keparahan">Tingkat Keparahan *</label>
                                    <select name="tingkat_keparahan" id="tingkat_keparahan" class="form-control" required>
                                        <option value="">-- Pilih Keparahan --</option>
                                        <option value="ringan">Ringan</option>
                                        <option value="sedang">Sedang</option>
                                        <option value="berat">Berat</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="deskripsi">Deskripsi Peringatan *</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control" rows="3" 
                                     placeholder="Jelaskan detail peringatan yang diberikan..." required></textarea>
                        </div>
                        <button type="submit" name="add_warning" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Tambah Peringatan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Warnings List -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-list-ul me-2"></i>Daftar Peringatan - Kelas <?php echo htmlspecialchars($wali_kelas['nama_kelas']); ?></h5>
                </div>
                <div class="card-body">
                    <?php if ($peringatan_list->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Siswa</th>
                                        <th>Jenis Peringatan</th>
                                        <th>Keparahan</th>
                                        <th>Deskripsi</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($peringatan = $peringatan_list->fetch_assoc()): ?>
                                        <tr class="warning-card warning-<?php echo $peringatan['tingkat_keparahan']; ?>">
                                            <td><?php echo date('d M Y H:i', strtotime($peringatan['tanggal'])); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($peringatan['nama_siswa']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($peringatan['nis'] ?? ''); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($peringatan['jenis_peringatan']); ?></td>
                                            <td>
                                                <span class="severity-badge severity-<?php echo $peringatan['tingkat_keparahan']; ?>">
                                                    <?php echo ucfirst($peringatan['tingkat_keparahan']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($peringatan['deskripsi']); ?></td>
                                            <td>
                                                <span class="severity-badge severity-<?php echo $peringatan['tingkat_keparahan']; ?>">
                                                    <?php echo ucfirst($peringatan['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="?delete=1&id=<?php echo $peringatan['id_peringatan']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Apakah Anda yakin ingin menghapus peringatan ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                            <h5 class="mt-3">Belum Ada Peringatan</h5>
                            <p class="text-muted">Belum ada peringatan yang dicatat untuk siswa di kelas Anda.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>