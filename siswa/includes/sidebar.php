<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="col-md-2 sidebar p-0">
    <div class="sidebar-header">
        <h4 class="text-center">SISWA</h4>
    </div>
    <ul class="sidebar-menu">
        <li class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        </li>
        <li class="<?php echo $current_page === 'jadwal.php' ? 'active' : ''; ?>">
            <a href="jadwal.php"><i class="bi bi-calendar-week"></i> Jadwal</a>
        </li>
        <li class="<?php echo $current_page === 'statistik.php' ? 'active' : ''; ?>">
            <a href="statistik.php"><i class="bi bi-bar-chart"></i> Statistik</a>
        </li>
        <li class="<?php echo $current_page === 'absensi.php' ? 'active' : ''; ?>">
            <a href="absensi.php"><i class="bi bi-calendar-check"></i> Absensi</a>
        </li>
        <li class="<?php echo $current_page === 'peringatan.php' ? 'active' : ''; ?>">
            <a href="peringatan.php"><i class="bi bi-exclamation-triangle"></i> Peringatan</a>
        </li>
        <li class="<?php echo $current_page === 'profil.php' ? 'active' : ''; ?>">
            <a href="profil.php"><i class="bi bi-person"></i> Profil</a>
        </li>
        <li><a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Keluar</a></li>
    </ul>
</div>
