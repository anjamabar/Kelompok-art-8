<?php
session_start();
require_once '../php/dashboard_functions.php';
require_once '../php/mapel_functions.php';

// Check login and get database connection
$user_id = checkAdminLogin();
$conn = getDatabaseConnection();
$mapelHandler = new MapelHandler($conn);

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: data_mapel.php");
    exit();
}

$id_mapel = (int)$_GET['id'];
$mapel = $mapelHandler->getMapelById($id_mapel);

if (!$mapel) {
    $_SESSION['error'] = "Data mata pelajaran tidak ditemukan";
    header("Location: data_mapel.php");
    exit();
}

$daftarGuru = $mapelHandler->getDaftarGuru();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_mapel = trim($_POST['nama_mapel'] ?? '');
    $id_guru = isset($_POST['id_guru']) && $_POST['id_guru'] !== '' ? (int)$_POST['id_guru'] : null;

    if ($nama_mapel === '') {
        $error = 'Nama mata pelajaran tidak boleh kosong';
    } else {
        if ($mapelHandler->updateMapel($id_mapel, $nama_mapel, $id_guru)) {
            $_SESSION['success'] = 'Data mata pelajaran berhasil diperbarui';
            header('Location: data_mapel.php');
            exit();
        }
        $error = 'Gagal memperbarui data mata pelajaran';
    }

    // Keep form values when error occurs
    $mapel['nama_mapel'] = $nama_mapel;
    $mapel['id_guru'] = $id_guru;
}

// Set page title
$page_title = "Edit Mata Pelajaran";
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
        .form-wrapper {
            max-width: 600px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: inline-flex;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #2c3e50;
        }
        .required::after {
            content: " *";
            color: #e74c3c;
        }
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #dfe6ed;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 2px rgba(52,152,219,0.15);
        }
        .form-text {
            display: block;
            margin-top: 0.35rem;
            font-size: 0.85rem;
            color: #6c757d;
        }
        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.6rem 1.2rem;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-primary {
            background-color: #3498db;
            color: #fff;
        }
        .btn-primary:hover {
            background-color: #2980b9;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: #fff;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
        }
        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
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
                <h1><?php echo $page_title; ?></h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="form-wrapper">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="nama_mapel" class="required">Nama Mata Pelajaran</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="nama_mapel" 
                                name="nama_mapel" 
                                value="<?php echo htmlspecialchars($mapel['nama_mapel']); ?>" 
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="id_guru">Guru Pengampu</label>
                            <select class="form-control" id="id_guru" name="id_guru">
                                <option value="">-- Pilih Guru --</option>
                                <?php foreach ($daftarGuru as $guru): ?>
                                    <option value="<?php echo $guru['id_guru']; ?>"
                                        <?php echo ((int)$guru['id_guru'] === (int)($mapel['id_guru'] ?? 0)) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($guru['nama_guru']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text">Biarkan kosong jika belum ada guru pengampu</small>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                            <a href="data_mapel.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
