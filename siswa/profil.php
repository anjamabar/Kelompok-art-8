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

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $id_siswa = $_POST['id_siswa'];
    $nama_siswa = $_POST['nama_siswa'];
    $nis = $_POST['nis'];
    $email = $_POST['email'];
    $no_hp = $_POST['no_hp'];
    $tempat_lahir = $_POST['tempat_lahir'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $alamat_lengkap = $_POST['alamat_lengkap'];
    $nama_ortu = $_POST['nama_ortu'];
    $agama = $_POST['agama'];
    $kewarganegaraan = $_POST['kewarganegaraan'];
    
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
            
            $new_filename = 'siswa_' . $id_siswa . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $upload_path)) {
                $foto_profil = $new_filename;
            }
        }
    }
    
    // Update database
    $update_query = "UPDATE siswa SET 
        nama_siswa = ?, nis = ?, foto_profil = ?, email = ?, no_hp = ?,
        tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, alamat_lengkap = ?,
        nama_ortu = ?, agama = ?, kewarganegaraan = ?
        WHERE id_siswa = ?";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ssssssssssssi", 
        $nama_siswa, $nis, $foto_profil, $email, $no_hp,
        $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $alamat_lengkap,
        $nama_ortu, $agama, $kewarganegaraan, $id_siswa
    );
    
    if ($stmt->execute()) {
        $success_message = "Profil berhasil diperbarui!";
        // Update session name
        $_SESSION['nama'] = $nama_siswa;
    } else {
        $error_message = "Gagal memperbarui profil: " . $conn->error;
    }
}

// Ambil data siswa
$query = "SELECT s.*, k.nama_kelas FROM siswa s 
          LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
          WHERE s.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

$edit_mode = isset($_GET['edit']) && $_GET['edit'] === 'true';
$page_title = "Profil Siswa";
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
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            margin: 0 auto 1rem;
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }
        .info-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #666;
            min-width: 120px;
        }
        .coming-soon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
        }
        .badge-coming-soon {
            background: #ffc107;
            color: #212529;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            border-radius: 10px;
        }
        
        /* Edit Form Styles */
        .edit-form {
            background: white;
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #495057;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ced4da;
            border-radius: 4px;
            background-color: white;
            color: #495057;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(39, 174, 96, 0.2);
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
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: #229954;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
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
            border: 3px solid var(--primary-color);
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
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3>Profil Siswa</h3>
                        <p class="text-muted mb-0">Informasi pribadi dan data akademik</p>
                    </div>
                    <div class="text-end">
                        <?php if ($edit_mode): ?>
                            <a href="profil.php" class="btn btn-secondary btn-sm">
                                <i class="bi bi-arrow-left"></i> Kembali ke Lihat Profil
                            </a>
                        <?php else: ?>
                            <a href="profil.php?edit=true" class="btn btn-primary btn-sm">
                                <i class="bi bi-pencil"></i> Edit Profil
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Alerts -->
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($edit_mode): ?>
                <!-- Edit Profile Form -->
                <div class="edit-form">
                    <h5 class="mb-4"><i class="bi bi-person-fill-gear me-2"></i>Edit Profil Siswa</h5>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id_siswa" value="<?php echo $siswa['id_siswa']; ?>">
                        <input type="hidden" name="current_foto" value="<?php echo htmlspecialchars($siswa['foto_profil'] ?? ''); ?>">
                        
                        <!-- Profile Photo -->
                        <div class="profile-photo-upload">
                            <div class="profile-photo-preview">
                                <?php if (!empty($siswa['foto_profil'])): ?>
                                    <img src="../uploads/foto_profil/<?php echo htmlspecialchars($siswa['foto_profil']); ?>" alt="Profile Photo" class="profile-photo-preview">
                                <?php else: ?>
                                    <div class="profile-avatar" style="margin: 0 auto;">
                                        <?php echo strtoupper(substr($siswa['nama_siswa'] ?? 'S', 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label for="foto_profil">Foto Profil</label>
                                <input type="file" name="foto_profil" id="foto_profil" class="form-control" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG, GIF (Max 2MB)</small>
                            </div>
                        </div>
                        
                        <!-- Basic Information -->
                        <h6 class="mb-3"><i class="bi bi-person me-2"></i>Informasi Dasar</h6>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_siswa">Nama Lengkap *</label>
                                <input type="text" name="nama_siswa" id="nama_siswa" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['nama_siswa'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="nis">NIS *</label>
                                <input type="text" name="nis" id="nis" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['nis'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tempat_lahir">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" id="tempat_lahir" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['tempat_lahir'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="tanggal_lahir">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['tanggal_lahir'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="jenis_kelamin">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="jenis_kelamin" class="form-control">
                                    <option value="">Pilih</option>
                                    <option value="L" <?php echo ($siswa['jenis_kelamin'] ?? '') === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="P" <?php echo ($siswa['jenis_kelamin'] ?? '') === 'P' ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="agama">Agama</label>
                                <input type="text" name="agama" id="agama" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['agama'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <!-- Contact Information -->
                        <h6 class="mb-3"><i class="bi bi-telephone me-2"></i>Informasi Kontak</h6>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['email'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="no_hp">No. HP</label>
                                <input type="text" name="no_hp" id="no_hp" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['no_hp'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="alamat_lengkap">Alamat Lengkap</label>
                            <textarea name="alamat_lengkap" id="alamat_lengkap" class="form-control" rows="3"><?php echo htmlspecialchars($siswa['alamat_lengkap'] ?? $siswa['alamat'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- Parent Information -->
                        <h6 class="mb-3"><i class="bi bi-people me-2"></i>Informasi Orang Tua</h6>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_ortu">Nama Orang Tua</label>
                                <input type="text" name="nama_ortu" id="nama_ortu" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['nama_ortu'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="kewarganegaraan">Kewarganegaraan</label>
                                <input type="text" name="kewarganegaraan" id="kewarganegaraan" class="form-control" 
                                       value="<?php echo htmlspecialchars($siswa['kewarganegaraan'] ?? 'WNI'); ?>">
                            </div>
                        </div>
                        
                        <!-- Form Buttons -->
                        <div class="btn-group">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Simpan Perubahan
                            </button>
                            <a href="profil.php" class="btn btn-secondary">
                                <i class="bi bi-x-lg me-2"></i>Batal
                            </a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- View Profile Mode -->
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <!-- Avatar Section -->
                            <div class="col-md-3 text-center">
                                <div class="profile-avatar">
                                    <?php if (!empty($siswa['foto_profil'])): ?>
                                        <img src="../uploads/foto_profil/<?php echo htmlspecialchars($siswa['foto_profil']); ?>" 
                                             alt="Profile Photo" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($siswa['nama_siswa'] ?? 'S', 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <h5><?php echo htmlspecialchars($siswa['nama_siswa'] ?? 'Siswa'); ?></h5>
                                <p class="text-muted">NIS: <?php echo htmlspecialchars($siswa['nis'] ?? '-'); ?></p>
                                <div class="badge bg-success">Aktif</div>
                            </div>

                            <!-- Basic Info Section -->
                            <div class="col-md-9">
                                <h6 class="mb-3"><i class="bi bi-person-circle me-2"></i>Informasi Dasar</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">Nama Lengkap</span>
                                                <span>: <?php echo htmlspecialchars($siswa['nama_siswa'] ?? '-'); ?></span>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">NIS</span>
                                                <span>: <?php echo htmlspecialchars($siswa['nis'] ?? '-'); ?></span>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">Kelas</span>
                                                <span>: <?php echo htmlspecialchars($siswa['nama_kelas'] ?? '-'); ?></span>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">Email</span>
                                                <span>: <?php echo htmlspecialchars($siswa['email'] ?? '-'); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">No. HP</span>
                                                <span>: <?php echo htmlspecialchars($siswa['no_hp'] ?? '-'); ?></span>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">Tempat Lahir</span>
                                                <span>: <?php echo htmlspecialchars($siswa['tempat_lahir'] ?? '-'); ?></span>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">Tanggal Lahir</span>
                                                <span>: <?php echo !empty($siswa['tanggal_lahir']) ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '-'; ?></span>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="d-flex">
                                                <span class="info-label">Jenis Kelamin</span>
                                                <span>: <?php echo !empty($siswa['jenis_kelamin']) ? ($siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan') : '-'; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Info Cards -->
                <div class="row">
                    <!-- Contact Info -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-telephone me-2"></i>Informasi Kontak</h6>
                            </div>
                            <div class="card-body">
                                <div class="info-item">
                                    <div class="d-flex">
                                        <span class="info-label">Alamat</span>
                                        <span>: <?php echo htmlspecialchars($siswa['alamat_lengkap'] ?? $siswa['alamat'] ?? '-'); ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="d-flex">
                                        <span class="info-label">No. HP Ortu</span>
                                        <span>: <?php echo htmlspecialchars($siswa['no_hp_ortu'] ?? '-'); ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="d-flex">
                                        <span class="info-label">Agama</span>
                                        <span>: <?php echo htmlspecialchars($siswa['agama'] ?? '-'); ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="d-flex">
                                        <span class="info-label">Kewarganegaraan</span>
                                        <span>: <?php echo htmlspecialchars($siswa['kewarganegaraan'] ?? '-'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Parent Info -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-people me-2"></i>Informasi Orang Tua</h6>
                            </div>
                            <div class="card-body">
                                <div class="info-item">
                                    <div class="d-flex">
                                        <span class="info-label">Nama Orang Tua</span>
                                        <span>: <?php echo htmlspecialchars($siswa['nama_ortu'] ?? '-'); ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="d-flex">
                                        <span class="info-label">No. HP Ortu</span>
                                        <span>: <?php echo htmlspecialchars($siswa['no_hp_ortu'] ?? '-'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation and file upload preview for siswa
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
                    
                    // Validate NIS format (numbers only)
                    const nisField = document.getElementById('nis');
                    if (nisField && !/^\d+$/.test(nisField.value.trim())) {
                        e.preventDefault();
                        alert('NIS harus berupa angka.');
                        nisField.focus();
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
            
            // NIS validation (numbers only)
            const nisField = document.getElementById('nis');
            if (nisField) {
                nisField.addEventListener('input', function() {
                    // Only allow numbers
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
            
            // Date validation (not future date)
            const dateField = document.getElementById('tanggal_lahir');
            if (dateField) {
                dateField.addEventListener('blur', function() {
                    const selectedDate = new Date(this.value);
                    const today = new Date();
                    if (selectedDate > today) {
                        this.style.borderColor = '#e74c3c';
                        alert('Tanggal lahir tidak boleh di masa depan.');
                        this.value = '';
                    } else {
                        this.style.borderColor = '';
                    }
                });
            }
        });
    </script>
</body>
</html>
