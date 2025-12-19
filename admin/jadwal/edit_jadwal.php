<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../config.php";

// Inisialisasi koneksi database
$koneksi = getDBConnection();

if (!isset($_GET["id"])) {
    header("Location: data_jadwal.php");
    exit();
}

$id_jadwal = $_GET["id"];
$error = "";
$success = "";

// Ambil data jadwal yang akan diedit
$query = mysqli_prepare(
    $koneksi,
    "
    SELECT j.*, k.nama_kelas, m.nama_mapel, g.nama_guru
    FROM jadwal j
    JOIN kelas k ON j.id_kelas = k.id_kelas
    JOIN mapel m ON j.id_mapel = m.id_mapel
    LEFT JOIN guru g ON m.id_guru = g.id_guru
    WHERE j.id_jadwal = ?
",
);
mysqli_stmt_bind_param($query, "i", $id_jadwal);
mysqli_stmt_execute($query);
$jadwal = mysqli_fetch_assoc(mysqli_stmt_get_result($query));

if (!$jadwal) {
    header("Location: data_jadwal.php");
    exit();
}

// Ambil data untuk dropdown
$kelas = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");
$mapel = mysqli_query($koneksi, "SELECT * FROM mapel ORDER BY nama_mapel");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_kelas = $_POST["id_kelas"];
    $id_mapel = $_POST["id_mapel"];
    $hari = $_POST["hari"];
    $jam_mulai = $_POST["jam_mulai"];
    $jam_selesai = $_POST["jam_selesai"];

    // Validasi jam
    if (strtotime($jam_selesai) <= strtotime($jam_mulai)) {
        $error = "Jam selesai harus lebih besar dari jam mulai";
    } else {
        // Cek konflik jadwal (kecuali dengan dirinya sendiri)
        $check = mysqli_prepare(
            $koneksi,
            "
            SELECT * FROM jadwal
            WHERE id_kelas = ? AND hari = ? AND id_jadwal != ?
            AND ((? < jam_selesai AND ? > jam_mulai))
        ",
        );
        mysqli_stmt_bind_param(
            $check,
            "isiss",
            $id_kelas,
            $hari,
            $id_jadwal,
            $jam_mulai,
            $jam_selesai,
        );
        mysqli_stmt_execute($check);
        $result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result) > 0) {
            $error = "Jadwal bertabrakan dengan jadwal lain";
        } else {
            $query = mysqli_prepare(
                $koneksi,
                "
                UPDATE jadwal
                SET id_kelas = ?, id_mapel = ?, hari = ?,
                    jam_mulai = ?, jam_selesai = ?
                WHERE id_jadwal = ?
            ",
            );
            mysqli_stmt_bind_param(
                $query,
                "iisssi",
                $id_kelas,
                $id_mapel,
                $hari,
                $jam_mulai,
                $jam_selesai,
                $id_jadwal,
            );

            if (mysqli_stmt_execute($query)) {
                $success = "Jadwal berhasil diperbarui";
                header("Location: data_jadwal.php");
                exit();
            } else {
                $error = "Gagal memperbarui jadwal: " . mysqli_error($koneksi);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jadwal - Sistem Absensi Sekolah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #2c3e50;
        }
        .form-control, .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        .row {
            display: flex;
            gap: 1rem;
        }
        .col-md-6 {
            flex: 1;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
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
        .info-box {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        .info-box h4 {
            margin: 0 0 0.5rem 0;
            color: #2c3e50;
        }
        .info-box p {
            margin: 0;
            color: #6c757d;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <?php include "../includes/sidebar_guru.php"; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Edit Jadwal</h1>
                <div class="user-info">
                    <span>Halo, <?= htmlspecialchars($_SESSION["username"] ?? "Admin") ?></span>
                    <div class="user-avatar">
                        <?= strtoupper(substr($_SESSION["username"] ?? "A", 0, 1)) ?>
                    </div>
                </div>
            </div>

            <div class="card form-container">
                <!-- Info Jadwal Saat Ini -->
                <div class="info-box">
                    <h4><i class="fas fa-info-circle"></i> Jadwal Saat Ini</h4>
                    <p>
                        <strong><?= htmlspecialchars($jadwal["nama_kelas"]) ?></strong> - 
                        <strong><?= htmlspecialchars($jadwal["nama_mapel"]) ?></strong><br>
                        Hari: <?= htmlspecialchars($jadwal["hari"]) ?> | 
                        Jam: <?= date("H:i", strtotime($jadwal["jam_mulai"])) ?> - <?= date("H:i", strtotime($jadwal["jam_selesai"])) ?>
                        <?php if ($jadwal["nama_guru"]): ?>
                            | Guru: <?= htmlspecialchars($jadwal["nama_guru"]) ?>
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="post">
                    <div class="form-group">
                        <label for="id_kelas" class="form-label">
                            <i class="fas fa-chalkboard"></i> Kelas
                        </label>
                        <select class="form-select" id="id_kelas" name="id_kelas" required>
                            <option value="">Pilih Kelas</option>
                            <?php
                            mysqli_data_seek($kelas, 0);
                            while ($k = mysqli_fetch_assoc($kelas)):
                                $selected =
                                    $k["id_kelas"] == $jadwal["id_kelas"]
                                        ? "selected"
                                        : ""; ?>
                                <option value="<?= $k[
                                    "id_kelas"
                                ] ?>" <?= $selected ?>>
                                    <?= htmlspecialchars($k["nama_kelas"]) ?>
                                </option>
                            <?php
                            endwhile;
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_mapel" class="form-label">
                            <i class="fas fa-book"></i> Mata Pelajaran
                        </label>
                        <select class="form-select" id="id_mapel" name="id_mapel" required>
                            <option value="">Pilih Mata Pelajaran</option>
                            <?php
                            mysqli_data_seek($mapel, 0);
                            while ($m = mysqli_fetch_assoc($mapel)):
                                $selected =
                                    $m["id_mapel"] == $jadwal["id_mapel"]
                                        ? "selected"
                                        : ""; ?>
                                <option value="<?= $m[
                                    "id_mapel"
                                ] ?>" <?= $selected ?>>
                                    <?= htmlspecialchars($m["nama_mapel"]) ?>
                                </option>
                            <?php
                            endwhile;
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="hari" class="form-label">
                            <i class="fas fa-calendar"></i> Hari
                        </label>
                        <select class="form-select" id="hari" name="hari" required>
                            <?php
                            $days = [
                                "Senin",
                                "Selasa",
                                "Rabu",
                                "Kamis",
                                "Jumat",
                                "Sabtu",
                            ];
                            foreach ($days as $day):
                                $selected =
                                    $day == $jadwal["hari"] ? "selected" : ""; ?>
                                <option value="<?= $day ?>" <?= $selected ?>><?= $day ?></option>
                            <?php
                            endforeach;
                            ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jam_mulai" class="form-label">
                                    <i class="fas fa-clock"></i> Jam Mulai
                                </label>
                                <input type="time" class="form-control" id="jam_mulai" name="jam_mulai"
                                       value="<?= date(
                                           "H:i",
                                           strtotime($jadwal["jam_mulai"]),
                                       ) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jam_selesai" class="form-label">
                                    <i class="fas fa-clock"></i> Jam Selesai
                                </label>
                                <input type="time" class="form-control" id="jam_selesai" name="jam_selesai"
                                       value="<?= date(
                                           "H:i",
                                           strtotime($jadwal["jam_selesai"]),
                                       ) ?>" required>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <a href="data_jadwal.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Validasi jam selesai > jam mulai
        document.getElementById('jam_selesai').addEventListener('change', function() {
            const jamMulai = document.getElementById('jam_mulai').value;
            const jamSelesai = this.value;
            
            if (jamMulai && jamSelesai && jamSelesai <= jamMulai) {
                this.setCustomValidity('Jam selesai harus lebih besar dari jam mulai');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
