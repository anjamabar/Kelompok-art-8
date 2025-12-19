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

// Handle filter hari
$selected_hari = $_GET['hari'] ?? date('N'); // Default hari ini
$nama_hari_list = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$nama_hari_selected = $nama_hari_list[$selected_hari % 7];

// Ambil jadwal berdasarkan hari yang dipilih
$query = "SELECT j.*, m.nama_mapel, m.id_mapel, g.nama_guru 
          FROM jadwal j 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          JOIN guru g ON m.id_guru = g.id_guru
          WHERE j.id_kelas = ? AND j.hari = ? 
          ORDER BY j.jam_mulai ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $siswa['id_kelas'], $nama_hari_selected);
$stmt->execute();
$jadwal_hari = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambil semua jadwal minggu ini untuk overview
$query = "SELECT j.hari, j.jam_mulai, j.jam_selesai, m.nama_mapel, g.nama_guru,
                COUNT(*) as jumlah_jadwal
          FROM jadwal j 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          JOIN guru g ON m.id_guru = g.id_guru
          WHERE j.id_kelas = ? 
          GROUP BY j.hari, j.jam_mulai, j.jam_selesai, m.nama_mapel, g.nama_guru
          ORDER BY 
            CASE j.hari 
                WHEN 'Senin' THEN 1
                WHEN 'Selasa' THEN 2
                WHEN 'Rabu' THEN 3
                WHEN 'Kamis' THEN 4
                WHEN 'Jumat' THEN 5
                WHEN 'Sabtu' THEN 6
                WHEN 'Minggu' THEN 7
            END,
            j.jam_mulai ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $siswa['id_kelas']);
$stmt->execute();
$jadwal_minggu = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Group jadwal by hari
$jadwal_by_hari = [];
foreach ($jadwal_minggu as $jadwal) {
    $jadwal_by_hari[$jadwal['hari']][] = $jadwal;
}

// Set timezone ke WITA
date_default_timezone_set('Asia/Makassar');
$current_time = date('H:i');
$current_day = date('N');
$current_day_name = $nama_hari_list[$current_day % 7];

$page_title = "Jadwal Pelajaran";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Sistem Absensi Sekolah</title>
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
        .stat-card.active-day { 
            border-left-color: var(--primary-color);
            background: linear-gradient(135deg, rgba(39, 174, 96, 0.1), rgba(46, 204, 113, 0.1));
        }
        .day-selector .btn {
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            transition: all 0.3s;
        }
        .day-selector .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .day-selector .btn.active {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .day-selector .btn.today {
            border-color: var(--primary-color);
            position: relative;
        }
        .day-selector .btn.today::after {
            content: "Hari Ini";
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--primary-color);
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
        }
        .schedule-item {
            border-left: 4px solid var(--primary-color);
            transition: transform 0.3s;
        }
        .schedule-item:hover {
            transform: translateY(-3px);
        }
        .schedule-item.break-item {
            border-left-color: var(--warning-color);
            background-color: rgba(243, 156, 18, 0.1);
        }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-upcoming { background: #ffc107; color: #212529; }
        .status-ongoing { background: var(--primary-color); color: white; }
        .status-finished { background: #6c757d; color: white; }
        .status-break { background: var(--warning-color); color: white; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
            <div class="col-md-10 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">Jadwal Pelajaran</h2>
                        <p class="text-muted mb-0">
                            <i class="bi bi-person-circle"></i> 
                            <?php echo htmlspecialchars($siswa['nama_siswa'] ?? 'Siswa'); ?> 
                            <?php if (!empty($siswa['nama_kelas'])): ?>
                                | <i class="bi bi-house-door"></i> Kelas: <?php echo htmlspecialchars($siswa['nama_kelas']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="text-end">
                        <div class="badge bg-success fs-6">
                            <i class="bi bi-clock"></i> 
                            <?php echo date('H:i'); ?> WITA
                        </div>
                    </div>
                </div>



                <!-- Day Selector -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-calendar-day"></i> Pilih Hari</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($nama_hari_list as $index => $hari): ?>
                                <?php if ($index > 0) { // Skip Minggu ?>
                                    <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                                        <a href="?hari=<?php echo $index; ?>" 
                                           class="btn btn-outline-secondary w-100 <?php echo ($index == $selected_hari) ? 'active' : ''; ?> <?php echo ($index == $current_day) ? 'today' : ''; ?>">
                                            <div><i class="bi bi-calendar"></i></div>
                                            <div><?php echo $hari; ?></div>
                                            <small><?php echo isset($jadwal_by_hari[$hari]) ? count($jadwal_by_hari[$hari]) : 0; ?> jadwal</small>
                                        </a>
                                    </div>
                                <?php } ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Schedule List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-clock"></i> Jadwal <?php echo $nama_hari_selected; ?></h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($jadwal_hari)): ?>
                            <?php foreach ($jadwal_hari as $index => $jadwal): ?>
                                <?php
                                // Determine status
                                $status = 'upcoming';
                                $status_text = 'Belum dimulai';
                                $status_class = 'status-upcoming';
                                
                                if ($selected_hari == $current_day) {
                                    if ($current_time >= $jadwal['jam_mulai'] && $current_time <= $jadwal['jam_selesai']) {
                                        $status = 'ongoing';
                                        $status_text = 'Sedang berlangsung';
                                        $status_class = 'status-ongoing';
                                    } elseif ($current_time > $jadwal['jam_selesai']) {
                                        $status = 'finished';
                                        $status_text = 'Selesai';
                                        $status_class = 'status-finished';
                                    }
                                }
                                ?>
                                
                                <div class="card schedule-item mb-3">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="bi bi-clock-fill text-primary me-2"></i>
                                                    <strong><?php echo date('H:i', strtotime($jadwal['jam_mulai'])); ?> - 
                                                    <?php echo date('H:i', strtotime($jadwal['jam_selesai'])); ?></strong>
                                                </div>
                                                <h6 class="card-title mb-2">
                                                    <i class="bi bi-book"></i> 
                                                    <?php echo htmlspecialchars($jadwal['nama_mapel']); ?>
                                                </h6>
                                                <p class="card-text text-muted mb-0">
                                                    <i class="bi bi-person-tie"></i> 
                                                    <?php echo htmlspecialchars($jadwal['nama_guru']); ?>
                                                </p>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <span class="status-badge <?php echo $status_class; ?>">
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php
                                // Add break card if there's a break
                                if ($index < count($jadwal_hari) - 1) {
                                    $next_jam_mulai = $jadwal_hari[$index + 1]['jam_mulai'];
                                    $current_jam_selesai = $jadwal['jam_selesai'];
                                    
                                    $break_start = date('H:i', strtotime($current_jam_selesai));
                                    $break_end = date('H:i', strtotime($next_jam_mulai));
                                    
                                    if ($break_start != $break_end) {
                                        ?>
                                        <div class="card schedule-item break-item mb-3">
                                            <div class="card-body">
                                                <div class="row align-items-center">
                                                    <div class="col-md-8">
                                                        <div class="d-flex align-items-center mb-2">
                                                            <i class="bi bi-clock-fill text-warning me-2"></i>
                                                            <strong><?php echo $break_start; ?> - <?php echo $break_end; ?></strong>
                                                        </div>
                                                        <h6 class="card-title mb-0">
                                                            <i class="bi bi-cup-hot"></i> Istirahat
                                                        </h6>
                                                    </div>
                                                    <div class="col-md-4 text-end">
                                                        <span class="status-badge status-break">
                                                            Istirahat
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                }
                                ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-calendar-x display-1 text-muted"></i>
                                <h4 class="mt-3 text-muted">Tidak Ada Jadwal</h4>
                                <p class="text-muted">Tidak ada jadwal pelajaran untuk hari <?php echo $nama_hari_selected; ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
