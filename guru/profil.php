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

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $id_guru = $_POST['id_guru'];
    $nama_guru = $_POST['nama_guru'];
    $nip = $_POST['nip'];
    $email = $_POST['email'];
    $no_hp = $_POST['no_hp'];
    $alamat = $_POST['alamat'];
    $tempat_lahir = $_POST['tempat_lahir'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $agama = $_POST['agama'];
    $kewarganegaraan = $_POST['kewarganegaraan'];
    $pendidikan_terakhir = $_POST['pendidikan_terakhir'];
    $tahun_mulai_kerja = $_POST['tahun_mulai_kerja'];
    $status_kepegawaian = $_POST['status_kepegawaian'];
    
    // Handle file upload for profile photo
    $foto_profil = $_POST['current_foto'];
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === 0) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $file_info = pathinfo($_FILES['foto_profil']['name']);
        $file_extension = strtolower($file_info['extension']);
        
        if (in_array($file_extension, $allowed_types)) {
            $upload_dir = '../uploads/foto_profil/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $new_filename = 'guru_' . $id_guru . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $upload_path)) {
                $foto_profil = $new_filename;
            }
        }
    }
    
    // Update database
    $update_query = "UPDATE guru SET 
        nama_guru = ?, nip = ?, foto_profil = ?, email = ?, no_hp = ?, alamat = ?,
        tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, agama = ?, kewarganegaraan = ?,
        pendidikan_terakhir = ?, tahun_mulai_kerja = ?, status_kepegawaian = ?
        WHERE id_guru = ?";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ssssssssssssssi", 
        $nama_guru, $nip, $foto_profil, $email, $no_hp, $alamat,
        $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $agama, $kewarganegaraan,
        $pendidikan_terakhir, $tahun_mulai_kerja, $status_kepegawaian, $id_guru
    );
    
    if ($stmt->execute()) {
        $success_message = "Profil berhasil diperbarui!";
        // Update session name
        $_SESSION['nama'] = $nama_guru;
    } else {
        $error_message = "Gagal memperbarui profil: " . $conn->error;
    }
}

// Ambil data guru
$query = "SELECT g.*, k.nama_kelas FROM guru g 
          LEFT JOIN kelas k ON g.id_guru = k.id_wali 
          WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

$edit_mode = isset($_GET['edit']) && $_GET['edit'] === 'true';
$page_title = "Profil Guru";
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
        
        /* Profile specific styles */
        .profile-header {
            display: flex;
            gap: 2rem;
            align-items: flex-start;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-hover));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .profile-info h4 {
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .profile-info .badge {
            background: var(--primary);
            color: white;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: var(--text-muted);
            font-weight: 600;
        }
        
        .info-value {
            color: var(--text-light);
        }
        
        /* Development notice styling */
        .development-notice {
            background: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            color: var(--text-light);
        }
        
        .development-notice i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .development-notice h4 {
            color: var(--text-light);
            margin-bottom: 1rem;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
            text-align: left;
        }
        
        .feature-column h6 {
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .feature-column ul {
            list-style: none;
            padding: 0;
        }
        
        .feature-column li {
            padding: 0.5rem 0;
            color: var(--text-muted);
        }
        
        .feature-column i {
            color: var(--success);
            margin-right: 0.5rem;
        }
        
        .alert-info {
            background: rgba(52, 152, 219, 0.1);
            border: 1px solid var(--primary);
            border-radius: 4px;
            padding: 1rem;
            margin-top: 1.5rem;
            color: var(--text-light);
        }
        
        .alert-info i {
            color: var(--primary);
            margin-right: 0.5rem;
        }
        
        /* Edit Form Styles */
        .edit-form {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-light);
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background: var(--bg-input);
            color: var(--text-light);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(var(--primary), 0.2);
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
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
            background: var(--bg-hover);
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .profile-photo-upload {
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .profile-photo-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            object-fit: cover;
            border: 3px solid var(--primary);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: rgba(39, 174, 96, 0.1);
            border: 1px solid #27ae60;
            color: #27ae60;
        }
        
        .alert-danger {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid #e74c3c;
            color: #e74c3c;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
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
                <h1>Profil Guru</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['nama'] ?? 'Guru'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama'] ?? 'G', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Alerts -->
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Profile Card -->
            <?php if ($edit_mode): ?>
                <!-- Edit Profile Form -->
                <div class="edit-form">
                    <h3><i class="fas fa-user-edit me-2"></i>Edit Profil Guru</h3>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id_guru" value="<?php echo $guru['id_guru']; ?>">
                        <input type="hidden" name="current_foto" value="<?php echo htmlspecialchars($guru['foto_profil'] ?? ''); ?>">
                        
                        <!-- Profile Photo -->
                        <div class="profile-photo-upload">
                            <div class="profile-photo-preview">
                                <?php if (!empty($guru['foto_profil'])): ?>
                                    <img src="../uploads/foto_profil/<?php echo htmlspecialchars($guru['foto_profil']); ?>" alt="Profile Photo" class="profile-photo-preview">
                                <?php else: ?>
                                    <div class="profile-avatar" style="margin: 0 auto;">
                                        <?php echo strtoupper(substr($guru['nama_guru'] ?? 'G', 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label for="foto_profil">Foto Profil</label>
                                <input type="file" name="foto_profil" id="foto_profil" class="form-control" accept="image/*">
                                <small style="color: var(--text-muted);">Format: JPG, PNG, GIF (Max 2MB)</small>
                            </div>
                        </div>
                        
                        <!-- Basic Information -->
                        <h5><i class="fas fa-user me-2"></i>Informasi Dasar</h5>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_guru">Nama Lengkap *</label>
                                <input type="text" name="nama_guru" id="nama_guru" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['nama_guru'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="nip">NIP *</label>
                                <input type="text" name="nip" id="nip" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['nip'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tempat_lahir">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" id="tempat_lahir" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['tempat_lahir'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="tanggal_lahir">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['tanggal_lahir'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="jenis_kelamin">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="jenis_kelamin" class="form-control">
                                    <option value="">Pilih</option>
                                    <option value="L" <?php echo ($guru['jenis_kelamin'] ?? '') === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="P" <?php echo ($guru['jenis_kelamin'] ?? '') === 'P' ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="agama">Agama</label>
                                <input type="text" name="agama" id="agama" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['agama'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <!-- Contact Information -->
                        <h5><i class="fas fa-envelope me-2"></i>Informasi Kontak</h5>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['email'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="no_hp">No. HP</label>
                                <input type="text" name="no_hp" id="no_hp" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['no_hp'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="alamat">Alamat Lengkap</label>
                            <textarea name="alamat" id="alamat" class="form-control" rows="3"><?php echo htmlspecialchars($guru['alamat'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- Employment Information -->
                        <h5><i class="fas fa-briefcase me-2"></i>Informasi Kepegawaian</h5>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="pendidikan_terakhir">Pendidikan Terakhir</label>
                                <input type="text" name="pendidikan_terakhir" id="pendidikan_terakhir" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['pendidikan_terakhir'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="tahun_mulai_kerja">Tahun Mulai Kerja</label>
                                <input type="number" name="tahun_mulai_kerja" id="tahun_mulai_kerja" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['tahun_mulai_kerja'] ?? ''); ?>" 
                                       min="1900" max="<?php echo date('Y'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status_kepegawaian">Status Kepegawaian</label>
                                <select name="status_kepegawaian" id="status_kepegawaian" class="form-control">
                                    <option value="">Pilih</option>
                                    <option value="PNS" <?php echo ($guru['status_kepegawaian'] ?? '') === 'PNS' ? 'selected' : ''; ?>>PNS</option>
                                    <option value="GTY" <?php echo ($guru['status_kepegawaian'] ?? '') === 'GTY' ? 'selected' : ''; ?>>Guru Tetap Yayasan</option>
                                    <option value="PTY" <?php echo ($guru['status_kepegawaian'] ?? '') === 'PTY' ? 'selected' : ''; ?>>Pegawai Tetap Yayasan</option>
                                    <option value="Honor" <?php echo ($guru['status_kepegawaian'] ?? '') === 'Honor' ? 'selected' : ''; ?>>Guru Honor</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="kewarganegaraan">Kewarganegaraan</label>
                                <input type="text" name="kewarganegaraan" id="kewarganegaraan" class="form-control" 
                                       value="<?php echo htmlspecialchars($guru['kewarganegaraan'] ?? 'WNI'); ?>">
                            </div>
                        </div>
                        
                        <!-- Form Buttons -->
                        <div class="btn-group">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Simpan Perubahan
                            </button>
                            <a href="profil.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- View Profile Mode -->
                <div class="card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?php if (!empty($guru['foto_profil'])): ?>
                                <img src="../uploads/foto_profil/<?php echo htmlspecialchars($guru['foto_profil']); ?>" 
                                     alt="Profile Photo" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($guru['nama_guru'] ?? 'G', 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="profile-info">
                            <h4><?php echo htmlspecialchars($guru['nama_guru'] ?? 'Guru'); ?></h4>
                            <p style="color: var(--text-muted); margin-bottom: 0.5rem;">NIP: <?php echo htmlspecialchars($guru['nip'] ?? '-'); ?></p>
                            <div class="badge">Guru</div>
                        </div>
                        <div style="margin-left: auto;">
                            <a href="profil.php?edit=true" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Edit Profil
                            </a>
                        </div>
                    </div>

                    <div class="info-grid">
                        <div>
                            <h6 style="color: var(--text-light); margin-bottom: 1rem;"><i class="fas fa-user-circle me-2"></i>Informasi Dasar</h6>
                            <div class="info-item">
                                <span class="info-label">Nama Lengkap</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['nama_guru'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">NIP</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['nip'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Tempat Lahir</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['tempat_lahir'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Tanggal Lahir</span>
                                <span class="info-value"><?php echo !empty($guru['tanggal_lahir']) ? date('d M Y', strtotime($guru['tanggal_lahir'])) : '-'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Jenis Kelamin</span>
                                <span class="info-value"><?php echo !empty($guru['jenis_kelamin']) ? ($guru['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan') : '-'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Agama</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['agama'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Wali Kelas</span>
                                <span class="info-value"><?php echo !empty($guru['nama_kelas']) ? htmlspecialchars($guru['nama_kelas']) : 'Tidak menjadi wali kelas'; ?></span>
                            </div>
                        </div>
                        <div>
                            <h6 style="color: var(--text-light); margin-bottom: 1rem;"><i class="fas fa-envelope me-2"></i>Informasi Kontak</h6>
                            <div class="info-item">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['email'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">No. HP</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['no_hp'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Alamat</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['alamat'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Kewarganegaraan</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['kewarganegaraan'] ?? '-'); ?></span>
                            </div>
                        </div>
                        <div>
                            <h6 style="color: var(--text-light); margin-bottom: 1rem;"><i class="fas fa-briefcase me-2"></i>Informasi Kepegawaian</h6>
                            <div class="info-item">
                                <span class="info-label">Pendidikan Terakhir</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['pendidikan_terakhir'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Tahun Mulai Kerja</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['tahun_mulai_kerja'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Status Kepegawaian</span>
                                <span class="info-value"><?php echo htmlspecialchars($guru['status_kepegawaian'] ?? '-'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation and file upload preview
        document.addEventListener('DOMContentLoaded', function() {
            const fotoInput = document.getElementById('foto_profil');
            const previewContainer = document.querySelector('.profile-photo-preview');
            
            // File upload preview
            if (fotoInput) {
                fotoInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        // Check file size (2MB max)
                        if (file.size > 2 * 1024 * 1024) {
                            alert('File terlalu besar. Maksimal 2MB.');
                            e.target.value = '';
                            return;
                        }
                        
                        // Check file type
                        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                        if (!allowedTypes.includes(file.type)) {
                            alert('Format file tidak diizinkan. Gunakan JPG, PNG, atau GIF.');
                            e.target.value = '';
                            return;
                        }
                        
                        // Show preview
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            previewContainer.innerHTML = `<img src="${e.target.result}" alt="Preview" class="profile-photo-preview">`;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
            
            // Form validation
            const form = document.querySelector('form[method="POST"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    let isValid = true;
                    const requiredFields = form.querySelectorAll('[required]');
                    
                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            isValid = false;
                            field.style.borderColor = '#e74c3c';
                            
                            // Remove error class on focus
                            field.addEventListener('focus', function() {
                                field.style.borderColor = '';
                            });
                        }
                    });
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert('Mohon lengkapi semua field yang wajib diisi.');
                        return false;
                    }
                    
                    // Confirm before submit
                    if (!confirm('Apakah Anda yakin ingin menyimpan perubahan profil?')) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
            
            // Email validation
            const emailField = document.getElementById('email');
            if (emailField) {
                emailField.addEventListener('blur', function() {
                    const email = this.value.trim();
                    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                        this.style.borderColor = '#e74c3c';
                        alert('Format email tidak valid.');
                    } else {
                        this.style.borderColor = '';
                    }
                });
            }
            
            // Phone number validation
            const phoneField = document.getElementById('no_hp');
            if (phoneField) {
                phoneField.addEventListener('input', function() {
                    // Only allow numbers, +, -, and spaces
                    this.value = this.value.replace(/[^0-9+\-\s]/g, '');
                });
            }
            
            // Year validation
            const yearField = document.getElementById('tahun_mulai_kerja');
            if (yearField) {
                yearField.addEventListener('blur', function() {
                    const year = parseInt(this.value);
                    const currentYear = new Date().getFullYear();
                    if (year < 1900 || year > currentYear) {
                        this.style.borderColor = '#e74c3c';
                        alert(`Tahun harus antara 1900 dan ${currentYear}`);
                    } else {
                        this.style.borderColor = '';
                    }
                });
            }
        });
    </script>
</body>
</html>