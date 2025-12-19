<?php
session_start();

// Check if user is logged in and has guru role
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "guru") {
    header("Location: ../index.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "sekolah");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Get teacher data
$guru_id = $_SESSION["user_id"];
$query = "SELECT g.* FROM guru g WHERE g.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $guru_id);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

// Set timezone ke WITA (Waktu Indonesia Tengah)
date_default_timezone_set("Asia/Makassar");

// Get current time and day
$current_time = date("H:i:s");
$current_day = date("N"); // 1 (Monday) to 7 (Sunday)
$day_names = [
    1 => "Senin",
    "Selasa",
    "Rabu",
    "Kamis",
    "Jumat",
    "Sabtu",
    "Minggu",
];
$current_day_name = $day_names[$current_day];

// Debug: Show current time for troubleshooting
$debug_time = date("H:i:s");
$debug_day = date("l, d/m/Y H:i:s");

// Check for active class session
$query = "SELECT j.*, m.nama_mapel, k.nama_kelas, k.id_kelas
          FROM jadwal j
          JOIN mapel m ON j.id_mapel = m.id_mapel
          JOIN kelas k ON j.id_kelas = k.id_kelas
          WHERE m.id_guru = ?
          AND j.hari = ?
          AND TIME(?) BETWEEN TIME(j.jam_mulai) AND TIME(j.jam_selesai)
          LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("iss", $guru["id_guru"], $current_day_name, $current_time);
$stmt->execute();
$active_class = $stmt->get_result()->fetch_assoc();

// Also check for upcoming class (within 30 minutes)
$upcoming_class = null;
if (!$active_class) {
    $time_30_min_ago = date("H:i:s", strtotime("-30 minutes"));
    $time_30_min_later = date("H:i:s", strtotime("+30 minutes"));

    $query = "SELECT j.*, m.nama_mapel, k.nama_kelas, k.id_kelas
              FROM jadwal j
              JOIN mapel m ON j.id_mapel = m.id_mapel
              JOIN kelas k ON j.id_kelas = k.id_kelas
              WHERE m.id_guru = ?
              AND j.hari = ?
              AND (TIME(j.jam_mulai) BETWEEN TIME(?) AND TIME(?) OR TIME(j.jam_selesai) BETWEEN TIME(?) AND TIME(?))
              ORDER BY j.jam_mulai ASC
              LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param(
        "isssss",
        $guru["id_guru"],
        $current_day_name,
        $time_30_min_ago,
        $time_30_min_later,
        $time_30_min_ago,
        $time_30_min_later,
    );
    $stmt->execute();
    $upcoming_class = $stmt->get_result()->fetch_assoc();
}

// Get students for the active class
$students = [];
if ($active_class) {
    $query = "SELECT s.*, k.nama_kelas, u.username as nis
              FROM siswa s
              JOIN kelas k ON s.id_kelas = k.id_kelas
              JOIN users u ON s.id_user = u.id_user
              WHERE s.id_kelas = ?
              ORDER BY s.nama_siswa ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $active_class["id_kelas"]);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Check existing attendance for today
$existing_attendance = [];
if ($active_class) {
    $current_date = date("Y-m-d");
    $query =
        "SELECT id_siswa, status, verifikasi_guru FROM absensi WHERE id_mapel = ? AND id_kelas = ? AND tanggal = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param(
        "iis",
        $active_class["id_mapel"],
        $active_class["id_kelas"],
        $current_date,
    );
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $existing_attendance[$row["id_siswa"]] = [
            "status" => $row["status"],
            "verifikasi" => $row["verifikasi_guru"],
        ];
    }
}

// Handle attendance submission
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["submit_attendance"])
) {
    $jadwal_id = $_POST["jadwal_id"];
    $attendance_data = $_POST["attendance"] ?? [];
    $current_date = date("Y-m-d");

    // Start transaction
    $conn->begin_transaction();

    try {
        // Get jadwal details first
        $jadwal_query =
            "SELECT id_mapel, id_kelas FROM jadwal WHERE id_jadwal = ?";
        $stmt_jadwal = $conn->prepare($jadwal_query);
        $stmt_jadwal->bind_param("i", $jadwal_id);
        $stmt_jadwal->execute();
        $jadwal_result = $stmt_jadwal->get_result();
        $jadwal_data = $jadwal_result->fetch_assoc();

        if (!$jadwal_data) {
            throw new Exception("Jadwal tidak ditemukan");
        }

        $mapel_id = $jadwal_data["id_mapel"];
        $kelas_id = $jadwal_data["id_kelas"];

        // Delete existing attendance for this schedule and date
        $delete_query =
            "DELETE FROM absensi WHERE id_siswa = ? AND id_mapel = ? AND id_kelas = ? AND tanggal = ?";
        $stmt_delete = $conn->prepare($delete_query);

        // Insert new attendance records
        $insert_query =
            "INSERT INTO absensi (id_siswa, id_mapel, id_kelas, tanggal, jam, status, verifikasi_guru) VALUES (?, ?, ?, ?, ?, ?, 'disetujui')";
        $stmt_insert = $conn->prepare($insert_query);

        foreach ($attendance_data as $siswa_id => $status) {
            // Delete existing record first
            $stmt_delete->bind_param(
                "iiss",
                $siswa_id,
                $mapel_id,
                $kelas_id,
                $current_date,
            );
            $stmt_delete->execute();

            // Insert new record dengan verifikasi otomatis disetujui
            $stmt_insert->bind_param(
                "iissss",
                $siswa_id,
                $mapel_id,
                $kelas_id,
                $current_date,
                $current_time,
                $status,
            );
            $stmt_insert->execute();
        }

        $conn->commit();
        $_SESSION["success_message"] = "Absensi berhasil disimpan";

        // Refresh the page to show updated data
        header("Location: input_absensi.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION["error_message"] =
            "Terjadi kesalahan saat menyimpan absensi: " . $e->getMessage();
    }
}

$page_title = "Input Absensi";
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
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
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

        .card .number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin: 0.5rem 0 1rem 0;
        }

        .card-header {
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        .card-header h2 {
            margin: 0;
            color: var(--text-light);
            font-size: 1.25rem;
            font-weight: 600;
        }

        .card-header p {
            margin: 0.5rem 0 0;
            color: var(--text-muted);
        }

        .no-class {
            text-align: center;
            padding: 2rem;
            color: var(--text-muted);
        }

        .no-class i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 1.5rem;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-card);
            border-radius: 8px;
            overflow: hidden;
        }

        .schedule-table th,
        .schedule-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-light);
        }

        .schedule-table th {
            background-color: var(--bg-light);
            font-weight: 600;
            color: var(--text-light);
        }

        .schedule-table tr:hover {
            background-color: var(--bg-light);
        }

        .attendance-radio {
            display: flex;
            gap: 1rem;
        }

        .radio-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border-radius: 4px;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-color-hover);
        }

        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 4px;
            font-size: 0.9rem;
        }

        .alert-success {
            background-color: var(--success-color);
            border: 1px solid var(--success-color-border);
            color: var(--success-color-text);
        }

        .alert-danger {
            background-color: var(--danger-color);
            border: 1px solid var(--danger-color-border);
            color: var(--danger-color-text);
        }

        .quick-stats {
            display: flex;
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .stat-item {
            background: var(--bg-secondary);
            padding: 0.75rem 1rem;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .stat-item strong {
            color: var(--text-primary);
            margin-right: 0.5rem;
        }

        .status-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .status-active {
            background-color: var(--primary-color);
        }

        .status-upcoming {
            background-color: var(--warning-color);
        }

        .debug-info {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            padding: 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            margin-top: 10px;
        }

        .verification-badge {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <?php include "includes/sidebar.php"; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1><?php echo $page_title; ?></h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars(
                        $_SESSION["nama"] ?? "Guru",
                    ); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(
                            substr($_SESSION["nama"] ?? "G", 0, 1),
                        ); ?>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION["success_message"])): ?>
                <div class="alert alert-success">
                    <?php
                    echo htmlspecialchars($_SESSION["success_message"]);
                    unset($_SESSION["success_message"]);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION["error_message"])): ?>
                <div class="alert alert-danger">
                    <?php
                    echo htmlspecialchars($_SESSION["error_message"]);
                    unset($_SESSION["error_message"]);
                    ?>
                </div>
            <?php endif; ?>

            <?php if ($active_class): ?>
                <div class="card">
                    <div class="card-header">
                        <h2>Absensi Kelas</h2>
                        <div class="quick-stats">
                            <div class="stat-item">
                                <strong>Total Siswa:</strong> <?php echo count(
                                    $students,
                                ); ?>
                            </div>
                            <div class="stat-item">
                                <strong>Sudah Absen:</strong> <?php echo count(
                                    $existing_attendance,
                                ); ?>
                            </div>
                            <div class="stat-item">
                                <strong>Belum Absen:</strong> <?php echo count(
                                    $students,
                                ) - count($existing_attendance); ?>
                            </div>

                        </div>
                        <p>
                            <strong>Mata Pelajaran:</strong> <?php echo htmlspecialchars(
                                $active_class["nama_mapel"],
                            ); ?><br>
                            <strong>Kelas:</strong> <?php echo htmlspecialchars(
                                $active_class["nama_kelas"],
                            ); ?><br>
                            <strong>Waktu:</strong> <?php echo date(
                                "H:i",
                                strtotime($active_class["jam_mulai"]),
                            ); ?> -
                            <?php echo date(
                                "H:i",
                                strtotime($active_class["jam_selesai"]),
                            ); ?><br>
                            <strong>Hari:</strong> <?php echo htmlspecialchars(
                                $active_class["hari"],
                            ); ?><br>
                            <strong>Tanggal:</strong> <?php echo date(
                                "d/m/Y",
                            ); ?><br>
                            <strong>Status:</strong> <span class="status-indicator status-active"></span><span style="color: var(--primary); font-weight: bold;">Sedang Berlangsung</span>
                        </p>
                        <div class="debug-info">
                            <strong>Info Waktu (WITA):</strong><br>
                            <strong>Waktu Sekarang:</strong> <?php echo $debug_time; ?><br>
                            <strong>Hari Ini:</strong> <?php echo $debug_day; ?><br>
                            <strong>Jadwal Mulai:</strong> <?php echo $active_class[
                                "jam_mulai"
                            ]; ?><br>
                            <strong>Jadwal Selesai:</strong> <?php echo $active_class[
                                "jam_selesai"
                            ]; ?>
                        </div>
                    </div>

                    <?php if (!empty($students)): ?>
                        <form method="POST" action="">
                            <input type="hidden" name="jadwal_id" value="<?php echo $active_class[
                                "id_jadwal"
                            ]; ?>">

                            <div class="table-container">
                                <table class="schedule-table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>NIS</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Status Saat Ini</th>
                                            <th>Input Absensi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (
                                            $students
                                            as $index => $student
                                        ): ?>
                                            <tr>
                                                <td><?php echo $index +
                                                    1; ?></td>
                                                <td><?php echo htmlspecialchars(
                                                    $student["nis"] ?? "-",
                                                ); ?></td>
                                                <td><?php echo htmlspecialchars(
                                                    $student["nama_siswa"] ??
                                                        "-",
                                                ); ?></td>
                                                <td><?php echo htmlspecialchars(
                                                    $student["nama_kelas"] ??
                                                        "-",
                                                ); ?></td>
                                                <td>
                                                    <?php if (
                                                        isset(
                                                            $existing_attendance[
                                                                $student[
                                                                    "id_siswa"
                                                                ]
                                                            ],
                                                        )
                                                    ) {
                                                        $status =
                                                            $existing_attendance[
                                                                $student[
                                                                    "id_siswa"
                                                                ]
                                                            ]["status"];
                                                        $verifikasi =
                                                            $existing_attendance[
                                                                $student[
                                                                    "id_siswa"
                                                                ]
                                                            ]["verifikasi"];

                                                        $status_color = [
                                                            "hadir" =>
                                                                "#27ae60",
                                                            "izin" => "#3498db",
                                                            "sakit" =>
                                                                "#f39c12",
                                                            "alpa" => "#e74c3c",
                                                        ];

                                                        $status_text = [
                                                            "hadir" => "Hadir",
                                                            "izin" => "Izin",
                                                            "sakit" => "Sakit",
                                                            "alpa" => "Alpa",
                                                        ];

                                                        echo '<span style="color: ' .
                                                            $status_color[
                                                                $status
                                                            ] .
                                                            '; font-weight: bold;">';
                                                        echo $status_text[
                                                            $status
                                                        ] . "</span>";

                                                        if (
                                                            $verifikasi ===
                                                            "disetujui"
                                                        ) {
                                                            echo ' <span style="color: #27ae60; font-size: 0.8rem;">✓ Disetujui</span>';
                                                        }
                                                    } else {
                                                        echo '<span style="color: #95a5a6;">Belum absen</span>';
                                                    } ?>
                                                </td>
                                                <td>
                                                    <div class="attendance-radio">
                                                        <div class="radio-group">
                                                            <input type="radio" id="hadir_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>"
                                                                   name="attendance[<?php echo $student[
                                                                       "id_siswa"
                                                                   ]; ?>]"
                                                                   value="hadir"
                                                                   <?php if (
                                                                       isset(
                                                                           $existing_attendance[
                                                                               $student[
                                                                                   "id_siswa"
                                                                               ]
                                                                           ],
                                                                       )
                                                                   ) {
                                                                       echo $existing_attendance[
                                                                           $student[
                                                                               "id_siswa"
                                                                           ]
                                                                       ][
                                                                           "status"
                                                                       ] ==
                                                                       "hadir"
                                                                           ? "checked"
                                                                           : "";
                                                                   } else {
                                                                       echo "checked";
                                                                   } ?>>
                                                            <label for="hadir_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>" style="color: #27ae60;">✓ Hadir</label>
                                                        </div>
                                                        <div class="radio-group">
                                                            <input type="radio" id="izin_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>"
                                                                   name="attendance[<?php echo $student[
                                                                       "id_siswa"
                                                                   ]; ?>]"
                                                                   value="izin"
                                                                   <?php echo isset(
                                                                       $existing_attendance[
                                                                           $student[
                                                                               "id_siswa"
                                                                           ]
                                                                       ],
                                                                   ) &&
                                                                   $existing_attendance[
                                                                       $student[
                                                                           "id_siswa"
                                                                       ]
                                                                   ][
                                                                       "status"
                                                                   ] == "izin"
                                                                       ? "checked"
                                                                       : ""; ?>>
                                                            <label for="izin_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>" style="color: #3498db;">ℹ Izin</label>
                                                        </div>
                                                        <div class="radio-group">
                                                            <input type="radio" id="sakit_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>"
                                                                   name="attendance[<?php echo $student[
                                                                       "id_siswa"
                                                                   ]; ?>]"
                                                                   value="sakit"
                                                                   <?php echo isset(
                                                                       $existing_attendance[
                                                                           $student[
                                                                               "id_siswa"
                                                                           ]
                                                                       ],
                                                                   ) &&
                                                                   $existing_attendance[
                                                                       $student[
                                                                           "id_siswa"
                                                                       ]
                                                                   ][
                                                                       "status"
                                                                   ] == "sakit"
                                                                       ? "checked"
                                                                       : ""; ?>>
                                                            <label for="sakit_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>" style="color: #f39c12;">⚠ Sakit</label>
                                                        </div>
                                                        <div class="radio-group">
                                                            <input type="radio" id="alpa_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>"
                                                                   name="attendance[<?php echo $student[
                                                                       "id_siswa"
                                                                   ]; ?>]"
                                                                   value="alpa"
                                                                   <?php echo isset(
                                                                       $existing_attendance[
                                                                           $student[
                                                                               "id_siswa"
                                                                           ]
                                                                       ],
                                                                   ) &&
                                                                   $existing_attendance[
                                                                       $student[
                                                                           "id_siswa"
                                                                       ]
                                                                   ][
                                                                       "status"
                                                                   ] == "alpa"
                                                                       ? "checked"
                                                                       : ""; ?>>
                                                            <label for="alpa_<?php echo $student[
                                                                "id_siswa"
                                                            ]; ?>" style="color: #e74c3c;">✗ Alpa</label>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div style="margin-top: 1.5rem; text-align: right;">
                                <button type="submit" name="submit_attendance" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Absensi
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="no-class">
                            <i class="fas fa-users-slash"></i>
                            <p>Tidak ada siswa yang terdaftar di kelas ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php if ($upcoming_class): ?>
                    <div class="card">
                        <div class="card-header">
                            <h2>Kelas Akan Datang</h2>
                            <p>
                                <strong>Mata Pelajaran:</strong> <?php echo htmlspecialchars(
                                    $upcoming_class["nama_mapel"],
                                ); ?><br>
                                <strong>Kelas:</strong> <?php echo htmlspecialchars(
                                    $upcoming_class["nama_kelas"],
                                ); ?><br>
                                <strong>Waktu:</strong> <?php echo date(
                                    "H:i",
                                    strtotime($upcoming_class["jam_mulai"]),
                                ); ?> -
                                <?php echo date(
                                    "H:i",
                                    strtotime($upcoming_class["jam_selesai"]),
                                ); ?><br>
                                <strong>Hari:</strong> <?php echo htmlspecialchars(
                                    $upcoming_class["hari"],
                                ); ?><br>
                                <strong>Status:</strong> <span class="status-indicator status-upcoming"></span><span style="color: var(--warning); font-weight: bold;"> Akan Dimulai</span>
                            </p>
                        </div>
                        <div class="no-class">
                            <i class="fas fa-clock"></i>
                            <p>Kelas akan dimulai dalam <?php
                            $time_diff =
                                strtotime($upcoming_class["jam_mulai"]) -
                                strtotime($current_time);
                            if ($time_diff > 0) {
                                echo ceil($time_diff / 60) . " menit";
                            } else {
                                echo "beberapa saat";
                            }
                            ?>.</p>
                            <p>Halaman akan otomatis refresh saat kelas dimulai.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="no-class">
                            <i class="fas fa-calendar-times"></i>
                            <h3>Tidak Ada Kelas yang Sedang Berlangsung</h3>
                            <p>Saat ini tidak ada jadwal mengajar yang sedang berlangsung.</p>
                            <p>Silakan kembali pada waktu jadwal mengajar Anda.</p>
                            <p><small>Halaman akan otomatis refresh setiap 5 menit.</small></p>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Toggle sidebar
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.querySelector('.sidebar-toggle');
            const sidebar = document.querySelector('.sidebar');

            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');
                    document.querySelector('.main-content').classList.toggle('expanded');
                });
            }
        });
    </script>
</body>
</html>
