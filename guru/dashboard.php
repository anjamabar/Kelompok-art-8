<?php
session_start();

// Periksa apakah user sudah login dan memiliki role guru
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'guru') {
    header('Location: ../index.php');
    exit();
}

// Koneksi database
$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data guru dan cek apakah wali kelas
$guru_id = $_SESSION['user_id'];
$query = "SELECT g.*, k.nama_kelas, k.id_kelas FROM guru g 
          LEFT JOIN kelas k ON g.id_guru = k.id_wali 
          WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru_id);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

// Cek apakah guru adalah wali kelas
$is_wali_kelas = !empty($guru) && !empty($guru['id_kelas']);

// Set timezone ke WITA (Waktu Indonesia Tengah)
date_default_timezone_set('Asia/Makassar');

// Ambil jadwal hari ini untuk guru ini
$hari_ini = date('N'); // 1 (Senin) sampai 7 (Minggu)
$nama_hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$nama_hari_ini = $nama_hari[$hari_ini % 7];

// Debug info untuk memastikan timezone
$current_wita_time = date('H:i:s');
//$current_wita_date hanya untuk tanggal tanpa jam
$current_wita_date = date('Y-m-d');

$query = "SELECT j.*, k.nama_kelas, m.nama_mapel 
          FROM jadwal j 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          JOIN kelas k ON j.id_kelas = k.id_kelas
          WHERE m.id_guru = ? AND j.hari = ? 
          ORDER BY j.jam_mulai ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $guru['id_guru'], $nama_hari_ini);
$stmt->execute();
$jadwal_hari_ini = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Hitung total jadwal hari ini
$total_jadwal_hari_ini = count($jadwal_hari_ini);

// Hitung total jadwal minggu ini
$query = "SELECT COUNT(*) as total FROM jadwal j 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          WHERE m.id_guru = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru['id_guru']);
$stmt->execute();
$total_jadwal_minggu = $stmt->get_result()->fetch_assoc()['total'];

// Debug info untuk wali kelas
echo "<!-- Debug: Guru ID: " . $guru['id_guru'] . " -->";
echo "<!-- Debug: Is Wali Kelas: " . ($is_wali_kelas ? 'Yes' : 'No') . " -->";
if ($is_wali_kelas) {
    echo "<!-- Debug: Kelas: " . $guru['nama_kelas'] . " -->";
}

$conn->close();

$page_title = "Dashboard Guru";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Sistem Absensi Sekolah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/dark-theme.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        /* Admin-style layout with gray theme */
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            padding: 1.5rem 0;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            margin-left: 250px;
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
        
        /* Card styling like admin */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--text-light);
        }
        
        .card h3 {
            color: var(--text-light);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .card p {
            color: var(--text-muted);
            margin-bottom: 1rem;
        }
        
        .card .number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin: 0.5rem 0 1rem 0;
        }
        
        /* Button styling like admin */
        .btn {
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-hover);
        }
        
        .btn-tambah {
            background-color: var(--success);
            color: white;
            margin-bottom: 1.5rem;
        }
        
        .btn-tambah:hover {
            background-color: var(--success-hover);
        }
        
        /* Card container for stats */
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        /* Table styling like admin */
        .table-container {
            overflow-x: auto;
            margin-top: 1.5rem;
        }
        
        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-card);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .schedule-table th, 
        .schedule-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-light);
        }
        
        .schedule-table th {
            background-color: var(--bg-light);
            font-weight: 600;
            color: var(--text-light);
        }
        
        .schedule-table tr:hover {
            background-color: var(--bg-light);
        }
        
        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 999px;
            text-transform: uppercase;
        }
        
        .status-upcoming {
            background-color: var(--warning);
            color: white;
        }
        
        .status-ongoing {
            background-color: var(--success);
            color: white;
        }
        
        .status-finished {
            background-color: var(--text-muted);
            color: white;
        }
        
        /* No data state */
        .no-data {
            text-align: center;
            padding: 2rem;
            color: var(--text-muted);
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        /* Search container like admin */
        .search-container {
            display: flex;
            gap: 0.5rem;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        
        .search-box input {
            padding: 0.5rem 1rem 0.5rem 2.5rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            width: 250px;
            font-size: 0.9rem;
            background: var(--bg-dark);
            color: var(--text-light);
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        /* Flex container for actions */
        .action-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        /* Button group di dalam action container */
        .button-group {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
            width: 100%;
        }

        .button-group .btn {
            justify-content: center;
            width: 100%;
            height: 100%;
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 0.8rem;
            box-sizing: border-box;
        }

        .button-group .btn:hover {
            transform: none;
        }

        /* WITA Info Box */
        .wita-box {
            margin-top: 1rem;
            padding: 10px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 6px;
            font-size: 0.85rem;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .wita-box-header {
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .wita-box-grid {
            display: grid;
            grid-template-columns: auto 1fr;
            row-gap: 4px;
            column-gap: 10px;
            align-items: center;
        }

        .wita-box-label {
            color: var(--text-muted);
        }

        .wita-box-value {
            font-weight: 500;
            color: var(--text-light);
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
                <h1>Dashboard Guru</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['nama'] ?? 'Guru'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama'] ?? 'G', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Summary Card like Admin -->
            <div class="card">
                <h3>Ringkasan Jadwal</h3>
                <p>Informasi jadwal mengajar Anda</p>
                <div class="number"><?php echo $total_jadwal_hari_ini; ?></div>
                <p style="font-size: 0.9rem; color: var(--text-muted);">Jadwal untuk hari ini (<?php echo $nama_hari_ini; ?>)</p>
                
                <!-- Alerts -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i>
                    Operasi berhasil dilakukan!
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error']) && $_GET['error'] == 'table_not_found'): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    Tabel peringatan_wali_kelas belum dibuat. Silakan hubungi administrator untuk membuat tabel yang diperlukan.
                </div>
            <?php endif; ?>
                
                <!-- Debug Info WITA -->
                <div class="wita-box">
                    <div class="wita-box-header">
                        <i class="fas fa-clock"></i>
                        <span>Info Waktu (WITA)</span>
                    </div>
                    <div class="wita-box-grid">
                        <span class="wita-box-label">Waktu Sekarang</span>
                        <span class="wita-box-value"><?php echo $current_wita_time; ?></span>
                        <span class="wita-box-label">Tanggal</span>
                        <span class="wita-box-value"><?php echo $current_wita_date; ?></span>
                        <span class="wita-box-label">Timezone</span>
                        <span class="wita-box-value">Asia/Makassar (WITA)</span>
                    </div>
                </div>
                
                <div class="action-container">
                    <div class="button-group">
                       
                    </div>
                    <div class="search-container">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Cari jadwal...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jadwal Table like Admin -->
            <div class="card">
                <h3 style="margin-bottom: 1.5rem;">Jadwal Mengajar Hari Ini (<?php echo $nama_hari_ini; ?>) - WITA</h3>
                <div class="table-container">
                    <?php if (count($jadwal_hari_ini) > 0): ?>
                        <table class="schedule-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Waktu</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($jadwal_hari_ini as $jadwal): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($jadwal['jam_mulai'] . ' - ' . $jadwal['jam_selesai']); ?></td>
                                        <td><?php echo htmlspecialchars($jadwal['nama_kelas']); ?></td>
                                        <td><?php echo htmlspecialchars($jadwal['nama_mapel']); ?></td>
                                        <td>
                                            <?php 
                                            // Gunakan waktu WITA yang sudah diset
                                            $current_time = date('H:i');
                                            $jam_mulai = date('H:i', strtotime($jadwal['jam_mulai']));
                                            $jam_selesai = date('H:i', strtotime($jadwal['jam_selesai']));
                                            
                                            if ($current_time < $jam_mulai) {
                                                echo '<span class="status-badge status-upcoming">Belum dimulai</span>';
                                            } elseif ($current_time >= $jam_mulai && $current_time <= $jam_selesai) {
                                                echo '<span class="status-badge status-ongoing">Sedang berlangsung</span>';
                                            } else {
                                                echo '<span class="status-badge status-finished">Selesai</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-calendar-times"></i>
                            <p>Tidak ada jadwal mengajar untuk hari ini</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
<script>
        // Search functionality like admin
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const tableRows = document.querySelectorAll('.schedule-table tbody tr');
            
            if (searchInput && tableRows.length > 0) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    
                    tableRows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchTerm) ? '' : 'none';
                    });
                });
            }
        });
    </script>
</body>
</html>