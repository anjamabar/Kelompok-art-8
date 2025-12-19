<?php
session_start();
require_once '../php/dashboard_functions.php';
require_once '../php/siswa_functions.php';

// Check login and get database connection
$user_id = checkAdminLogin();
$conn = getDatabaseConnection();
$siswaHandler = new SiswaHandler($conn);

// Get all classes for dropdown
$kelas = $siswaHandler->getDaftarKelas();

// Initialize variables
$errors = [];
$success = '';
$formData = [
    'id_siswa' => '',
    'nama_siswa' => '',
    'id_kelas' => '',
    'alamat' => '',
    'no_hp_ortu' => '',
    'username' => ''
];

// Get student ID from URL
$id_siswa = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id_siswa) {
    $_SESSION['error_message'] = 'ID siswa tidak valid';
    header('Location: data_siswa.php');
    exit();
}

// Load student data
$siswa = $siswaHandler->getSiswa($id_siswa);

if (!$siswa) {
    $_SESSION['error_message'] = 'Data siswa tidak ditemukan';
    header('Location: data_siswa.php');
    exit();
}

// Set form data from database
$formData = [
    'id_siswa' => $siswa['id_siswa'],
    'id_user' => $siswa['id_user'],
    'nama_siswa' => $siswa['nama_siswa'],
    'id_kelas' => $siswa['id_kelas'],
    'alamat' => $siswa['alamat'],
    'no_hp_ortu' => $siswa['no_hp_ortu'],
    'username' => $siswa['username']
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $formData['nama_siswa'] = trim($_POST['nama_siswa'] ?? '');
    $formData['id_kelas'] = (int)($_POST['id_kelas'] ?? 0);
    $formData['alamat'] = trim($_POST['alamat'] ?? '');
    $formData['no_hp_ortu'] = trim($_POST['no_hp_ortu'] ?? '');
    $new_username = trim($_POST['username'] ?? '');
    $new_password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validate inputs
    if (empty($formData['nama_siswa'])) {
        $errors[] = 'Nama siswa harus diisi';
    }
    
    if (empty($formData['id_kelas'])) {
        $errors[] = 'Kelas harus dipilih';
    }
    
    if (empty($new_username)) {
        $errors[] = 'Username harus diisi';
    } elseif ($new_username !== $formData['username'] && $siswaHandler->isUsernameExists($new_username)) {
        $errors[] = 'Username sudah digunakan';
    }
    
    if (!empty($new_password)) {
        if (strlen($new_password) < 6) {
            $errors[] = 'Password minimal 6 karakter';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }
    }

    // If no errors, proceed with database update
    if (empty($errors)) {
        // Prepare data for update
        $updateData = [
            'id_siswa' => $formData['id_siswa'],
            'id_user' => $formData['id_user'],
            'nama_siswa' => $formData['nama_siswa'],
            'id_kelas' => $formData['id_kelas'],
            'alamat' => $formData['alamat'],
            'no_hp_ortu' => $formData['no_hp_ortu'],
            'username' => $new_username,
            'password' => $new_password
        ];

        if ($siswaHandler->updateSiswa($formData['id_siswa'], $updateData)) {
            $_SESSION['success_message'] = 'Data siswa berhasil diperbarui';
            header('Location: data_siswa.php');
            exit();
        } else {
            $errors[] = 'Terjadi kesalahan saat memperbarui data';
        }
    }
}

// Set page title
$page_title = "Edit Data Siswa";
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
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #2c3e50;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }
        
        .form-control:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            margin-right: 1rem;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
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
        
        .alert-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 2rem;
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
                <h1>Edit Data Siswa</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="form-container">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul style="margin: 0; padding-left: 1.2rem;">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success">
                            <?php 
                                echo htmlspecialchars($_SESSION['success_message']); 
                                unset($_SESSION['success_message']);
                            ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="id_siswa" value="<?php echo $formData['id_siswa']; ?>">
                        
                        <div class="form-group">
                            <label for="nama_siswa">Nama Lengkap <span style="color: #e74c3c;">*</span></label>
                            <input type="text" id="nama_siswa" name="nama_siswa" class="form-control" 
                                   value="<?php echo htmlspecialchars($formData['nama_siswa']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="id_kelas">Kelas <span style="color: #e74c3c;">*</span></label>
                            <select id="id_kelas" name="id_kelas" class="form-control" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelas as $k): ?>
                                    <option value="<?php echo $k['id_kelas']; ?>" 
                                        <?php echo ($formData['id_kelas'] == $k['id_kelas']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($k['nama_kelas']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="alamat">Alamat</label>
                            <textarea id="alamat" name="alamat" class="form-control" rows="3"><?php echo htmlspecialchars($formData['alamat']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="no_hp_ortu">No. HP Orang Tua</label>
                            <input type="text" id="no_hp_ortu" name="no_hp_ortu" class="form-control" 
                                   value="<?php echo htmlspecialchars($formData['no_hp_ortu']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="username">Username <span style="color: #e74c3c;">*</span></label>
                            <input type="text" id="username" name="username" class="form-control" 
                                   value="<?php echo htmlspecialchars($formData['username']); ?>" required>
                            <small class="text-muted">Gunakan huruf kecil dan tanpa spasi</small>
                        </div>

                        <div class="form-group">
                            <label for="password">Password Baru</label>
                            <input type="password" id="password" name="password" class="form-control">
                            <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Konfirmasi Password Baru</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                        </div>

                        <div class="form-actions">
                            <a href="data_siswa.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Generate username from name
        document.getElementById('nama_siswa').addEventListener('blur', function() {
            const nameInput = this.value.trim().toLowerCase();
            const usernameInput = document.getElementById('username');
            
            // Only generate username if username field is empty or hasn't been modified by the user
            if (nameInput && (!usernameInput.value || usernameInput.dataset.generated === 'true')) {
                // Convert name to lowercase and replace spaces with nothing
                const generatedUsername = nameInput.replace(/\s+/g, '');
                usernameInput.value = generatedUsername;
                usernameInput.dataset.generated = 'true';
            }
        });
        
        // Remove generated flag when user manually types in the username field
        document.getElementById('username').addEventListener('input', function() {
            this.dataset.generated = 'false';
        });
    </script>
</body>
</html>