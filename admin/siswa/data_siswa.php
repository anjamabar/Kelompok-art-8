<?php
session_start();
require_once '../php/dashboard_functions.php';
require_once '../php/siswa_functions.php';

// Check login and get database connection
$user_id = checkAdminLogin();
$conn = getDatabaseConnection();
$siswaHandler = new SiswaHandler($conn);

// Handle delete action
if (isset($_GET['hapus'])) {
    $id_siswa = (int)$_GET['hapus'];
    if ($siswaHandler->hapusSiswa($id_siswa)) {
        $_SESSION['success_message'] = 'Data siswa berhasil dihapus';
    } else {
        $_SESSION['error_message'] = 'Gagal menghapus data siswa';
    }
    header('Location: data_siswa.php');
    exit();
}

// Get all student data
$siswa = $siswaHandler->getSiswa();

// Count total students
$total_siswa = count($siswa);

// Set page title
$page_title = "Data Siswa";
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
                <h1>Data Siswa</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Summary Card -->
            <div class="card" style="margin-bottom: 1.5rem;">
                <h3>Total Siswa</h3>
                <p>Jumlah siswa terdaftar</p>
                <div class="number" style="font-size: 2rem; font-weight: bold; margin: 0.5rem 0 1rem 0; color: #2c3e50;">
                    <?php echo number_format($total_siswa); ?>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <a href="tambah_siswa.php" class="btn btn-tambah">
                        <i class="fas fa-plus"></i> Tambah Siswa Baru
                    </a>
                    <div class="search-container" style="display: flex; gap: 0.5rem;">
                        <div class="search-box" style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6c757d;"></i>
                            <input type="text" id="searchInput" placeholder="Cari siswa..." style="padding: 0.5rem 1rem 0.5rem 2.5rem; border: 1px solid #ddd; border-radius: 4px; width: 250px; font-size: 0.9rem;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="card">
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success" style="margin-bottom: 1.5rem;">
                        <?php 
                            echo htmlspecialchars($_SESSION['success_message']); 
                            unset($_SESSION['success_message']);
                        ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger" style="margin-bottom: 1.5rem;">
                        <?php 
                            echo htmlspecialchars($_SESSION['error_message']); 
                            unset($_SESSION['error_message']);
                        ?>
                    </div>
                <?php endif; ?>
                <h3 style="margin-bottom: 1.5rem;">Daftar Seluruh Siswa</h3>
                <div class="table-container">
                    <?php if (!empty($siswa)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>Alamat</th>
                                    <th>No. HP Ortu</th>
                                    <th>Username</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($siswa as $row): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_siswa']); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_kelas'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['alamat'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['no_hp_ortu'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($row['username'] ?? '-'); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="edit_siswa.php?id=<?php echo $row['id_siswa']; ?>" class="btn btn-edit" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="data_siswa.php?hapus=<?php echo $row['id_siswa']; ?>" 
                                                   class="btn btn-delete"
                                                   title="Hapus"
                                                   onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-data">
                            <p>Tidak ada data siswa yang tersedia.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const tableRows = document.querySelectorAll('table tbody tr');
            
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                
                tableRows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
            
            // Confirmation for delete action
            // Delete confirmation
            document.querySelectorAll('.btn-delete').forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                        e.preventDefault();
                    }
                });
            });

            // Add active class to current nav item
            const currentPage = window.location.pathname.split('/').pop() || 'dashboard.php';
            document.querySelectorAll('.sidebar-menu a').forEach(link => {
                if (link.getAttribute('href') === currentPage) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>
