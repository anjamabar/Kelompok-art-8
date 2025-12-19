<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'siswa') {
    header('Location: ../index.php');
    exit();
}

$conn = new mysqli('localhost', 'root', '', 'sekolah');
if ($conn->connect_error) { die('Koneksi gagal: ' . $conn->connect_error); }

// Ambil data siswa
$query = "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

// Pilihan tampilan
$view = isset($_GET['view']) ? $_GET['view'] : 'bulanan';

$labels = [];
$hadir = [];
$izin = [];
$sakit = [];
$alpa = [];
$history_rows = [];

if ($view === 'mingguan') {
  // Minggu berjalan (Senin–Sabtu)
  $labels = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  $mapENtoID = [
    'Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'
  ];
  $tz = new DateTimeZone('Asia/Makassar');
  $start = new DateTime('monday this week', $tz);
  $end = new DateTime('saturday this week 23:59:59', $tz);
  $query = "SELECT DATE(tanggal) as tanggal, DAYNAME(tanggal) as nama_hari,
                   COUNT(CASE WHEN status='hadir' THEN 1 END) as hadir,
                   COUNT(CASE WHEN status='izin' THEN 1 END) as izin,
                   COUNT(CASE WHEN status='sakit' THEN 1 END) as sakit,
                   COUNT(CASE WHEN status='alpa' THEN 1 END) as alpa
            FROM absensi
            WHERE id_siswa = ?
              AND tanggal BETWEEN ? AND ?
              AND DAYOFWEEK(tanggal) BETWEEN 2 AND 7
            GROUP BY DATE(tanggal), DAYNAME(tanggal)
            ORDER BY tanggal ASC";
  $stmt = $conn->prepare($query);
  $startStr = $start->format('Y-m-d');
  $endStr = $end->format('Y-m-d');
  $stmt->bind_param('iss', $siswa['id_siswa'], $startStr, $endStr);
  $stmt->execute();
  $rekap = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $hadirByDay = array_fill_keys($labels, 0);
  $izinByDay  = array_fill_keys($labels, 0);
  $sakitByDay = array_fill_keys($labels, 0);
  $alpaByDay  = array_fill_keys($labels, 0);
  foreach ($rekap as $row) {
    $dayID = $mapENtoID[$row['nama_hari']] ?? $row['nama_hari'];
    if (!isset($hadirByDay[$dayID])) continue;
    $hadirByDay[$dayID] += (int)($row['hadir'] ?? 0);
    $izinByDay[$dayID]  += (int)($row['izin'] ?? 0);
    $sakitByDay[$dayID] += (int)($row['sakit'] ?? 0);
    $alpaByDay[$dayID]  += (int)($row['alpa'] ?? 0);
  }
  $hadir = array_values($hadirByDay);
  $izin  = array_values($izinByDay);
  $sakit = array_values($sakitByDay);
  $alpa  = array_values($alpaByDay);
} elseif ($view === 'bulanan') {
  // Bulan ini per hari
  $labels = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  $mapENtoID = [
    'Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'
  ];
  $query = "SELECT DATE(tanggal) as tanggal, DAYNAME(tanggal) as nama_hari,
                   COUNT(CASE WHEN status='hadir' THEN 1 END) as hadir,
                   COUNT(CASE WHEN status='izin' THEN 1 END) as izin,
                   COUNT(CASE WHEN status='sakit' THEN 1 END) as sakit,
                   COUNT(CASE WHEN status='alpa' THEN 1 END) as alpa
            FROM absensi
            WHERE id_siswa = ?
              AND MONTH(tanggal) = MONTH(CURDATE())
              AND YEAR(tanggal) = YEAR(CURDATE())
              AND DAYOFWEEK(tanggal) BETWEEN 2 AND 7
            GROUP BY DATE(tanggal), DAYNAME(tanggal)
            ORDER BY tanggal ASC";
  $stmt = $conn->prepare($query);
  $stmt->bind_param('i', $siswa['id_siswa']);
  $stmt->execute();
  $rekap = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $hadirByDay = array_fill_keys($labels, 0);
  $izinByDay  = array_fill_keys($labels, 0);
  $sakitByDay = array_fill_keys($labels, 0);
  $alpaByDay  = array_fill_keys($labels, 0);
  foreach ($rekap as $row) {
    $dayID = $mapENtoID[$row['nama_hari']] ?? $row['nama_hari'];
    if (!isset($hadirByDay[$dayID])) continue;
    $hadirByDay[$dayID] += (int)($row['hadir'] ?? 0);
    $izinByDay[$dayID]  += (int)($row['izin'] ?? 0);
    $sakitByDay[$dayID] += (int)($row['sakit'] ?? 0);
    $alpaByDay[$dayID]  += (int)($row['alpa'] ?? 0);
  }
  $hadir = array_values($hadirByDay);
  $izin  = array_values($izinByDay);
  $sakit = array_values($sakitByDay);
  $alpa  = array_values($alpaByDay);
} elseif ($view === 'semester') {
  // Semester 6 bulan berjalan: Jan–Jun atau Jul–Des
  $month = (int)date('n');
  $year = (int)date('Y');
  if ($month <= 6) { $startMonth = 1; $endMonth = 6; }
  else { $startMonth = 7; $endMonth = 12; }
  $labels = [];
  for ($m = $startMonth; $m <= $endMonth; $m++) {
    $labels[] = date('M', mktime(0,0,0,$m,1,$year));
  }
  $query = "SELECT YEAR(tanggal) as tahun, MONTH(tanggal) as bulan,
                   COUNT(CASE WHEN status='hadir' THEN 1 END) as hadir,
                   COUNT(CASE WHEN status='izin' THEN 1 END) as izin,
                   COUNT(CASE WHEN status='sakit' THEN 1 END) as sakit,
                   COUNT(CASE WHEN status='alpa' THEN 1 END) as alpa
            FROM absensi
            WHERE id_siswa = ?
              AND YEAR(tanggal) = ?
              AND MONTH(tanggal) BETWEEN ? AND ?
            GROUP BY YEAR(tanggal), MONTH(tanggal)
            ORDER BY YEAR(tanggal), MONTH(tanggal)";
  $stmt = $conn->prepare($query);
  $stmt->bind_param('iiii', $siswa['id_siswa'], $year, $startMonth, $endMonth);
  $stmt->execute();
  $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $hadirMap = array_fill(0, ($endMonth-$startMonth+1), 0);
  $izinMap  = array_fill(0, ($endMonth-$startMonth+1), 0);
  $sakitMap = array_fill(0, ($endMonth-$startMonth+1), 0);
  $alpaMap  = array_fill(0, ($endMonth-$startMonth+1), 0);
  foreach ($rows as $r) {
    $idx = $r['bulan'] - $startMonth;
    $hadirMap[$idx] = (int)$r['hadir'];
    $izinMap[$idx]  = (int)$r['izin'];
    $sakitMap[$idx] = (int)$r['sakit'];
    $alpaMap[$idx]  = (int)$r['alpa'];
  }
  $hadir = $hadirMap; $izin = $izinMap; $sakit = $sakitMap; $alpa = $alpaMap;
} else { // riwayat
  $query = "SELECT DATE(tanggal) as tanggal, DAYNAME(tanggal) as nama_hari, status
            FROM absensi
            WHERE id_siswa = ?
              AND MONTH(tanggal) = MONTH(CURDATE())
              AND YEAR(tanggal) = YEAR(CURDATE())
            ORDER BY tanggal DESC";
  $stmt = $conn->prepare($query);
  $stmt->bind_param('i', $siswa['id_siswa']);
  $stmt->execute();
  $history_rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Statistik Kehadiran - Siswa</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <style>
    :root { --primary-color:#27ae60; --secondary-color:#2ecc71; --dark-color:#2c3e50; --light-color:#f5f7fa; --danger-color:#e74c3c; --warning-color:#f39c12; }
    body { background-color: var(--light-color); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .sidebar { min-height: 100vh; background-color: var(--dark-color); color: #fff; padding: 0; }
    .sidebar-header { padding: 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .sidebar-menu { list-style:none; padding:0; margin:0; }
    .sidebar-menu li a { display:block; padding:0.8rem 1.5rem; color:rgba(255,255,255,0.8); text-decoration:none; transition:all .3s; }
    .sidebar-menu li a:hover, .sidebar-menu li.active a { background-color: rgba(255,255,255,0.1); color:#fff; }
    .sidebar-menu li a i { margin-right:10px; width:20px; text-align:center; }
    .main-content { flex:1; padding:1.5rem; }
    .card { border:none; border-radius:10px; box-shadow:0 0 15px rgba(0,0,0,0.05); margin-bottom:1.5rem; }
    .card-header { background-color:#fff; border-bottom:1px solid rgba(0,0,0,0.05); font-weight:600; }
  </style>
</head>
<body>
  <div class="container-fluid">
    <div class="row">
      <?php include 'includes/sidebar.php'; ?>
      <div class="col-md-10 p-4 main-content">
        <?php include 'includes/navbar.php'; ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h3>Statistik Kehadiran</h3>
          <div class="text-muted">Bulan: <?= date('F Y') ?></div>
        </div>

        <ul class="nav nav-pills mb-3">
          <?php $viewParam = isset($_GET['view']) ? $_GET['view'] : 'bulanan'; ?>
          <li class="nav-item"><a class="nav-link <?= $viewParam==='riwayat'?'active':'' ?>" href="statistik.php?view=riwayat"><i class="bi bi-journal-text me-1"></i> Riwayat</a></li>
          <li class="nav-item"><a class="nav-link <?= $viewParam==='mingguan'?'active':'' ?>" href="statistik.php?view=mingguan"><i class="bi bi-calendar-week me-1"></i> Mingguan</a></li>
          <li class="nav-item"><a class="nav-link <?= $viewParam==='bulanan'?'active':'' ?>" href="statistik.php?view=bulanan"><i class="bi bi-calendar2 me-1"></i> Bulanan</a></li>
          <li class="nav-item"><a class="nav-link <?= $viewParam==='semester'?'active':'' ?>" href="statistik.php?view=semester"><i class="bi bi-calendar3 me-1"></i> Semester</a></li>
        </ul>

        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <?php if ($viewParam==='riwayat'): ?>
              <h5 class="mb-0">Riwayat Kehadiran Bulan Ini</h5>
              <small class="text-muted">Daftar kehadiran terbaru</small>
            <?php elseif ($viewParam==='mingguan'): ?>
              <h5 class="mb-0">Statistik Mingguan (Senin–Sabtu)</h5>
              <small class="text-muted">Minggu berjalan</small>
            <?php elseif ($viewParam==='bulanan'): ?>
              <h5 class="mb-0">Statistik Bulanan per Hari (Senin–Sabtu)</h5>
              <small class="text-muted">Ringkasan bulan ini</small>
            <?php else: ?>
              <h5 class="mb-0">Statistik Semester (6 Bulan)</h5>
              <small class="text-muted">Periode semester berjalan</small>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <?php if ($viewParam==='riwayat'): ?>
              <?php if (!empty($history_rows)): ?>
                <div class="table-responsive">
                  <table class="table table-striped">
                    <thead>
                      <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($history_rows as $row): ?>
                        <tr>
                          <td><?= htmlspecialchars($row['tanggal']) ?></td>
                          <td><?= htmlspecialchars($row['nama_hari']) ?></td>
                          <td>
                            <?php $st = strtolower($row['status']);
                              $badge = 'secondary';
                              if ($st==='hadir') $badge='success';
                              elseif ($st==='izin') $badge='info';
                              elseif ($st==='sakit') $badge='warning';
                              elseif ($st==='alpa') $badge='danger';
                            ?>
                            <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars(ucfirst($st)) ?></span>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <div class="alert alert-light border">Belum ada riwayat kehadiran bulan ini.</div>
              <?php endif; ?>
            <?php else: ?>
              <?php if (!empty($labels)): ?>
                <div style="height: 300px;">
                  <canvas id="attendanceChart"></canvas>
                </div>
              <?php else: ?>
                <div class="alert alert-light border">Data tidak tersedia untuk periode ini.</div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/chart.umd.min.js"></script>
  <script>
    (function(){
      const isHistory = <?= json_encode($viewParam==='riwayat') ?>;
      if (isHistory) return;
      const labels = <?= json_encode($labels) ?>;
      const data = {
        labels,
        datasets: [
          { label: 'Hadir', data: <?= json_encode($hadir) ?>, backgroundColor: '#27ae60' },
          { label: 'Izin',  data: <?= json_encode($izin) ?>,  backgroundColor: '#3498db' },
          { label: 'Sakit', data: <?= json_encode($sakit) ?>, backgroundColor: '#f39c12' },
          { label: 'Alpa',  data: <?= json_encode($alpa) ?>,  backgroundColor: '#e74c3c' }
        ]
      };
      const ctx = document.getElementById('attendanceChart');
      if (!ctx) return;
      new Chart(ctx, {
        type: 'bar',
        data,
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            x: { stacked: false },
            y: { stacked: false, beginAtZero: true, ticks: { precision: 0 } }
          },
          plugins: {
            legend: { position: 'top' },
            tooltip: { mode: 'index', intersect: false }
          }
        }
      });
    })();
  </script>
</body>
</html>
