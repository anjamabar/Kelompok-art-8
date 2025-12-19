<?php
session_start();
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

// Set timezone ke WITA (Waktu Indonesia Tengah)
date_default_timezone_set('Asia/Makassar');

// Ambil jadwal mengajar
$query = "SELECT j.*, k.nama_kelas, m.nama_mapel 
          FROM jadwal j
          JOIN kelas k ON j.id_kelas = k.id_kelas
          JOIN mapel m ON j.id_mapel = m.id_mapel
          WHERE m.id_guru = ?
          ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $guru['id_guru']);
$stmt->execute();
$result = $stmt->get_result();

// Kelompokkan jadwal per hari
$jadwal_per_hari = [];
$days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$hari_ini = date('N'); // 1 (Senin) sampai 7 (Minggu)
$current_time = date('H:i:s');

while ($row = $result->fetch_assoc()) {
    $jadwal_per_hari[$row['hari']][] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Mengajar - Sistem Absensi Sekolah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/dark-theme.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        :root {
            --bg-dark: #374151;
            --bg-darker: #1f2937;
            --bg-light: #4b5563;
            --bg-card: #2d3748;
            --text-light: #f3f4f6;
            --text-muted: #9ca3af;
            --text-dim: #6b7280;
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --primary-light: #818cf8;
            --success: #10b981;
            --success-hover: #059669;
            --warning: #f59e0b;
            --warning-hover: #d97706;
            --danger: #ef4444;
            --danger-hover: #dc2626;
            --border-color: #4b5563;
            --border-light: #6b7280;
            --shadow: rgba(0, 0, 0, 0.25);
            --shadow-light: rgba(0, 0, 0, 0.1);
        }
        
        body {
            background: linear-gradient(135deg, var(--bg-darker) 0%, var(--bg-dark) 100%);
            color: var(--text-light);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }
        
        /* Override untuk memastikan sidebar fixed */
        .sidebar {
            position: fixed !important;
            left: 0 !important;
            top: 0 !important;
            height: 100vh !important;
            overflow-y: auto !important;
            z-index: 100 !important;
            width: 260px !important;
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            background: transparent;
            position: relative;
            width: calc(100% - 260px);
            min-width: 0;
            overflow-x: hidden;
            margin-left: 260px;
        }
        
        .main-content::before {
            content: "";
            position: fixed;
            top: 0;
            right: 0;
            width: 40%;
            height: 100%;
            background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
            background: rgba(45, 55, 72, 0.5);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px var(--shadow);
        }
        
        .header h1 {
            background: linear-gradient(135deg, var(--text-light) 0%, var(--primary-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
            font-size: 2rem;
            margin: 0;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-avatar {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
            color: white;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }
        
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 0 4px 6px var(--shadow);
            margin-bottom: 1.5rem;
            color: var(--text-light);
        }
        
        .card-header {
            padding: 1.5rem;
            background: rgba(75, 85, 99, 0.3);
            border-bottom: 1px solid var(--border-color);
            border-radius: 8px 8px 0 0;
        }
        
        .card-header h3 {
            margin: 0;
            color: var(--text-light);
            font-weight: 600;
            font-size: 1.25rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .table {
            width: 100%;
            margin-bottom: 1rem;
            color: var(--text-light);
            border-collapse: collapse;
            background: var(--bg-card);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table th,
        .table td {
            padding: 12px 15px;
            vertical-align: top;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-light);
        }
        
        .table thead th {
            vertical-align: bottom;
            border-bottom: 2px solid var(--border-color);
            background-color: var(--bg-light);
            color: var(--text-light);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.08em;
        }
        
        .table-hover tbody tr:hover {
            background-color: var(--bg-light);
        }
        
        .table-primary {
            background-color: rgba(99, 102, 241, 0.1) !important;
        }
        
        .table-primary td {
            color: var(--primary-light);
            font-weight: 500;
        }
        
        .status-badge {
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 999px;
            text-transform: uppercase;
            display: inline-block;
        }
        
        .status-ongoing {
            background-color: var(--success);
            color: white;
        }
        
        .status-upcoming {
            background-color: var(--warning);
            color: white;
        }
        
        .status-finished {
            background-color: var(--text-muted);
            color: white;
        }
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.35rem;
            background-color: var(--primary);
            color: white;
            margin-left: 8px;
        }
        
        .table-responsive {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-muted {
            color: var(--text-muted);
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 1rem;
            }
            
            .header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="header">
                <h1>Jadwal Mengajar</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($guru['nama_guru'] ?? 'Guru'); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr($guru['nama_guru'] ?? 'G', 0, 1)); ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Jadwal Mengajar Minggu Ini</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Hari</th>
                                    <th>Waktu</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                
                                foreach ($days as $index => $day): 
                                    $is_today = ($index + 1 == $hari_ini);
                                    $has_schedule = isset($jadwal_per_hari[$day]);
                                ?>
                                    <tr class="<?= $is_today ? 'table-primary' : '' ?>">
                                        <td>
                                            <?= $day ?>
                                            <?php if ($is_today): ?>
                                                <span class="badge">Hari Ini</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($has_schedule): ?>
                                            <?php 
                                            $first = true;
                                            foreach ($jadwal_per_hari[$day] as $jadwal): 
                                                $start_time = $jadwal['jam_mulai'];
                                                $end_time = $jadwal['jam_selesai'];
                                                $is_ongoing = ($is_today && $current_time >= $start_time && $current_time <= $end_time);
                                                $is_upcoming = ($is_today && $current_time < $start_time);
                                            ?>
                                                <?php if (!$first): ?>
                                                    <tr class="<?= $is_today ? 'table-primary' : '' ?>">
                                                        <td></td>
                                                <?php endif; ?>
                                                <td><?= date('H:i', strtotime($start_time)) . ' - ' . date('H:i', strtotime($end_time)) ?></td>
                                                <td><?= htmlspecialchars($jadwal['nama_kelas']) ?></td>
                                                <td><?= htmlspecialchars($jadwal['nama_mapel']) ?></td>
                                                <td>
                                                    <?php if ($is_ongoing): ?>
                                                        <span class="status-badge status-ongoing">Sedang Berlangsung</span>
                                                    <?php elseif ($is_upcoming): ?>
                                                        <span class="status-badge status-upcoming">Akan Datang</span>
                                                    <?php elseif ($is_today && $current_time > $end_time): ?>
                                                        <span class="status-badge status-finished">Selesai</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                </tr>
                                                <?php $first = false; ?>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <td colspan="4" class="text-center text-muted">Tidak ada jadwal</td>
                                            </tr>
                                        <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Auto refresh halaman setiap 1 menit
        setTimeout(function() {
            location.reload();
        }, 60000);

        // Highlight menu aktif di sidebar
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop();
            const menuItems = document.querySelectorAll('.sidebar-menu a');
            
            menuItems.forEach(item => {
                if (item.getAttribute('href') === currentPage) {
                    item.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>