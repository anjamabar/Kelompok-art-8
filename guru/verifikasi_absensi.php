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

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_attendance'])) {
        $absen_id = $_POST['absen_id'];
        $action = $_POST['action'];
        $catatan = $_POST['catatan'] ?? '';
        
        try {
            if ($action === 'approve') {
                $query = "UPDATE absensi SET verifikasi_guru = 'disetujui', catatan_guru = ? WHERE id_absen = ?";
                $status_message = 'Ajuan absensi disetujui';
            } else {
                $query = "UPDATE absensi SET verifikasi_guru = 'ditolak', catatan_guru = ? WHERE id_absen = ?";
                $status_message = 'Ajuan absensi ditolak';
            }
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("si", $catatan, $absen_id);
            $stmt->execute();
            
            $_SESSION['success_message'] = $status_message;
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
        
        header('Location: verifikasi_absensi.php');
        exit();
    }
}

// Get pending attendance requests for this teacher's subjects
$query = "SELECT a.*, s.nama_siswa, k.nama_kelas, m.nama_mapel, u.username as nis_siswa
          FROM absensi a
          JOIN siswa s ON a.id_siswa = s.id_siswa
          JOIN users u ON s.id_user = u.id_user
          JOIN kelas k ON a.id_kelas = k.id_kelas
          JOIN mapel m ON a.id_mapel = m.id_mapel
          WHERE m.id_guru = ? 
          AND a.verifikasi_guru = 'menunggu'
          AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
          ORDER BY a.tanggal DESC, a.jam DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru['id_guru']);
$stmt->execute();
$pending_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get all attendance requests (including processed) for history
$query = "SELECT a.*, s.nama_siswa, k.nama_kelas, m.nama_mapel, u.username as nis_siswa
          FROM absensi a
          JOIN siswa s ON a.id_siswa = s.id_siswa
          JOIN users u ON s.id_user = u.id_user
          JOIN kelas k ON a.id_kelas = k.id_kelas
          JOIN mapel m ON a.id_mapel = m.id_mapel
          WHERE m.id_guru = ? 
          AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
          ORDER BY a.tanggal DESC, a.jam DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru['id_guru']);
$stmt->execute();
$all_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conn->close();

$page_title = "Verifikasi Absensi Siswa";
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
        
        .request-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            position: relative;
        }
        
        .request-card.pending {
            border-left: 4px solid var(--warning);
        }
        
        .request-card.approved {
            border-left: 4px solid var(--success);
        }
        
        .request-card.rejected {
            border-left: 4px solid var(--danger);
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .request-info {
            flex: 1;
        }
        
        .request-status {
            text-align: right;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 999px;
            text-transform: uppercase;
        }
        
        .status-pending {
            background-color: var(--warning);
            color: white;
        }
        
        .status-approved {
            background-color: var(--success);
            color: white;
        }
        
        .status-rejected {
            background-color: var(--danger);
            color: white;
        }
        
        .request-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 0.25rem;
        }
        
        .detail-value {
            font-weight: 500;
            color: var(--text-light);
        }
        
        .evidence-section {
            background: var(--bg-light);
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .evidence-title {
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .evidence-content {
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }
        
        .evidence-file {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            text-decoration: none;
            color: var(--text-light);
            font-size: 0.9rem;
            transition: all 0.2s;
        }
        
        .evidence-file:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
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
        
        .btn-success {
            background-color: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background-color: var(--success-hover);
        }
        
        .btn-danger {
            background-color: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: var(--danger-hover);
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
        
        .quick-stats {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-item {
            background: var(--bg-light);
            padding: 1rem;
            border-radius: 6px;
            text-align: center;
            flex: 1;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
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
        
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .filter-tab {
            padding: 0.75rem 1rem;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .filter-tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .filter-tab:hover {
            color: var(--text-light);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .catatan-section {
            background: var(--bg-light);
            border-radius: 6px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .catatan-title {
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .catatan-content {
            color: var(--text-muted);
        }
        
        textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background: var(--bg-card);
            color: var(--text-light);
            resize: vertical;
            min-height: 60px;
        }
        
        textarea:focus {
            outline: none;
            border-color: var(--primary);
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

            <!-- Quick Stats -->
            <div class="quick-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($pending_requests); ?></div>
                    <div class="stat-label">Menunggu Verifikasi</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php 
                        $approved_count = 0;
                        foreach ($all_requests as $req) {
                            if ($req['verifikasi_guru'] === 'disetujui') $approved_count++;
                        }
                        echo $approved_count;
                    ?></div>
                    <div class="stat-label">Disetujui</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php 
                        $rejected_count = 0;
                        foreach ($all_requests as $req) {
                            if ($req['verifikasi_guru'] === 'ditolak') $rejected_count++;
                        }
                        echo $rejected_count;
                    ?></div>
                    <div class="stat-label">Ditolak</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($all_requests); ?></div>
                    <div class="stat-label">Total Ajuan</div>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <button class="filter-tab active" onclick="showTab('pending')">
                    <i class="fas fa-clock"></i> Menunggu (<?php echo count($pending_requests); ?>)
                </button>
                <button class="filter-tab" onclick="showTab('all')">
                    <i class="fas fa-list"></i> Semua Ajuan (<?php echo count($all_requests); ?>)
                </button>
            </div>

            <!-- Pending Requests Tab -->
            <div id="tab-pending" class="tab-content active">
                <div class="card">
                    <div class="card-header">
                        <h2>Ajuan Menunggu Verifikasi</h2>
                        <p>Daftar ajuan absensi yang perlu diverifikasi</p>
                    </div>
                    
                    <?php if (!empty($pending_requests)): ?>
                        <?php foreach ($pending_requests as $request): ?>
                            <div class="request-card pending">
                                <div class="request-header">
                                    <div class="request-info">
                                        <h3><?php echo htmlspecialchars($request['nama_siswa']); ?></h3>
                                        <p style="color: var(--text-muted); margin: 0.25rem 0;">
                                            NIS: <?php echo htmlspecialchars($request['nis_siswa']); ?> | 
                                            Kelas: <?php echo htmlspecialchars($request['nama_kelas']); ?>
                                        </p>
                                    </div>
                                    <div class="request-status">
                                        <span class="status-badge status-pending">Menunggu</span>
                                    </div>
                                </div>
                                
                                <div class="request-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Mata Pelajaran</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($request['nama_mapel']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Status</span>
                                        <span class="detail-value">
                                            <?php 
                                            $status_colors = [
                                                'hadir' => '#27ae60',
                                                'izin' => '#3498db', 
                                                'sakit' => '#f39c12',
                                                'alpa' => '#e74c3c'
                                            ];
                                            $color = $status_colors[$request['status']] ?? '#95a5a6';
                                            echo '<span style="color: ' . $color . '; font-weight: bold;">';
                                            echo ucfirst($request['status']);
                                            echo '</span>';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Tanggal</span>
                                        <span class="detail-value"><?php echo date('d/m/Y', strtotime($request['tanggal'])); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Waktu</span>
                                        <span class="detail-value"><?php echo date('H:i', strtotime($request['jam'])); ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($request['alasan'])): ?>
                                    <div class="evidence-section">
                                        <div class="evidence-title">Alasan</div>
                                        <div class="evidence-content"><?php echo htmlspecialchars($request['alasan']); ?></div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($request['lokasi'])): ?>
                                    <div class="evidence-section">
                                        <div class="evidence-title">Lokasi</div>
                                        <div class="evidence-content">
                                            <div class="location-info">
                                                <p style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($request['lokasi']); ?></p>
                                                <div class="map-container" style="margin-top: 1rem;">
                                                    <iframe 
                                                        width="100%" 
                                                        height="300" 
                                                        frameborder="0" 
                                                        style="border:0; border-radius: 8px;"
                                                        src="https://maps.google.com/maps?q=<?php echo urlencode($request['lokasi']); ?>&output=embed"
                                                        allowfullscreen>
                                                    </iframe>
                                                </div>
                                                <div class="mt-2">
                                                    <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($request['lokasi']); ?>" 
                                                       target="_blank" 
                                                       class="evidence-file">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        Buka di Google Maps
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($request['bukti']) || !empty($request['bukti_lokasi'])): ?>
                                    <div class="evidence-section">
                                        <div class="evidence-title">Bukti</div>
                                        <div class="evidence-content">
                                            <div class="evidence-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                                <?php if (!empty($request['bukti'])): ?>
                                                    <div class="evidence-item">
                                                        <div class="evidence-subtitle" style="font-weight: 600; margin-bottom: 0.5rem;">Bukti Absensi</div>
                                                        <?php 
                                                        $file_extension = strtolower(pathinfo($request['bukti'], PATHINFO_EXTENSION));
                                                        $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                                        
                                                        if (in_array($file_extension, $image_extensions)): ?>
                                                            <div class="evidence-image">
                                                                <img src="../uploads/bukti_absensi/<?php echo htmlspecialchars($request['bukti']); ?>" 
                                                                     alt="Bukti Absensi" 
                                                                     class="img-fluid rounded"
                                                                     style="max-width: 250px; cursor: pointer;"
                                                                     onclick="window.open('../uploads/bukti_absensi/<?php echo htmlspecialchars($request['bukti']); ?>', '_blank')">
                                                                <div class="mt-2">
                                                                    <small class="text-muted">Klik gambar untuk memperbesar</small>
                                                                </div>
                                                            </div>
                                                        <?php else: ?>
                                                            <a href="../uploads/bukti_absensi/<?php echo htmlspecialchars($request['bukti']); ?>" 
                                                               target="_blank" 
                                                               class="evidence-file">
                                                                <i class="fas fa-file-download"></i>
                                                                <?php echo htmlspecialchars($request['bukti']); ?>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($request['bukti_lokasi'])): ?>
                                                    <div class="evidence-item">
                                                        <div class="evidence-subtitle" style="font-weight: 600; margin-bottom: 0.5rem;">Bukti Lokasi</div>
                                                        <?php 
                                                        $file_extension = strtolower(pathinfo($request['bukti_lokasi'], PATHINFO_EXTENSION));
                                                        $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                                        
                                                        if (in_array($file_extension, $image_extensions)): ?>
                                                            <div class="evidence-image">
                                                                <img src="../uploads/bukti_lokasi/<?php echo htmlspecialchars($request['bukti_lokasi']); ?>" 
                                                                     alt="Bukti Lokasi" 
                                                                     class="img-fluid rounded"
                                                                     style="max-width: 250px; cursor: pointer;"
                                                                     onclick="window.open('../uploads/bukti_lokasi/<?php echo htmlspecialchars($request['bukti_lokasi']); ?>', '_blank')">
                                                                <div class="mt-2">
                                                                    <small class="text-muted">Klik gambar untuk memperbesar</small>
                                                                </div>
                                                            </div>
                                                        <?php else: ?>
                                                            <a href="../uploads/bukti_lokasi/<?php echo htmlspecialchars($request['bukti_lokasi']); ?>" 
                                                               target="_blank" 
                                                               class="evidence-file">
                                                                <i class="fas fa-file-download"></i>
                                                                <?php echo htmlspecialchars($request['bukti_lokasi']); ?>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <input type="hidden" name="absen_id" value="<?php echo $request['id_absen']; ?>">
                                    <input type="hidden" name="action" value="">
                                    
                                    <div class="catatan-section">
                                        <div class="catatan-title">Catatan (Opsional)</div>
                                        <textarea name="catatan" placeholder="Tambahkan catatan untuk siswa..."></textarea>
                                    </div>
                                    
                                    <div class="action-buttons">
                                        <button type="submit" name="approve_attendance" 
                                                onclick="this.form.action.value='approve'; this.form.submit();"
                                                class="btn btn-success">
                                            <i class="fas fa-check"></i> Setujui
                                        </button>
                                        <button type="submit" name="approve_attendance"
                                                onclick="this.form.action.value='reject'; this.form.submit();" 
                                                class="btn btn-danger">
                                            <i class="fas fa-times"></i> Tolak
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-clipboard-check"></i>
                            <h3>Tidak Ada Ajuan Menunggu</h3>
                            <p>Semua ajuan absensi sudah diverifikasi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- All Requests Tab -->
            <div id="tab-all" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h2>Semua Ajuan Absensi</h2>
                        <p>Daftar semua ajuan absensi (30 hari terakhir)</p>
                    </div>
                    
                    <?php if (!empty($all_requests)): ?>
                        <?php foreach ($all_requests as $request): ?>
                            <div class="request-card <?php 
                                if ($request['verifikasi_guru'] === 'menunggu') echo 'pending';
                                elseif ($request['verifikasi_guru'] === 'disetujui') echo 'approved';
                                else echo 'rejected';
                            ?>">
                                <div class="request-header">
                                    <div class="request-info">
                                        <h3><?php echo htmlspecialchars($request['nama_siswa']); ?></h3>
                                        <p style="color: var(--text-muted); margin: 0.25rem 0;">
                                            NIS: <?php echo htmlspecialchars($request['nis_siswa']); ?> | 
                                            Kelas: <?php echo htmlspecialchars($request['nama_kelas']); ?>
                                        </p>
                                    </div>
                                    <div class="request-status">
                                        <?php 
                                        if ($request['verifikasi_guru'] === 'menunggu') {
                                            echo '<span class="status-badge status-pending">Menunggu</span>';
                                        } elseif ($request['verifikasi_guru'] === 'disetujui') {
                                            echo '<span class="status-badge status-approved">Disetujui</span>';
                                        } else {
                                            echo '<span class="status-badge status-rejected">Ditolak</span>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="request-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Mata Pelajaran</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($request['nama_mapel']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Status</span>
                                        <span class="detail-value">
                                            <?php 
                                            $status_colors = [
                                                'hadir' => '#27ae60',
                                                'izin' => '#3498db', 
                                                'sakit' => '#f39c12',
                                                'alpa' => '#e74c3c'
                                            ];
                                            $color = $status_colors[$request['status']] ?? '#95a5a6';
                                            echo '<span style="color: ' . $color . '; font-weight: bold;">';
                                            echo ucfirst($request['status']);
                                            echo '</span>';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Tanggal</span>
                                        <span class="detail-value"><?php echo date('d/m/Y', strtotime($request['tanggal'])); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Waktu</span>
                                        <span class="detail-value"><?php echo date('H:i', strtotime($request['jam'])); ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($request['alasan'])): ?>
                                    <div class="evidence-section">
                                        <div class="evidence-title">Alasan</div>
                                        <div class="evidence-content"><?php echo htmlspecialchars($request['alasan']); ?></div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($request['lokasi'])): ?>
                                    <div class="evidence-section">
                                        <div class="evidence-title">Lokasi</div>
                                        <div class="evidence-content">
                                            <div class="location-info">
                                                <p style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($request['lokasi']); ?></p>
                                                <div class="map-container" style="margin-top: 1rem;">
                                                    <iframe 
                                                        width="100%" 
                                                        height="300" 
                                                        frameborder="0" 
                                                        style="border:0; border-radius: 8px;"
                                                        src="https://maps.google.com/maps?q=<?php echo urlencode($request['lokasi']); ?>&output=embed"
                                                        allowfullscreen>
                                                    </iframe>
                                                </div>
                                                <div class="mt-2">
                                                    <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($request['lokasi']); ?>" 
                                                       target="_blank" 
                                                       class="evidence-file">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        Buka di Google Maps
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($request['bukti']) || !empty($request['bukti_lokasi'])): ?>
                                    <div class="evidence-section">
                                        <div class="evidence-title">Bukti</div>
                                        <div class="evidence-content">
                                            <div class="evidence-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                                <?php if (!empty($request['bukti'])): ?>
                                                    <div class="evidence-item">
                                                        <div class="evidence-subtitle" style="font-weight: 600; margin-bottom: 0.5rem;">Bukti Absensi</div>
                                                        <?php 
                                                        $file_extension = strtolower(pathinfo($request['bukti'], PATHINFO_EXTENSION));
                                                        $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                                        
                                                        if (in_array($file_extension, $image_extensions)): ?>
                                                            <div class="evidence-image">
                                                                <img src="../uploads/bukti_absensi/<?php echo htmlspecialchars($request['bukti']); ?>" 
                                                                     alt="Bukti Absensi" 
                                                                     class="img-fluid rounded"
                                                                     style="max-width: 250px; cursor: pointer;"
                                                                     onclick="window.open('../uploads/bukti_absensi/<?php echo htmlspecialchars($request['bukti']); ?>', '_blank')">
                                                                <div class="mt-2">
                                                                    <small class="text-muted">Klik gambar untuk memperbesar</small>
                                                                </div>
                                                            </div>
                                                        <?php else: ?>
                                                            <a href="../uploads/bukti_absensi/<?php echo htmlspecialchars($request['bukti']); ?>" 
                                                               target="_blank" 
                                                               class="evidence-file">
                                                                <i class="fas fa-file-download"></i>
                                                                <?php echo htmlspecialchars($request['bukti']); ?>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($request['bukti_lokasi'])): ?>
                                                    <div class="evidence-item">
                                                        <div class="evidence-subtitle" style="font-weight: 600; margin-bottom: 0.5rem;">Bukti Lokasi</div>
                                                        <?php 
                                                        $file_extension = strtolower(pathinfo($request['bukti_lokasi'], PATHINFO_EXTENSION));
                                                        $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                                        
                                                        if (in_array($file_extension, $image_extensions)): ?>
                                                            <div class="evidence-image">
                                                                <img src="../uploads/bukti_lokasi/<?php echo htmlspecialchars($request['bukti_lokasi']); ?>" 
                                                                     alt="Bukti Lokasi" 
                                                                     class="img-fluid rounded"
                                                                     style="max-width: 250px; cursor: pointer;"
                                                                     onclick="window.open('../uploads/bukti_lokasi/<?php echo htmlspecialchars($request['bukti_lokasi']); ?>', '_blank')">
                                                                <div class="mt-2">
                                                                    <small class="text-muted">Klik gambar untuk memperbesar</small>
                                                                </div>
                                                            </div>
                                                        <?php else: ?>
                                                            <a href="../uploads/bukti_lokasi/<?php echo htmlspecialchars($request['bukti_lokasi']); ?>" 
                                                               target="_blank" 
                                                               class="evidence-file">
                                                                <i class="fas fa-file-download"></i>
                                                                <?php echo htmlspecialchars($request['bukti_lokasi']); ?>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($request['catatan_guru'])): ?>
                                    <div class="catatan-section">
                                        <div class="catatan-title">Catatan Guru</div>
                                        <div class="catatan-content"><?php echo htmlspecialchars($request['catatan_guru']); ?></div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($request['verifikasi_guru'] === 'menunggu'): ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="absen_id" value="<?php echo $request['id_absen']; ?>">
                                        <input type="hidden" name="action" value="">
                                        
                                        <div class="catatan-section">
                                            <div class="catatan-title">Catatan (Opsional)</div>
                                            <textarea name="catatan" placeholder="Tambahkan catatan untuk siswa..."></textarea>
                                        </div>
                                        
                                        <div class="action-buttons">
                                            <button type="submit" name="approve_attendance" 
                                                    onclick="this.form.action.value='approve'; this.form.submit();"
                                                    class="btn btn-success">
                                                <i class="fas fa-check"></i> Setujui
                                            </button>
                                            <button type="submit" name="approve_attendance"
                                                    onclick="this.form.action.value='reject'; this.form.submit();" 
                                                    class="btn btn-danger">
                                                <i class="fas fa-times"></i> Tolak
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-clipboard-times"></i>
                            <h3>Belum Ada Ajuan Absensi</h3>
                            <p>Belum ada siswa yang mengajukan absensi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tabs
            const allTabs = document.querySelectorAll('.tab-content');
            allTabs.forEach(tab => tab.classList.remove('active'));
            
            // Remove active class from all buttons
            const allButtons = document.querySelectorAll('.filter-tab');
            allButtons.forEach(button => button.classList.remove('active'));
            
            // Show selected tab
            document.getElementById('tab-' + tabName).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        // Auto-refresh every 2 minutes for pending requests
        setTimeout(() => {
            window.location.reload();
        }, 2 * 60 * 1000);
    </script>
</body>
</html>