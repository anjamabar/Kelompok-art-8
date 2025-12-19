<?php
session_start();

// Check if user is logged in and has guru role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'guru') {
    header('Location: ../index.php');
    exit();
}

// Set timezone ke WITA (Waktu Indonesia Tengah)
date_default_timezone_set('Asia/Makassar');

// Database connection
$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Get teacher data
$guru_id = $_SESSION['user_id'];
$query = "SELECT g.* FROM guru g WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru_id);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

// Get current date and day
$current_date = date('Y-m-d');
$current_day = date('N');
$day_names = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$current_day_name = $day_names[$current_day];

// Get all schedules for today
$query = "SELECT j.*, m.nama_mapel, k.nama_kelas, k.id_kelas
          FROM jadwal j 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          JOIN kelas k ON j.id_kelas = k.id_kelas
          WHERE m.id_guru = ? AND j.hari = ?
          ORDER BY j.jam_mulai ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $guru['id_guru'], $current_day_name);
$stmt->execute();
$schedules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle attendance update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_attendance'])) {
    $jadwal_id = $_POST['jadwal_id'];
    $attendance_data = $_POST['attendance'] ?? [];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Get jadwal details
        $jadwal_query = "SELECT id_mapel, id_kelas FROM jadwal WHERE id_jadwal = ?";
        $stmt_jadwal = $conn->prepare($jadwal_query);
        $stmt_jadwal->bind_param("i", $jadwal_id);
        $stmt_jadwal->execute();
        $jadwal_result = $stmt_jadwal->get_result();
        $jadwal_data = $jadwal_result->fetch_assoc();
        
        if (!$jadwal_data) {
            throw new Exception("Jadwal tidak ditemukan");
        }
        
        $mapel_id = $jadwal_data['id_mapel'];
        $kelas_id = $jadwal_data['id_kelas'];
        
        // Update existing attendance records
        $update_query = "UPDATE absensi SET status = ?, jam = ? WHERE id_siswa = ? AND id_mapel = ? AND id_kelas = ? AND tanggal = ?";
        $stmt_update = $conn->prepare($update_query);
        
        foreach ($attendance_data as $siswa_id => $status) {
            $current_time = date('H:i:s');
            $stmt_update->bind_param("ssisss", $status, $current_time, $siswa_id, $mapel_id, $kelas_id, $current_date);
            $stmt_update->execute();
        }
        
        $conn->commit();
        $_SESSION['success_message'] = 'Absensi berhasil diperbarui';
        
        // Refresh the page
        header('Location: edit_absensi.php');
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = 'Terjadi kesalahan saat memperbarui absensi: ' . $e->getMessage();
    }
}

// Get attendance data for all schedules
$attendance_data = [];
foreach ($schedules as $schedule) {
    $query = "SELECT a.id_absen, a.id_siswa, a.status, a.verifikasi_guru, a.jam, s.nama_siswa, u.username as nis
              FROM absensi a
              JOIN siswa s ON a.id_siswa = s.id_siswa
              JOIN users u ON s.id_user = u.id_user
              WHERE a.id_mapel = ? AND a.id_kelas = ? AND a.tanggal = ?
              ORDER BY s.nama_siswa ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iis", $schedule['id_mapel'], $schedule['id_kelas'], $current_date);
    $stmt->execute();
    $attendance_data[$schedule['id_jadwal']] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$conn->close();

$page_title = "Edit Absensi";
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
        
        .card-header {
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            margin: 0;
            color: var(--text-light);
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .card-header p {
            margin: 0.5rem 0 0;
            color: var(--text-muted);
        }
        
        .schedule-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .tab-button {
            padding: 0.75rem 1rem;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .tab-button.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-button:hover {
            color: var(--text-light);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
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
        
        .attendance-radio {
            display: flex;
            gap: 0.75rem;
        }
        
        .radio-group {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .radio-group input[type="radio"] {
            margin: 0;
        }
        
        .radio-group label {
            font-size: 0.85rem;
            cursor: pointer;
        }
        
        .btn {
            padding: 0.5rem 1rem;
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
        
        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: var(--secondary-hover);
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        .alert-success {
            background-color: var(--success);
            border: 1px solid var(--success-border);
            color: var(--success-text);
        }
        
        .alert-danger {
            background-color: var(--danger);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 12px;
            text-transform: uppercase;
        }
        
        .status-hadir {
            background-color: rgba(39, 174, 96, 0.2);
            color: #27ae60;
        }
        
        .status-izin {
            background-color: rgba(52, 152, 219, 0.2);
            color: #3498db;
        }
        
        .status-sakit {
            background-color: rgba(243, 156, 18, 0.2);
            color: #f39c12;
        }
        
        .status-alpa {
            background-color: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
        }
        
        .verification-badge {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 5px;
        }
        
        .quick-stats {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .stat-item {
            background: var(--bg-light);
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        
        .stat-item strong {
            color: var(--text-light);
            margin-right: 0.5rem;
        }
        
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
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1><?php echo $page_title; ?></h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['nama'] ?? 'Guru'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama'] ?? 'G', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php 
                        echo htmlspecialchars($_SESSION['success_message']); 
                        unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
             
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <?php 
                        echo htmlspecialchars($_SESSION['error_message']); 
                        unset($_SESSION['error_message']);
                    ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2>Edit Absensi Hari Ini</h2>
                    <p>
                        <strong>Tanggal:</strong> <?php echo date('d/m/Y'); ?> | 
                        <strong>Hari:</strong> <?php echo $current_day_name; ?> | 
                        <strong>Waktu:</strong> <?php echo date('H:i'); ?> WITA
                    </p>
                </div>
                
                <?php if (!empty($schedules)): ?>
                    <div class="schedule-tabs">
                        <?php foreach ($schedules as $index => $schedule): ?>
                            <button class="tab-button <?php echo $index === 0 ? 'active' : ''; ?>" 
                                    onclick="showTab(<?php echo $schedule['id_jadwal']; ?>)">
                                <?php echo htmlspecialchars($schedule['nama_kelas']); ?>
                                <br>
                                <small><?php echo date('H:i', strtotime($schedule['jam_mulai'])); ?></small>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <?php foreach ($schedules as $index => $schedule): ?>
                        <div id="tab-<?php echo $schedule['id_jadwal']; ?>" 
                             class="tab-content <?php echo $index === 0 ? 'active' : ''; ?>">
                            <div class="card">
                                <div class="card-header">
                                    <h3><?php echo htmlspecialchars($schedule['nama_mapel']); ?></h3>
                                    <p>
                                        <strong>Kelas:</strong> <?php echo htmlspecialchars($schedule['nama_kelas']); ?><br>
                                        <strong>Waktu:</strong> <?php echo date('H:i', strtotime($schedule['jam_mulai'])); ?> - 
                                        <?php echo date('H:i', strtotime($schedule['jam_selesai'])); ?>
                                    </p>
                                </div>

                                <?php if (isset($attendance_data[$schedule['id_jadwal']]) && !empty($attendance_data[$schedule['id_jadwal']])): ?>
                                    <?php 
                                    $attendance = $attendance_data[$schedule['id_jadwal']];
                                    $total_students = count($attendance);
                                    $hadir_count = 0;
                                    $izin_count = 0;
                                    $sakit_count = 0;
                                    $alpa_count = 0;
                                    
                                    foreach ($attendance as $att) {
                                        switch($att['status']) {
                                            case 'hadir': $hadir_count++; break;
                                            case 'izin': $izin_count++; break;
                                            case 'sakit': $sakit_count++; break;
                                            case 'alpa': $alpa_count++; break;
                                        }
                                    }
                                    ?>
                                    
                                    <div class="quick-stats">
                                        <div class="stat-item">
                                            <strong>Total:</strong> <?php echo $total_students; ?>
                                        </div>
                                        <div class="stat-item">
                                            <strong>Hadir:</strong> <span style="color: #27ae60;"><?php echo $hadir_count; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <strong>Izin:</strong> <span style="color: #3498db;"><?php echo $izin_count; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <strong>Sakit:</strong> <span style="color: #f39c12;"><?php echo $sakit_count; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <strong>Alpa:</strong> <span style="color: #e74c3c;"><?php echo $alpa_count; ?></span>
                                        </div>
                                    </div>

                                    <form method="POST" action="">
                                        <input type="hidden" name="jadwal_id" value="<?php echo $schedule['id_jadwal']; ?>">
                                        
                                        <div class="table-container">
                                            <table class="schedule-table">
                                                <thead>
                                                    <tr>
                                                        <th>No</th>
                                                        <th>NIS</th>
                                                        <th>Nama Siswa</th>
                                                        <th>Status Saat Ini</th>
                                                        <th>Ubah Status</th>
                                                        <th>Waktu Absen</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($attendance as $index => $att): ?>
                                                        <tr>
                                                            <td><?php echo $index + 1; ?></td>
                                                            <td><?php echo htmlspecialchars($att['nis'] ?? '-'); ?></td>
                                                            <td><?php echo htmlspecialchars($att['nama_siswa']); ?></td>
                                                            <td>
                                                                <span class="status-badge status-<?php echo $att['status']; ?>">
                                                                    <?php echo ucfirst($att['status']); ?>
                                                                </span>
                                                                <?php if ($att['verifikasi_guru'] === 'disetujui'): ?>
                                                                    <span class="verification-badge">✓ Disetujui</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <div class="attendance-radio">
                                                                    <div class="radio-group">
                                                                        <input type="radio" id="hadir_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" 
                                                                               name="attendance[<?php echo $att['id_siswa']; ?>]" 
                                                                               value="hadir" 
                                                                               <?php echo $att['status'] === 'hadir' ? 'checked' : ''; ?>>
                                                                        <label for="hadir_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" style="color: #27ae60;">✓</label>
                                                                    </div>
                                                                    <div class="radio-group">
                                                                        <input type="radio" id="izin_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" 
                                                                               name="attendance[<?php echo $att['id_siswa']; ?>]" 
                                                                               value="izin"
                                                                               <?php echo $att['status'] === 'izin' ? 'checked' : ''; ?>>
                                                                        <label for="izin_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" style="color: #3498db;">ℹ</label>
                                                                    </div>
                                                                    <div class="radio-group">
                                                                        <input type="radio" id="sakit_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" 
                                                                               name="attendance[<?php echo $att['id_siswa']; ?>]" 
                                                                               value="sakit"
                                                                               <?php echo $att['status'] === 'sakit' ? 'checked' : ''; ?>>
                                                                        <label for="sakit_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" style="color: #f39c12;">⚠</label>
                                                                    </div>
                                                                    <div class="radio-group">
                                                                        <input type="radio" id="alpa_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" 
                                                                               name="attendance[<?php echo $att['id_siswa']; ?>]" 
                                                                               value="alpa"
                                                                               <?php echo $att['status'] === 'alpa' ? 'checked' : ''; ?>>
                                                                        <label for="alpa_<?php echo $att['id_siswa']; ?>_<?php echo $schedule['id_jadwal']; ?>" style="color: #e74c3c;">✗</label>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td><?php echo date('H:i', strtotime($att['jam'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <div style="margin-top: 1.5rem; text-align: right;">
                                            <a href="input_absensi.php" class="btn btn-secondary">
                                                <i class="fas fa-plus"></i> Input Absensi Baru
                                            </a>
                                            <button type="submit" name="update_attendance" class="btn btn-primary">
                                                <i class="fas fa-save"></i> Update Absensi
                                            </button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <div class="no-data">
                                        <i class="fas fa-clipboard-times"></i>
                                        <p>Belum ada data absensi untuk jadwal ini.</p>
                                        <p>
                                            <a href="input_absensi.php" class="btn btn-primary">
                                                <i class="fas fa-plus"></i> Input Absensi Sekarang
                                            </a>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-calendar-times"></i>
                        <h3>Tidak Ada Jadwal Hari Ini</h3>
                        <p>Tidak ada jadwal mengajar untuk hari ini (<?php echo $current_day_name; ?>).</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        function showTab(jadwalId) {
            // Hide all tabs
            const allTabs = document.querySelectorAll('.tab-content');
            allTabs.forEach(tab => tab.classList.remove('active'));
            
            // Remove active class from all buttons
            const allButtons = document.querySelectorAll('.tab-button');
            allButtons.forEach(button => button.classList.remove('active'));
            
            // Show selected tab
            document.getElementById('tab-' + jadwalId).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        // Auto-refresh every 5 minutes
        setTimeout(() => {
            window.location.reload();
        }, 5 * 60 * 1000);
    </script>
</body>
</html>