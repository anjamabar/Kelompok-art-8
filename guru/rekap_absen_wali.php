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

// Ambil data guru
$query = "SELECT g.*, k.nama_kelas FROM guru g 
          LEFT JOIN kelas k ON g.id_guru = k.id_wali 
          WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

// Filter parameters
$selected_kelas = $_GET['kelas'] ?? '';
$selected_mapel = $_GET['mapel'] ?? '';
$selected_siswa = $_GET['siswa'] ?? '';
$selected_bulan = $_GET['bulan'] ?? date('n');
$selected_tahun = $_GET['tahun'] ?? date('Y');

// Ambil daftar kelas yang diajar guru (jika wali kelas)
$kelas_query = "SELECT * FROM kelas WHERE id_wali = ?";
$stmt = $conn->prepare($kelas_query);
$stmt->bind_param("i", $guru['id_guru']);
$stmt->execute();
$kelas_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambil daftar mata pelajaran
$mapel_query = "SELECT m.*, g.nama_guru FROM mapel m 
               LEFT JOIN guru g ON m.id_guru = g.id_guru
               ORDER BY m.nama_mapel";
$mapel_result = $conn->query($mapel_query);
$mapel_list = $mapel_result->fetch_all(MYSQLI_ASSOC);

// Ambil daftar siswa berdasarkan kelas yang dipilih
$siswa_query = "SELECT s.id_siswa, s.nama_siswa, s.nis, k.nama_kelas 
                FROM siswa s 
                JOIN kelas k ON s.id_kelas = k.id_kelas";
if ($selected_kelas) {
    $siswa_query .= " WHERE s.id_kelas = ?";
    $stmt = $conn->prepare($siswa_query);
    $stmt->bind_param("i", $selected_kelas);
    $stmt->execute();
    $siswa_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    // Jika tidak ada kelas yang dipilih, ambil siswa dari kelas yang diwalinya
    if (!empty($kelas_list)) {
        $kelas_ids = array_column($kelas_list, 'id_kelas');
        $placeholders = str_repeat('?,', count($kelas_ids) - 1) . '?';
        $siswa_query .= " WHERE s.id_kelas IN ($placeholders)";
        $stmt = $conn->prepare($siswa_query);
        $stmt->bind_param(str_repeat('i', count($kelas_ids)), ...$kelas_ids);
        $stmt->execute();
        $siswa_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $siswa_list = [];
    }
}

// Query utama untuk rekap absensi
$rekap_query = "SELECT 
                s.id_siswa,
                s.nama_siswa,
                s.nis,
                k.nama_kelas,
                m.nama_mapel,
                g.nama_guru AS guru_mapel,
                a.tanggal,
                a.jam,
                a.status,
                a.alasan,
                a.verifikasi_guru
                FROM absensi a
                JOIN siswa s ON a.id_siswa = s.id_siswa
                JOIN kelas k ON a.id_kelas = k.id_kelas
                JOIN mapel m ON a.id_mapel = m.id_mapel
                JOIN guru g ON m.id_guru = g.id_guru
                WHERE 1=1";

$params = [];
$types = "";

// Add filters
if ($selected_kelas) {
    $rekap_query .= " AND a.id_kelas = ?";
    $params[] = $selected_kelas;
    $types .= "i";
}

if ($selected_mapel) {
    $rekap_query .= " AND a.id_mapel = ?";
    $params[] = $selected_mapel;
    $types .= "i";
}

if ($selected_siswa) {
    $rekap_query .= " AND a.id_siswa = ?";
    $params[] = $selected_siswa;
    $types .= "i";
}

if ($selected_bulan && $selected_tahun) {
    $rekap_query .= " AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ?";
    $params[] = $selected_bulan;
    $params[] = $selected_tahun;
    $types .= "ii";
}

$rekap_query .= " ORDER BY a.tanggal DESC, s.nama_siswa, m.nama_mapel";

if (!empty($params)) {
    $stmt = $conn->prepare($rekap_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rekap_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $rekap_data = $conn->query($rekap_query)->fetch_all(MYSQLI_ASSOC);
}

// Query untuk statistik
$stats_query = "SELECT 
                COUNT(CASE WHEN status = 'hadir' THEN 1 END) as total_hadir,
                COUNT(CASE WHEN status = 'izin' THEN 1 END) as total_izin,
                COUNT(CASE WHEN status = 'sakit' THEN 1 END) as total_sakit,
                COUNT(CASE WHEN status = 'alpa' THEN 1 END) as total_alpa,
                COUNT(*) as total_absensi
                FROM absensi a
                JOIN siswa s ON a.id_siswa = s.id_siswa
                JOIN kelas k ON a.id_kelas = k.id_kelas
                WHERE 1=1";

$stats_params = [];
$stats_types = "";

if ($selected_kelas) {
    $stats_query .= " AND a.id_kelas = ?";
    $stats_params[] = $selected_kelas;
    $stats_types .= "i";
}

if ($selected_mapel) {
    $stats_query .= " AND a.id_mapel = ?";
    $stats_params[] = $selected_mapel;
    $stats_types .= "i";
}

if ($selected_siswa) {
    $stats_query .= " AND a.id_siswa = ?";
    $stats_params[] = $selected_siswa;
    $stats_types .= "i";
}

if ($selected_bulan && $selected_tahun) {
    $stats_query .= " AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ?";
    $stats_params[] = $selected_bulan;
    $stats_params[] = $selected_tahun;
    $stats_types .= "ii";
}

if (!empty($stats_params)) {
    $stmt = $conn->prepare($stats_query);
    $stmt->bind_param($stats_types, ...$stats_params);
    $stmt->execute();
    $statistics = $stmt->get_result()->fetch_assoc();
} else {
    $statistics = $conn->query($stats_query)->fetch_assoc();
}

$page_title = "Rekap Absensi Siswa";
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
        
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-light);
            border: 1px solid var(--border-color);
        }
        
        .btn-secondary:hover {
            background: var(--bg-secondary-hover);
        }
        
        .stats-grid {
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
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }
        
        .stat-card.hadir::before { background: var(--success); }
        .stat-card.izin::before { background: var(--info); }
        .stat-card.sakit::before { background: var(--warning); }
        .stat-card.alpa::before { background: var(--danger); }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .stat-title {
            color: var(--text-light);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .stat-card.hadir .stat-icon { background: var(--success); color: white; }
        .stat-card.izin .stat-icon { background: var(--info); color: white; }
        .stat-card.sakit .stat-icon { background: var(--warning); color: white; }
        .stat-card.alpa .stat-icon { background: var(--danger); color: white; }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        
        .data-container {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .data-header {
            background: var(--bg-dark);
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .data-title {
            color: var(--text-primary);
            font-weight: 600;
            margin: 0;
        }
        
        .data-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: var(--bg-dark);
            color: var(--text-light);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
            white-space: nowrap;
        }
        
        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-light);
        }
        
        .data-table tr:hover {
            background: var(--bg-hover);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-hadir { background: var(--success); color: white; }
        .status-izin { background: var(--info); color: white; }
        .status-sakit { background: var(--warning); color: white; }
        .status-alpa { background: var(--danger); color: white; }
        
        .verif-approved { background: var(--success); color: white; }
        .verif-rejected { background: var(--danger); color: white; }
        .verif-pending { background: var(--bg-secondary); color: var(--text-light); }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                margin-left: 0;
            }
            
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .data-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .data-actions {
                width: 100%;
                justify-content: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">
                <h1 class="page-title">Rekap Absensi Siswa</h1>
            <p class="page-subtitle"><?= date('l, d F Y') ?></p>

            <!-- Filter Section -->
            <div class="filter-container">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label for="kelas">Kelas</label>
                        <select id="kelas" name="kelas">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($kelas_list as $kelas): ?>
                                <option value="<?= $kelas['id_kelas'] ?>" <?= $selected_kelas == $kelas['id_kelas'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kelas['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="mapel">Mata Pelajaran</label>
                        <select id="mapel" name="mapel">
                            <option value="">Semua Mata Pelajaran</option>
                            <?php foreach ($mapel_list as $mapel): ?>
                                <option value="<?= $mapel['id_mapel'] ?>" <?= $selected_mapel == $mapel['id_mapel'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mapel['nama_mapel']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="siswa">Siswa</label>
                        <select id="siswa" name="siswa">
                            <option value="">Semua Siswa</option>
                            <?php foreach ($siswa_list as $siswa): ?>
                                <option value="<?= $siswa['id_siswa'] ?>" <?= $selected_siswa == $siswa['id_siswa'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($siswa['nama_siswa']) ?> (<?= htmlspecialchars($siswa['nis'] ?? '-') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="bulan">Bulan</label>
                        <select id="bulan" name="bulan">
                            <?php
                            $bulan_nama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                            for ($i = 1; $i <= 12; $i++):
                            ?>
                                <option value="<?= $i ?>" <?= $selected_bulan == $i ? 'selected' : '' ?>>
                                    <?= $bulan_nama[$i] ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="tahun">Tahun</label>
                        <select id="tahun" name="tahun">
                            <?php for ($i = date('Y'); $i >= date('Y') - 5; $i--): ?>
                                <option value="<?= $i ?>" <?= $selected_tahun == $i ? 'selected' : '' ?>>
                                    <?= $i ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="rekap_absen_wali.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Statistik Cards -->
            <div class="stats-grid">
                <div class="stat-card hadir">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Hadir</div>
                            <div class="stat-value"><?= $statistics['total_hadir'] ?? 0 ?></div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card izin">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Izin</div>
                            <div class="stat-value"><?= $statistics['total_izin'] ?? 0 ?></div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card sakit">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Sakit</div>
                            <div class="stat-value"><?= $statistics['total_sakit'] ?? 0 ?></div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-heart-pulse"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card alpa">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Alpa</div>
                            <div class="stat-value"><?= $statistics['total_alpa'] ?? 0 ?></div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                </div>
            </div>

                <!-- Tabel Rekap Absensi -->
            <div class="data-container">
                <div class="data-header">
                    <h3 class="data-title">Data Rekap Absensi</h3>
                    <div class="data-actions">
                        <button class="btn btn-primary" onclick="exportToCSV()">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </button>
                        <button class="btn btn-primary" onclick="exportToExcel()">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                    </div>
                </div>
                <div class="table-container">
                    <?php if (count($rekap_data) > 0): ?>
                        <table class="data-table" id="rekapTable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Siswa</th>
                                    <th>NIS</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Guru Pengajar</th>
                                    <th>Tanggal</th>
                                    <th>Jam</th>
                                    <th>Status</th>
                                    <th>Alasan</th>
                                    <th>Verifikasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($rekap_data as $row): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($row['nama_siswa']) ?></td>
                                        <td><?= htmlspecialchars($row['nis'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($row['nama_kelas']) ?></td>
                                        <td><?= htmlspecialchars($row['nama_mapel']) ?></td>
                                        <td><?= htmlspecialchars($row['guru_mapel']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                        <td><?= date('H:i', strtotime($row['jam'])) ?></td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            switch($row['status']) {
                                                case 'hadir': $status_class = 'status-hadir'; break;
                                                case 'izin': $status_class = 'status-izin'; break;
                                                case 'sakit': $status_class = 'status-sakit'; break;
                                                case 'alpa': $status_class = 'status-alpa'; break;
                                            }
                                            ?>
                                            <span class="status-badge <?= $status_class ?>">
                                                <?= ucfirst($row['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($row['alasan'] ?? '-') ?></td>
                                        <td>
                                            <?php
                                            $verif_class = '';
                                            switch($row['verifikasi_guru']) {
                                                case 'disetujui': $verif_class = 'verif-approved'; break;
                                                case 'ditolak': $verif_class = 'verif-rejected'; break;
                                                default: $verif_class = 'verif-pending'; break;
                                            }
                                            ?>
                                            <span class="status-badge <?= $verif_class ?>">
                                                <?= ucfirst($row['verifikasi_guru']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h4>Tidak Ada Data</h4>
                            <p>Tidak ada data absensi yang sesuai dengan filter yang dipilih.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            </div>
    </div>

    <script>
        // Update student dropdown when class changes
        document.getElementById('kelas').addEventListener('change', function() {
            const kelasId = this.value;
            const siswaSelect = document.getElementById('siswa');
            
            // Reset student dropdown
            siswaSelect.innerHTML = '<option value="">Semua Siswa</option>';
            
            if (kelasId) {
                // Fetch students for selected class via AJAX
                fetch(`get_siswa_by_kelas.php?kelas=${kelasId}`)
                    .then(response => response.json())
                    .then(data => {
                        data.forEach(siswa => {
                            const option = document.createElement('option');
                            option.value = siswa.id_siswa;
                            option.textContent = `${siswa.nama_siswa} (${siswa.nis || '-'})`;
                            if (siswa.id_siswa == '<?= $selected_siswa ?>') {
                                option.selected = true;
                            }
                            siswaSelect.appendChild(option);
                        });
                    })
                    .catch(error => {
                        console.error('Error fetching students:', error);
                    });
            }
        });
        
        function exportToCSV() {
            const table = document.getElementById('rekapTable');
            if (!table) {
                alert('Tidak ada data untuk diekspor');
                return;
            }
            
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cols = row.querySelectorAll('td, th');
                const rowData = [];
                
                for (let j = 0; j < cols.length; j++) {
                    const cell = cols[j];
                    const text = cell.textContent.trim();
                    // Escape quotes and wrap in quotes if contains comma
                    const escaped = text.includes(',') ? `"${text.replace(/"/g, '""')}"` : text;
                    rowData.push(escaped);
                }
                
                csv.push(rowData.join(','));
            }
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            
            link.setAttribute('href', url);
            link.setAttribute('download', `rekap_absensi_${new Date().toISOString().split('T')[0]}.csv`);
            link.style.visibility = 'hidden';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        function exportToExcel() {
            // Simple export to Excel format (CSV with .xlsx extension)
            exportToCSV();
            // For proper Excel export, you would need a library like SheetJS
            alert('Export Excel akan menggunakan format CSV. Untuk format Excel yang lengkap, diperlukan library tambahan.');
        }
    </script>
</body>
</html>
