<?php
// includes/navbar.php - VERSI FIXED

if (!isset($_SESSION['user_id'])) {
    return;
}

// Cek jika functions sudah ada
if (!function_exists('isActivePage')) {
    function isActivePage($page_name) {
        $current_page = basename($_SERVER['PHP_SELF']);
        return $current_page == $page_name ? 'active' : '';
    }
}

if (!function_exists('isActiveDashboard')) {
    function isActiveDashboard() {
        $current_page = basename($_SERVER['PHP_SELF']);
        $dashboard_pages = ['dashboard_admin.php', 'dashboard_kader.php', 'dashboard_orangtua.php'];
        return in_array($current_page, $dashboard_pages) ? 'active' : '';
    }
}

if (!function_exists('getRoleText')) {
    function getRoleText($role) {
        $roles = [
            'admin' => 'Administrator',
            'kader' => 'Kader Posyandu',
            'orangtua' => 'Orang Tua'
        ];
        return $roles[$role] ?? ucfirst($role);
    }
}

$current_role = $_SESSION['role'];
$current_user = $_SESSION['nama_lengkap'] ?? $_SESSION['username'];
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-posyandu">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard_router.php">
            <i class="bi bi-heart-pulse me-2"></i>Posyandu Digital
            <small class="badge bg-light text-dark ms-2"><?php echo getRoleText($current_role); ?></small>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <!-- Dashboard -->
                <li class="nav-item">
                    <a class="nav-link <?php echo isActiveDashboard(); ?>" href="dashboard_router.php">
                        <i class="bi bi-house-door"></i> Dashboard
                    </a>
                </li>
                
                <!-- Menu untuk Admin & Kader -->
                <?php if (in_array($current_role, ['admin', 'kader'])): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php 
                        echo (basename($_SERVER['PHP_SELF']) == 'index.php' && 
                              in_array($_GET['module'] ?? '', ['balita', 'lansia', 'kader', 'imunisasi', 'penimbangan'])) 
                             ? 'active' : ''; ?>" 
                       href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-people"></i> Data
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item <?php echo isActivePage('index.php') && ($_GET['module'] ?? '') == 'balita' ? 'active' : ''; ?>" 
                               href="modules/balita/index.php">Data Balita</a></li>
                        <li><a class="dropdown-item <?php echo isActivePage('index.php') && ($_GET['module'] ?? '') == 'lansia' ? 'active' : ''; ?>" 
                               href="modules/lansia/index.php">Data Lansia</a></li>
                        
                        <?php if ($current_role == 'admin'): ?>
                        <li><a class="dropdown-item <?php echo isActivePage('index.php') && ($_GET['module'] ?? '') == 'kader' ? 'active' : ''; ?>" 
                               href="modules/kader/index.php">Data Kader</a></li>
                        <?php endif; ?>
                        
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item <?php echo isActivePage('index.php') && ($_GET['module'] ?? '') == 'imunisasi' ? 'active' : ''; ?>" 
                               href="modules/imunisasi/index.php">Imunisasi</a></li>
                        <li><a class="dropdown-item <?php echo isActivePage('index.php') && ($_GET['module'] ?? '') == 'penimbangan' ? 'active' : ''; ?>" 
                               href="modules/penimbangan/index.php">Penimbangan</a></li>
                    </ul>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo isActivePage('index.php') && ($_GET['module'] ?? '') == 'jadwal' ? 'active' : ''; ?>" 
                       href="modules/jadwal/index.php">
                        <i class="bi bi-calendar-event"></i> Jadwal
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Menu khusus Orang Tua -->
                <?php if ($current_role == 'orangtua'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo isActivePage('profil_anak.php'); ?>" href="profil_anak.php">
                        <i class="bi bi-person"></i> Profil Anak
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Menu khusus Admin -->
                <?php if ($current_role == 'admin'): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-gear"></i> Admin
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item <?php echo isActivePage('index.php') && ($_GET['module'] ?? '') == 'users' ? 'active' : ''; ?>" 
                               href="modules/users/index.php">Manajemen User</a></li>
                    </ul>
                </li>
                <?php endif; ?>
            
            
            <!-- User Menu -->
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?php echo $current_user; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item text-danger" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Notifikasi -->
<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show m-3" role="alert">
    <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['success']); endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
    <i class="bi bi-exclamation-triangle"></i> <?php echo $_SESSION['error']; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['error']); endif; ?>