<?php
session_start();
require_once '../php/dashboard_functions.php';
require_once '../php/kelas_functions.php';

// Check login and get database connection
$user_id = checkAdminLogin();
$conn = getDatabaseConnection();
$kelasHandler = new KelasHandler($conn);

// Handle delete action
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($kelasHandler->hapusKelas($id)) {
        $_SESSION['success_message'] = 'Data kelas berhasil dihapus';
    } else {
        $_SESSION['error_message'] = 'Gagal menghapus data kelas';
    }
    header('Location: data_kelas.php');
    exit();
}

// Get all classes
$daftarKelas = $kelasHandler->getAllKelas();

// Set page title
$page_title = "Data Kelas";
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
        .table-container {
            overflow-x: auto;
            margin-top: 1.5rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e1e4e8;
        }
        th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        tr:hover {
            background-color: #f8f9fa;
        }
        .no-data {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        .btn {
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-edit {
            background-color: #3498db;
            color: white;
        }
        .btn-edit:hover {
            background-color: #2980b9;
        }
        .btn-delete {
            background-color: #e74c3c;
            color: white;
        }
        .btn-delete:hover {
            background-color: #c0392b;
        }
        .btn-tambah {
            background-color: #2ecc71;
            color: white;
            margin-bottom: 1.5rem;
        }
        .btn-tambah:hover {
            background-color: #27ae60;
        }
        .card {
            padding: 1.5rem;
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
                <h1>Data Kelas</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success">
                        <?php 
                        echo htmlspecialchars($_SESSION['success_message']); 
                        unset($_SESSION['success_message']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger">
                        <?php 
                        echo htmlspecialchars($_SESSION['error_message']); 
                        unset($_SESSION['error_message']);
                        ?>
                    </div>
                <?php endif; ?>

                <div class="card-header">
                    <a href="tambah_data.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Kelas
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kelas</th>
                                <th>Wali Kelas</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftarKelas)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">Tidak ada data kelas</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; ?>
                                <?php foreach ($daftarKelas as $kelas): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
                                        <td>
                                            <?php 
                                            echo $kelas['nama_wali'] 
                                                ? htmlspecialchars($kelas['nama_wali']) 
                                                : '<span class="text-muted">Belum ada wali kelas</span>'; 
                                            ?>
                                        </td>
                                        <td class="action-buttons">
                                            <a href="edit_kelas.php?id=<?php echo $kelas['id_kelas']; ?>" 
                                               class="btn btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="data_kelas.php?hapus=<?php echo $kelas['id_kelas']; ?>" 
                                               class="btn btn-danger" 
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus kelas ini?')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>