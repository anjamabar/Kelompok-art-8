<?php
session_start();

// Check if user is logged in and has guru role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'guru') {
    header('Location: ../index.php');
    exit();
}

// Koneksi database
$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data guru
$guru_id = $_SESSION['user_id'];
$query = "SELECT g.* FROM guru g WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru_id);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

// Handle filters
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // Awal bulan ini
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Hari ini
$class_filter = $_GET['class'] ?? '';
$mapel_filter = $_GET['mapel'] ?? '';
$report_type = $_GET['report_type'] ?? 'detail'; // detail atau rekap

// Get classes taught by this teacher
$query = "SELECT DISTINCT k.id_kelas, k.nama_kelas 
          FROM kelas k 
          JOIN jadwal j ON k.id_kelas = j.id_kelas 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          WHERE m.id_guru = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru['id_guru']);
$stmt->execute();
$classes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get subjects taught by this teacher
$query = "SELECT DISTINCT m.id_mapel, m.nama_mapel 
          FROM mapel m 
          WHERE m.id_guru = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru['id_guru']);
$stmt->execute();
$subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Build attendance query based on report type
$where_conditions = ["m.id_guru = ?"];
$params = [$guru['id_guru']];
$types = "i";

if (!empty($date_from)) {
    $where_conditions[] = "a.tanggal >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $where_conditions[] = "a.tanggal <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if (!empty($class_filter)) {
    $where_conditions[] = "k.id_kelas = ?";
    $params[] = $class_filter;
    $types .= "i";
}

if (!empty($mapel_filter)) {
    $where_conditions[] = "m.id_mapel = ?";
    $params[] = $mapel_filter;
    $types .= "i";
}

$where_clause = implode(" AND ", $where_conditions);

if ($report_type == 'rekap') {
    // Rekap per siswa
    $query = "SELECT s.id_siswa, s.nama_siswa, u.username as nis, k.nama_kelas,
                     COUNT(*) as total_absen,
                     SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                     SUM(CASE WHEN a.status = 'izin' THEN 1 ELSE 0 END) as izin,
                     SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) as sakit,
                     SUM(CASE WHEN a.status = 'alpa' THEN 1 ELSE 0 END) as alpa
              FROM absensi a
              JOIN siswa s ON a.id_siswa = s.id_siswa
              JOIN users u ON s.id_user = u.id_user
              JOIN kelas k ON a.id_kelas = k.id_kelas
              JOIN mapel m ON a.id_mapel = m.id_mapel
              WHERE $where_clause
              GROUP BY s.id_siswa, s.nama_siswa, u.username, k.nama_kelas
              ORDER BY k.nama_kelas ASC, s.nama_siswa ASC";
} else {
    // Detail absensi
    $query = "SELECT a.*, s.nama_siswa, u.username as nis, k.nama_kelas, m.nama_mapel, j.jam_mulai, j.jam_selesai
              FROM absensi a
              JOIN siswa s ON a.id_siswa = s.id_siswa
              JOIN users u ON s.id_user = u.id_user
              LEFT JOIN jadwal j ON a.id_mapel = j.id_mapel AND a.id_kelas = j.id_kelas
              JOIN mapel m ON a.id_mapel = m.id_mapel
              JOIN kelas k ON a.id_kelas = k.id_kelas
              WHERE $where_clause
              ORDER BY a.tanggal ASC, k.nama_kelas ASC, s.nama_siswa ASC";
}

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$attendance_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate overall statistics
$total_hadir = 0;
$total_izin = 0;
$total_sakit = 0;
$total_alpa = 0;

if ($report_type == 'rekap') {
    foreach ($attendance_data as $data) {
        $total_hadir += $data['hadir'];
        $total_izin += $data['izin'];
        $total_sakit += $data['sakit'];
        $total_alpa += $data['alpa'];
    }
} else {
    foreach ($attendance_data as $data) {
        switch ($data['status']) {
            case 'hadir': $total_hadir++; break;
            case 'izin': $total_izin++; break;
            case 'sakit': $total_sakit++; break;
            case 'alpa': $total_alpa++; break;
        }
    }
}

$page_title = "Laporan Absensi";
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
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Override untuk memastikan sidebar fixed */
        .sidebar {
            position: fixed !important;
            left: 0 !important;
            top: 0 !important;
            height: 100vh !important;
            overflow-y: auto !important;
            z-index: 100 !important;
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            margin-left: 260px;
            overflow-y: auto;
        }
        
        .filter-container {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-group label {
            color: var(--text-light);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background: var(--bg-dark);
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: var(--success-hover);
        }
        
        .btn-warning {
            background: var(--warning);
            color: white;
        }
        
        .btn-warning:hover {
            background: var(--warning-hover);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
        }
        
        .stat-card .number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-card.hadir .number { color: var(--success); }
        .stat-card.izin .number { color: var(--primary); }
        .stat-card.sakit .number { color: var(--warning); }
        .stat-card.alpa .number { color: var(--danger); }
        
        .stat-card p {
            color: var(--text-muted);
            margin: 0;
        }
        
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0;
            margin-bottom: 2rem;
            color: var(--text-light);
            overflow: hidden;
        }
        
        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            background: var(--bg-light);
        }
        
        .card-header h2 {
            margin: 0 0 0.5rem 0;
            color: var(--text-light);
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .card-header p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .card-body {
            padding: 0;
        }
        
        .table-responsive {
            overflow-x: auto;
            max-width: 100%;
        }
        
        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: var(--bg-card);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .report-table th,
        .report-table td {
            padding: 0.75rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-light);
            vertical-align: middle;
        }
        
        .report-table th {
            background: var(--bg-light);
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.05em;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .report-table tbody tr:hover {
            background: rgba(99, 102, 241, 0.05);
        }
        
        .report-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 999px;
            text-transform: uppercase;
        }
        
        .status-hadir { background: var(--success); color: white; }
        .status-izin { background: var(--primary); color: white; }
        .status-sakit { background: var(--warning); color: white; }
        .status-alpa { background: var(--danger); color: white; }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .action-buttons {
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
        
        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }
            
            .card, .card * {
                visibility: visible;
            }
            
            .card {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            
            .no-print {
                display: none !important;
            }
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
                <h1>Laporan Absensi</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['nama'] ?? 'Guru'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama'] ?? 'G', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Filter Container -->
            <div class="filter-container no-print">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label for="date_from">Dari Tanggal</label>
                        <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    <div class="filter-group">
                        <label for="date_to">Sampai Tanggal</label>
                        <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                    <div class="filter-group">
                        <label for="class">Kelas</label>
                        <select id="class" name="class">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id_kelas']; ?>" 
                                        <?php echo ($class_filter == $class['id_kelas']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['nama_kelas']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="mapel">Mata Pelajaran</label>
                        <select id="mapel" name="mapel">
                            <option value="">Semua Mapel</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id_mapel']; ?>" 
                                        <?php echo ($mapel_filter == $subject['id_mapel']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['nama_mapel']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="report_type">Tipe Laporan</label>
                        <select id="report_type" name="report_type">
                            <option value="detail" <?php echo ($report_type == 'detail') ? 'selected' : ''; ?>>Detail</option>
                            <option value="rekap" <?php echo ($report_type == 'rekap') ? 'selected' : ''; ?>>Rekap per Siswa</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card hadir">
                    <div class="number"><?php echo $total_hadir; ?></div>
                    <p><i class="fas fa-check-circle"></i> Hadir</p>
                </div>
                <div class="stat-card izin">
                    <div class="number"><?php echo $total_izin; ?></div>
                    <p><i class="fas fa-file-alt"></i> Izin</p>
                </div>
                <div class="stat-card sakit">
                    <div class="number"><?php echo $total_sakit; ?></div>
                    <p><i class="fas fa-thermometer"></i> Sakit</p>
                </div>
                <div class="stat-card alpa">
                    <div class="number"><?php echo $total_alpa; ?></div>
                    <p><i class="fas fa-times-circle"></i> Alpa</p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons no-print" style="margin-bottom: 2rem;">
                <button onclick="window.print()" class="btn btn-success">
                    <i class="fas fa-print"></i> Cetak
                </button>
                <button onclick="generatePDF()" class="btn btn-warning">
                    <i class="fas fa-file-pdf"></i> Download PDF
                </button>
                <a href="laporan_absensi.php?export=excel&<?php echo http_build_query($_GET); ?>" class="btn btn-primary">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
            </div>

            <!-- Report Table -->
            <div class="card">
                <div class="card-header">
                    <h2>Laporan Absensi <?php echo ucfirst($report_type); ?></h2>
                    <p class="text-muted">
                        Periode: <?php echo date('d M Y', strtotime($date_from)); ?> - <?php echo date('d M Y', strtotime($date_to)); ?>
                        <?php if (!empty($class_filter)): ?>
                            | Kelas: <?php 
                            $class_name = '';
                            foreach ($classes as $class) {
                                if ($class['id_kelas'] == $class_filter) {
                                    $class_name = $class['nama_kelas'];
                                    break;
                                }
                            }
                            echo htmlspecialchars($class_name); 
                            ?>
                        <?php endif; ?>
                        <?php if (!empty($mapel_filter)): ?>
                            | Mapel: <?php 
                            $mapel_name = '';
                            foreach ($subjects as $subject) {
                                if ($subject['id_mapel'] == $mapel_filter) {
                                    $mapel_name = $subject['nama_mapel'];
                                    break;
                                }
                            }
                            echo htmlspecialchars($mapel_name); 
                            ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="card-body">
                    <?php if (!empty($attendance_data)): ?>
                        <div class="table-responsive">
                            <table class="report-table">
                                <thead>
                                    <tr>
                                        <?php if ($report_type == 'rekap'): ?>
                                            <th>No</th>
                                            <th>NIS</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Total</th>
                                            <th>Hadir</th>
                                            <th>Izin</th>
                                            <th>Sakit</th>
                                            <th>Alpa</th>
                                        <?php else: ?>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>Mata Pelajaran</th>
                                            <th>Kelas</th>
                                            <th>NIS</th>
                                            <th>Nama Siswa</th>
                                            <th>Status</th>
                                            <th>Keterangan</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php foreach ($attendance_data as $data): ?>
                                        <tr>
                                            <?php if ($report_type == 'rekap'): ?>
                                                <td><?php echo $no++; ?></td>
                                                <td><?php echo htmlspecialchars($data['nis']); ?></td>
                                                <td><?php echo htmlspecialchars($data['nama_siswa']); ?></td>
                                                <td><?php echo htmlspecialchars($data['nama_kelas']); ?></td>
                                                <td><?php echo $data['total_absen']; ?></td>
                                                <td><?php echo $data['hadir']; ?></td>
                                                <td><?php echo $data['izin']; ?></td>
                                                <td><?php echo $data['sakit']; ?></td>
                                                <td><?php echo $data['alpa']; ?></td>
                                            <?php else: ?>
                                                <td><?php echo $no++; ?></td>
                                                <td><?php echo date('d M Y', strtotime($data['tanggal'])); ?></td>
                                                <td><?php echo htmlspecialchars($data['nama_mapel']); ?></td>
                                                <td><?php echo htmlspecialchars($data['nama_kelas']); ?></td>
                                                <td><?php echo htmlspecialchars($data['nis']); ?></td>
                                                <td><?php echo htmlspecialchars($data['nama_siswa']); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $data['status']; ?>">
                                                        <?php echo ucfirst($data['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($data['alasan'] ?? '-'); ?></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-clipboard-list"></i>
                            <h3>Tidak Ada Data</h3>
                            <p>Tidak ada data absensi yang sesuai dengan filter yang dipilih.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- jsPDF Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    
    <script>
        // Generate PDF function
        function generatePDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            // Get current filter values
            const dateFrom = '<?php echo $date_from; ?>';
            const dateTo = '<?php echo $date_to; ?>';
            const reportType = '<?php echo $report_type; ?>';
            const className = '<?php echo !empty($class_filter) ? $class_name : 'Semua Kelas'; ?>';
            const mapelName = '<?php echo !empty($mapel_filter) ? $mapel_name : 'Semua Mata Pelajaran'; ?>';
            
            // Add header with school info
            doc.setFontSize(16);
            doc.text('SISTEM ABSENSI SEKOLAH', 105, 20, { align: 'center' });
            
            doc.setFontSize(14);
            doc.text('LAPORAN ABSENSI ' + reportType.toUpperCase(), 105, 28, { align: 'center' });
            
            // Add line separator
            doc.setLineWidth(0.5);
            doc.line(14, 32, 196, 32);
            
            // Add report information
            doc.setFontSize(10);
            let yPos = 40;
            
            doc.text('Nama Guru:', 14, yPos);
            doc.setFont(undefined, 'bold');
            doc.text('<?php echo htmlspecialchars($_SESSION['nama']); ?>', 45, yPos);
            doc.setFont(undefined, 'normal');
            
            yPos += 7;
            doc.text('Periode:', 14, yPos);
            doc.setFont(undefined, 'bold');
            doc.text(formatDate(dateFrom) + ' - ' + formatDate(dateTo), 45, yPos);
            doc.setFont(undefined, 'normal');
            
            yPos += 7;
            doc.text('Kelas:', 14, yPos);
            doc.setFont(undefined, 'bold');
            doc.text(className, 45, yPos);
            doc.setFont(undefined, 'normal');
            
            yPos += 7;
            doc.text('Mata Pelajaran:', 14, yPos);
            doc.setFont(undefined, 'bold');
            doc.text(mapelName, 45, yPos);
            doc.setFont(undefined, 'normal');
            
            // Add statistics
            yPos += 10;
            doc.setFont(undefined, 'bold');
            doc.text('RINGKASAN STATISTIK:', 14, yPos);
            doc.setFont(undefined, 'normal');
            
            yPos += 7;
            doc.text('Hadir: ' + <?php echo $total_hadir; ?> + ' | Izin: ' + <?php echo $total_izin; ?> + ' | Sakit: ' + <?php echo $total_sakit; ?> + ' | Alpa: ' + <?php echo $total_alpa; ?>, 14, yPos);
            
            // Add another line separator
            yPos += 5;
            doc.setLineWidth(0.3);
            doc.line(14, yPos, 196, yPos);
            yPos += 10;
            
            // Get table data
            const table = document.querySelector('.report-table');
            const headers = [];
            const rows = [];
            
            // Get headers and clean them
            const headerCells = table.querySelectorAll('thead th');
            headerCells.forEach(cell => {
                headers.push(cell.textContent.trim());
            });
            
            // Get rows and clean data
            const dataRows = table.querySelectorAll('tbody tr');
            dataRows.forEach(row => {
                const rowData = [];
                const cells = row.querySelectorAll('td');
                cells.forEach((cell, index) => {
                    if (reportType === 'detail' && index === 6) {
                        // Status column - get clean text
                        const statusText = cell.textContent.trim();
                        rowData.push(statusText);
                    } else if (reportType === 'rekap' && index >= 4) {
                        // Numeric columns for rekap
                        const numValue = parseInt(cell.textContent.trim()) || 0;
                        rowData.push(numValue.toString());
                    } else {
                        // Regular text cells
                        const text = cell.textContent.trim();
                        rowData.push(text);
                    }
                });
                rows.push(rowData);
            });
            
            // Check if table fits on current page
            const tableHeight = rows.length * 8 + 10;
            if (yPos + tableHeight > 280) {
                doc.addPage();
                yPos = 20;
            }
            
            // Add table using autoTable
            doc.autoTable({
                head: [headers],
                body: rows,
                startY: yPos,
                theme: 'grid',
                styles: {
                    fontSize: 9,
                    cellPadding: 2,
                    valign: 'middle'
                },
                headStyles: {
                    fillColor: [99, 102, 241],
                    textColor: 255,
                    fontStyle: 'bold',
                    fontSize: 9
                },
                alternateRowStyles: {
                    fillColor: [248, 249, 250]
                },
                columnStyles: {
                    0: { cellWidth: 10 }, // No
                    1: { cellWidth: 25 }, // Tanggal/NIS
                    2: { cellWidth: 40 }, // Mapel/Nama
                    3: { cellWidth: 25 }, // Kelas/Kelas
                    4: { cellWidth: 25 }, // NIS/Total
                    5: { cellWidth: 35 }, // Nama/Hadir
                    6: { cellWidth: 15 }, // Status/Izin
                    7: { cellWidth: 15 }, // Keterangan/Sakit
                    8: { cellWidth: 15 }  // Alpa (only for rekap)
                },
                margin: { left: 14, right: 14 }
            });
            
            // Add footer with page number and timestamp
            const finalY = doc.lastAutoTable.finalY || yPos;
            const pageHeight = doc.internal.pageSize.height;
            
            // Add footer on each page
            const pageCount = doc.internal.getNumberOfPages();
            for (let i = 1; i <= pageCount; i++) {
                doc.setPage(i);
                
                // Footer line
                doc.setLineWidth(0.3);
                doc.line(14, pageHeight - 20, 196, pageHeight - 20);
                
                // Footer text
                doc.setFontSize(8);
                doc.setFont(undefined, 'normal');
                doc.text('Dicetak oleh: ' + '<?php echo htmlspecialchars($_SESSION['nama']); ?>' + ' pada ' + new Date().toLocaleString('id-ID'), 14, pageHeight - 15);
                doc.text('Halaman ' + i + ' dari ' + pageCount, 196, pageHeight - 15, { align: 'right' });
            }
            
            // Save PDF with better naming
            const dateStr = new Date().toISOString().split('T')[0];
            const fileName = 'Laporan_Absensi_' + reportType + '_' + dateStr + '.pdf';
            doc.save(fileName);
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID', { 
                day: 'numeric', 
                month: 'long', 
                year: 'numeric' 
            });
        }
    </script>
</body>
</html>
