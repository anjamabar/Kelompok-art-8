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

// Set timezone ke WITA
date_default_timezone_set('Asia/Makassar');

// Ambil data siswa
$query = "SELECT s.*, k.nama_kelas FROM siswa s 
          LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
          WHERE s.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

// Ambil jadwal hari ini
$hari_ini = date('N'); // 1 (Senin) sampai 7 (Minggu)
$nama_hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$nama_hari_ini = $nama_hari[$hari_ini % 7];

$query = "SELECT j.*, m.nama_mapel, m.id_mapel, g.nama_guru 
          FROM jadwal j 
          JOIN mapel m ON j.id_mapel = m.id_mapel 
          JOIN guru g ON m.id_guru = g.id_guru
          WHERE j.id_kelas = ? AND j.hari = ? 
          ORDER BY j.jam_mulai ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("is", $siswa['id_kelas'], $nama_hari_ini);
$stmt->execute();
$jadwal_hari_ini = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Proses submit absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_mapel = $_POST['id_mapel'];
    $status = $_POST['status'];
    $alasan = $_POST['alasan'] ?? '';
    $lokasi = $_POST['lokasi'] ?? '';
    $tanggal = date('Y-m-d');
    $jam = date('H:i:s');
    
    // Handle file upload
    $bukti_file = '';
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/bukti_absensi/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . $_FILES['bukti']['name'];
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['bukti']['tmp_name'], $file_path)) {
            $bukti_file = $file_name;
        }
    }
    // Handle file upload bukti lokasi (gambar)
    $bukti_lokasi_file = '';
    if (isset($_FILES['bukti_lokasi']) && $_FILES['bukti_lokasi']['error'] === UPLOAD_ERR_OK) {
        $upload_dir2 = '../uploads/bukti_lokasi/';
        if (!is_dir($upload_dir2)) {
            mkdir($upload_dir2, 0777, true);
        }
        $file_name2 = time() . '_' . $_FILES['bukti_lokasi']['name'];
        $file_path2 = $upload_dir2 . $file_name2;
        if (move_uploaded_file($_FILES['bukti_lokasi']['tmp_name'], $file_path2)) {
            $bukti_lokasi_file = $file_name2;
        }
    }

    // Pastikan kolom bukti_lokasi tersedia
    $colCheck = $conn->query("SHOW COLUMNS FROM absensi LIKE 'bukti_lokasi'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE absensi ADD bukti_lokasi VARCHAR(255) NULL");
    }
    
    // Insert absensi dengan status menunggu verifikasi
    $query = "INSERT INTO absensi (id_siswa, id_mapel, id_kelas, tanggal, jam, status, alasan, bukti, bukti_lokasi, lokasi, verifikasi_guru) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iiisssssss", $siswa['id_siswa'], $id_mapel, $siswa['id_kelas'], $tanggal, $jam, $status, $alasan, $bukti_file, $bukti_lokasi_file, $lokasi);
    
    if ($stmt->execute()) {
        $success = "Absensi berhasil dikirim. Menunggu verifikasi dari guru.";
    } else {
        $error = "Gagal mengirim absensi. Silakan coba lagi.";
    }
}

// Ambil riwayat absensi siswa
$query = "SELECT a.*, m.nama_mapel, k.nama_kelas, g.nama_guru, a.verifikasi_guru, a.catatan_guru
          FROM absensi a
          JOIN mapel m ON a.id_mapel = m.id_mapel
          JOIN kelas k ON a.id_kelas = k.id_kelas
          JOIN guru g ON m.id_guru = g.id_guru
          WHERE a.id_siswa = ?
          ORDER BY a.tanggal DESC, a.jam DESC
          LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $siswa['id_siswa']);
$stmt->execute();
$riwayat_absensi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi - Sistem Absensi Sekolah</title>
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
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .status-hadir { background-color: #d4edda; color: #155724; }
        .status-izin { background-color: #d1ecf1; color: #0c5460; }
        .status-sakit { background-color: #fff3cd; color: #856404; }
        .status-alpa { background-color: #f8d7da; color: #721c24; }
        .status-menunggu { background-color: #e2e3e5; color: #383d41; }
        .status-disetujui { background-color: #d4edda; color: #155724; }
        .status-ditolak { background-color: #f8d7da; color: #721c24; }
        
        .jadwal-card {
            border-left: 4px solid var(--primary-color);
            transition: transform 0.3s;
        }
        .jadwal-card:hover {
            transform: translateY(-2px);
        }
        .jadwal-card.aktif {
            border-left-color: var(--secondary-color);
            background-color: rgba(46, 204, 113, 0.05);
        }
        
        .form-floating label {
            color: #6c757d;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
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
                    <h3>Absensi</h3>
                    <div class="text-muted"><?= date('l, d F Y H:i:s') ?></div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-circle"></i> <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Form Absensi -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Form Absensi</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="formAbsensi">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <select class="form-select" id="id_mapel" name="id_mapel" required>
                                            <option value="">Pilih Mata Pelajaran</option>
                                            <?php foreach ($jadwal_hari_ini as $jadwal): ?>
                                                <option value="<?= $jadwal['id_mapel'] ?>">
                                                    <?= htmlspecialchars($jadwal['nama_mapel']) ?> - 
                                                    <?= date('H:i', strtotime($jadwal['jam_mulai'])) ?> - 
                                                    <?= date('H:i', strtotime($jadwal['jam_selesai'])) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="id_mapel">Mata Pelajaran</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <select class="form-select" id="status" name="status" required onchange="toggleAlasan()">
                                            <option value="">Pilih Status</option>
                                            <option value="hadir">Hadir</option>
                                            <option value="izin">Izin</option>
                                            <option value="sakit">Sakit</option>
                                            <option value="alpa">Alpa</option>
                                        </select>
                                        <label for="status">Status Kehadiran</label>
                                    </div>
                                </div>
                            </div>

                            <div class="row" id="alasanSection" style="display: none;">
                                <div class="col-md-12">
                                    <div class="form-floating mb-3">
                                        <textarea class="form-control" id="alasan" name="alasan" style="height: 100px"></textarea>
                                        <label for="alasan">Alasan (jika izin/sakit)</label>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <input type="text" class="form-control" id="lokasi" name="lokasi" placeholder="Menunggu lokasi" readonly required>
                                        <label for="lokasi">Lokasi (otomatis)</label>
                                    </div>
                                    <div id="mapBox" class="ratio ratio-16x9 mb-2" style="display:none;">
                                        <iframe id="mapFrame" style="border:0;" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                                    </div>
                                    <div id="locInfo" class="text-muted"></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="bukti" class="form-label">Upload Bukti (jika hadir/izin/sakit)</label>
                                        <input type="file" class="form-control" id="bukti" name="bukti" accept="image/*,.pdf">
                                        <div class="form-text">Format: JPG, PNG, PDF (max 2MB)</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="bukti_lokasi" class="form-label">Bukti Lokasi (foto/screenshot)</label>
                                        <input type="file" class="form-control" id="bukti_lokasi" name="bukti_lokasi" accept="image/*" capture="environment">
                                        <div class="form-text">Format: JPG/PNG. Disarankan foto lokasi langsung.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-send"></i> Kirim Absensi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Absensi -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Riwayat Absensi</h5>
                        <a href="riwayat_absensi.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <?php if (count($riwayat_absensi) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jam</th>
                                            <th>Mata Pelajaran</th>
                                            <th>Status</th>
                                            <th>Verifikasi</th>
                                            <th>Catatan</th>
                                            <th>Bukti Lokasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($riwayat_absensi as $absen): ?>
                                            <tr>
                                                <td><?= date('d/m/Y', strtotime($absen['tanggal'])) ?></td>
                                                <td><?= date('H:i', strtotime($absen['jam'])) ?></td>
                                                <td><?= htmlspecialchars($absen['nama_mapel']) ?></td>
                                                <td>
                                                    <span class="status-badge status-<?= $absen['status'] ?>">
                                                        <?= ucfirst($absen['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?= $absen['verifikasi_guru'] ?>">
                                                        <?= ucfirst($absen['verifikasi_guru']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($absen['catatan_guru'] ?? '-') ?></td>
                                                <td>
                                                    <?php if (!empty($absen['bukti_lokasi'])): ?>
                                                        <a href="<?= '../uploads/bukti_lokasi/' . htmlspecialchars($absen['bukti_lokasi']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Lihat</a>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">Belum ada riwayat absensi.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleAlasan() {
            const status = document.getElementById('status').value;
            const alasanSection = document.getElementById('alasanSection');
            
            if (status === 'izin' || status === 'sakit') {
                alasanSection.style.display = 'block';
                document.getElementById('alasan').required = true;
            } else {
                alasanSection.style.display = 'none';
                document.getElementById('alasan').required = false;
                document.getElementById('alasan').value = '';
            }
        }

        // Update waktu real-time
        function updateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: false 
            };
            document.querySelector('.text-muted').textContent = now.toLocaleDateString('id-ID', options);
        }
        
        setInterval(updateTime, 1000);
        
        document.getElementById('formAbsensi').addEventListener('submit', function(e) {
            const status = document.getElementById('status').value;
            const alasan = document.getElementById('alasan').value;
            
            if ((status === 'izin' || status === 'sakit') && alasan.trim() === '') {
                e.preventDefault();
                alert('Alasan wajib diisi untuk status izin atau sakit!');
            }
        });

        (function(){
            const submitBtn = document.querySelector('#formAbsensi button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            const opts = { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 };
            const lokasiInput = document.getElementById('lokasi');
            const mapBox = document.getElementById('mapBox');
            const mapFrame = document.getElementById('mapFrame');
            const locInfo = document.getElementById('locInfo');
            function ok(pos){
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                const acc = Math.round(pos.coords.accuracy || 0);
                if (lokasiInput) lokasiInput.value = lat + ',' + lng + ' (' + acc + 'm)';
                const src = 'https://www.google.com/maps?q=' + lat + ',' + lng + '&z=16&output=embed';
                if (mapFrame) mapFrame.src = src;
                if (mapBox) mapBox.style.display = 'block';
                if (locInfo) locInfo.textContent = 'Akurasi ' + acc + ' m';
                if (submitBtn) submitBtn.disabled = false;
            }
            function fail(){
                if (locInfo) locInfo.textContent = 'Lokasi tidak tersedia';
                if (submitBtn) submitBtn.disabled = true;
            }
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(ok, fail, opts);
            } else {
                fail();
            }
        })();
    </script>
</body>
</html>
