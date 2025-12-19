<?php
session_start();
require_once '../php/dashboard_functions.php';
require_once '../php/kelas_functions.php';

// Check login and get database connection
$user_id = checkAdminLogin();
$conn = getDatabaseConnection();
$kelasHandler = new KelasHandler($conn);

// Get class ID from URL
$id_kelas = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get class data
$kelas = $kelasHandler->getKelasById($id_kelas);
if (!$kelas) {
    $_SESSION['error_message'] = 'Data kelas tidak ditemukan';
    header('Location: data_kelas.php');
    exit();
}

// Get list of teachers for homeroom selection
$daftarGuru = $kelasHandler->getDaftarGuru();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kelas = trim($_POST['nama_kelas'] ?? '');
    $id_wali = !empty($_POST['id_wali']) ? (int)$_POST['id_wali'] : null;
    
    if (empty($nama_kelas)) {
        $error = 'Nama kelas tidak boleh kosong';
    } else {
        if ($kelasHandler->updateKelas($id_kelas, $nama_kelas, $id_wali)) {
            $_SESSION['success_message'] = 'Data kelas berhasil diperbarui';
            header('Location: data_kelas.php');
            exit();
        } else {
            $error = 'Gagal memperbarui data kelas';
        }
    }
}

// Set page title
$page_title = "Edit Data Kelas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Sistem Absensi Sekolah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            margin-right: 0.5rem;
        }
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 4px;
        }
        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .required:after {
            content: " *";
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Edit Data Kelas</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="form-container">
                    <form method="POST" action="">
                        <input type="hidden" name="id_kelas" value="<?php echo $kelas['id_kelas']; ?>">
                        
                        <div class="form-group">
                            <label for="nama_kelas" class="required">Nama Kelas</label>
                            <input type="text" class="form-control" id="nama_kelas" name="nama_kelas" 
                                   value="<?php echo htmlspecialchars($kelas['nama_kelas']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="id_wali">Wali Kelas</label>
                            <select class="form-control" id="id_wali" name="id_wali">
                                <option value="">-- Pilih Wali Kelas --</option>
                                <?php foreach ($daftarGuru as $guru): ?>
                                    <option value="<?php echo $guru['id_guru']; ?>" 
                                        <?php echo ($kelas['id_wali'] == $guru['id_guru']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($guru['nama_guru']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                            <a href="data_kelas.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>