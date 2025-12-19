<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container-fluid">
        <button class="btn btn-link d-md-none" id="sidebarToggle">
            <i class="bi bi-list"></i>
        </button>
        
        <div class="ms-auto d-flex align-items-center">
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" id="userDropdown" 
                   data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="avatar bg-primary text-white d-flex align-items-center justify-content-center rounded-circle me-2" 
                         style="width: 36px; height: 36px;">
                        <?= strtoupper(substr($siswa['nama_siswa'], 0, 1)) ?>
                    </div>
                    <span class="d-none d-md-inline"><?= htmlspecialchars($siswa['nama_siswa']) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userDropdown">
                    <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>
