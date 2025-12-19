<?php
session_start();
require_once '../php/dashboard_functions.php';
require_once '../php/guru_functions.php';

// Check login and get database connection
$user_id = checkAdminLogin();
$conn = getDatabaseConnection();
$guruHandler = new GuruHandler($conn);

// Initialize variables
$errors = [];
$success = '';

// Get teacher ID from URL
$id_guru = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id_guru) {
    $_SESSION['error_message'] = 'ID guru tidak valid';
    header('Location: data_guru.php');
    exit();
}

// Load teacher data
$guru = $guruHandler->getGuru($id_guru);

if (!$guru) {
    $_SESSION['error_message'] = 'Data guru tidak ditemukan';
    header('Location: data_guru.php');
    exit();
}

// Set form data from database
$formData = [
    'id_guru' => $guru['id_guru'],
    'id_user' => $guru['id_user'],
    'nama_guru' => $guru['nama_guru'],
    'alamat' => $guru['alamat'],
    'no_hp' => $guru['no_hp'],
    'username' => $guru['username']
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $formData['nama_guru'] = trim($_POST['nama_guru'] ?? '');
    $formData['alamat'] = trim($_POST['alamat'] ?? '');
    $formData['no_hp'] = trim($_POST['no_hp'] ?? '');
    $new_username = trim($_POST['username'] ?? '');
    $new_password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validate inputs
    if (empty($formData['nama_guru'])) {
        $errors[] = 'Nama guru harus diisi';
    }
    
    if (empty($new_username)) {
        $errors[] = 'Username harus diisi';
    } elseif ($new_username !== $formData['username'] && $guruHandler->isUsernameExists($new_username, $formData['id_user'])) {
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
            'nama_guru' => $formData['nama_guru'],
            'nip' => $formData['nip'],
            'alamat' => $formData['alamat'],
            'no_hp' => $formData['no_hp'],
            'username' => $new_username,
            'password' => $new_password
        ];

        if ($guruHandler->updateGuru($formData['id_guru'], $updateData)) {
            $_SESSION['success_message'] = 'Data guru berhasil diperbarui';
            header('Location: data_guru.php');
            exit();
        } else {
            $errors[] = 'Terjadi kesalahan saat memperbarui data';
        }
    }
}

// Set page title
$page_title = "Edit Data Guru";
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
        
        .required::after {
            content: ' *';
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <?php include '../includes/sidebar_guru.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Edit Data Guru</h1>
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

                    <form method="POST" action="">
                        <input type="hidden" name="id_guru" value="<?php echo $formData['id_guru']; ?>">
                        
                        <div class="form-group">
                            <label for="nama_guru" class="required">Nama Lengkap</label>
                            <input type="text" id="nama_guru" name="nama_guru" class="form-control" 
                                   value="<?php echo htmlspecialchars($formData['nama_guru']); ?>" required>
                        </div>

                       

                        <div class="form-group">
                            <label for="alamat">Alamat</label>
                            <textarea id="alamat" name="alamat" class="form-control" rows="3"><?php echo htmlspecialchars($formData['alamat']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="no_hp">No. HP</label>
                            <input type="text" id="no_hp" name="no_hp" class="form-control" 
                                   value="<?php echo htmlspecialchars($formData['no_hp']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="username" class="required">Username</label>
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
                            <a href="data_guru.php" class="btn btn-secondary">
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
        document.getElementById('nama_guru').addEventListener('blur', function() {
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
