<?php
// Check if current guru is a wali kelas
$conn = new mysqli('localhost', 'root', '', 'sekolah');
$wali_kelas_query = "SELECT g.*, k.nama_kelas, k.id_kelas FROM guru g 
                    LEFT JOIN kelas k ON g.id_guru = k.id_wali 
                    WHERE g.id_user = ?";
$stmt = $conn->prepare($wali_kelas_query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$wali_kelas = $stmt->get_result()->fetch_assoc();

// Check if guru is wali kelas
$is_wali_kelas = !empty($wali_kelas) && !empty($wali_kelas['id_kelas']);

// Get warning count for wali kelas
$warning_count = 0;
if ($is_wali_kelas) {
    // Cek apakah tabel peringatan_wali_kelas ada
    $table_check = $conn->query("SHOW TABLES LIKE 'peringatan_wali_kelas'");
    if ($table_check->num_rows > 0) {
        $warning_query = "SELECT COUNT(*) as total FROM peringatan_wali_kelas WHERE id_kelas = ? AND id_guru = ?";
        $stmt = $conn->prepare($warning_query);
        $stmt->bind_param("ii", $wali_kelas['id_kelas'], $wali_kelas['id_guru']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $warning_count = $result['total'];
    }
}
// Debug info untuk wali kelas
echo "<!-- Debug Sidebar: User ID: " . $_SESSION['user_id'] . " -->";
echo "<!-- Debug Sidebar: Is Wali Kelas: " . ($is_wali_kelas ? 'Yes' : 'No') . " -->";
if ($is_wali_kelas) {
    echo "<!-- Debug Sidebar: Kelas: " . $wali_kelas['nama_kelas'] . " -->";
    echo "<!-- Debug Sidebar: Warning Count: " . $warning_count . " -->";
}

$conn->close();
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h2>Menu Guru</h2>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?= basename($_SERVER["PHP_SELF"]) ==
        "dashboard.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a></li>
        <li><a href="input_absensi.php" class="<?= basename(
            $_SERVER["PHP_SELF"],
        ) == "input_absensi.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-clipboard-check"></i> Input Absensi
        </a></li>
        <li><a href="edit_absensi.php" class="<?= basename(
            $_SERVER["PHP_SELF"],
        ) == "edit_absensi.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-edit"></i> Edit Absensi
        </a></li>
        <li><a href="verifikasi_absensi.php" class="<?= basename(
            $_SERVER["PHP_SELF"],
        ) == "verifikasi_absensi.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-check-circle"></i> Verifikasi Absensi
        </a></li>
        <li><a href="jadwal_mengajar.php" class="<?= basename(
            $_SERVER["PHP_SELF"],
        ) == "jadwal_mengajar.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-calendar-alt"></i> Jadwal Mengajar
        </a></li>

        <li><a href="laporan_absensi.php" class="<?= basename($_SERVER["PHP_SELF"]) ==
        "laporan_absensi.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-file-invoice"></i> laporan absensi
        </a></li>

        <!-- Wali Kelas Only -->
        <?php if ($is_wali_kelas): ?>
        <li><a href="rekap_absen_wali.php" class="<?= basename($_SERVER["PHP_SELF"]) ==
        "rekap_absen_wali.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-chart-bar"></i> Rekap Absensi Siswa
        </a></li>
        <li><a href="peringatan_wali_kelas.php" class="<?= basename($_SERVER["PHP_SELF"]) ==
        "peringatan_wali_kelas.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-exclamation-triangle"></i> Peringatan Wali Kelas
            <?php if ($warning_count > 0): ?>
                <span class="badge bg-danger" style="margin-left: 8px; font-size: 0.7em;"><?php echo $warning_count; ?></span>
            <?php endif; ?>
        </a></li>
        <?php endif; ?>

        <li><a href="profil.php" class="<?= basename($_SERVER["PHP_SELF"]) ==
        "profil.php"
            ? "active"
            : "" ?>">
            <i class="fas fa-user"></i> Profil
        </a></li>
        
       
        <li><a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i> Keluar
        </a></li>
    </ul>
</aside>
