<aside class="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-user-shield"></i> Admin</h2>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a></li>
        <li><a href="siswa/data_siswa.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'data_siswa.php' || strpos($_SERVER['REQUEST_URI'], 'siswa/') !== false) ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> Data Siswa
        </a></li>
        <li><a href="guru/data_guru.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'data_guru.php' || strpos($_SERVER['REQUEST_URI'], 'guru/') !== false) ? 'active' : ''; ?>">
            <i class="fas fa-chalkboard-teacher"></i> Data Guru
        </a></li>
        <li><a href="kelas/data_kelas.php" class="<?= basename($_SERVER['PHP_SELF']) == 'data_kelas.php' ? 'active' : '' ?>">
            <i class="fas fa-chalkboard"></i> Data Kelas
        </a></li>
        <li><a href="mapel/data_mapel.php" class="<?= basename($_SERVER['PHP_SELF']) == 'data_mapel.php' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Mata Pelajaran
        </a></li>
        <li><a href="jadwal/data_jadwal.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'data_jadwal.php' || strpos($_SERVER['REQUEST_URI'], 'jadwal/') !== false) ? 'active' : '' ?>">
            <i class="fas fa-calendar-alt"></i> Jadwal
        </a></li>
        <li><a href="logout.php">
            <i class="fas fa-sign-out-alt"></i> Keluar
        </a></li>
    </ul>
</aside>