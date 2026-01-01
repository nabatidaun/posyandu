<?php
// includes/sidebar_orangtua.php - VERSI UNIVERSAL
$current_page = basename($_SERVER['PHP_SELF']);

// ============== OPSI 1: AUTO-DETECT ==============
$base_url = '';

// Deteksi apakah di localhost atau server
if (isset($_SERVER['HTTP_HOST'])) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    
    // Dapatkan path dari SCRIPT_NAME
    $script_path = dirname($_SERVER['SCRIPT_NAME']);
    
    // Bersihkan double slashes
    $script_path = str_replace('//', '/', $script_path);
    
    // Jika di root, set ke '/'
    if ($script_path == '/' || $script_path == '\\') {
        $script_path = '';
    }
    
    $base_url = $protocol . $host . $script_path;
    
    // Debug info (hapus setelah fix)
    echo "<!-- DEBUG: base_url = $base_url -->";
    echo "<!-- DEBUG: SCRIPT_NAME = " . $_SERVER['SCRIPT_NAME'] . " -->";
    echo "<!-- DEBUG: Dirname = " . dirname($_SERVER['SCRIPT_NAME']) . " -->";
}

// ============== OPSI 2: MANUAL SET ==============
// Jika auto-detect gagal, set manual sesuai struktur Anda
// $base_url = 'http://localhost/posyandu-app-2'; // UNCOMMENT INI JIKA PERLU

// ============== OPSI 3: PATH RELATIF DARI ROOT ==============
// Gunakan ini untuk href yang dimulai dari root
$root_path = '/posyandu-app-2';
?>

<!-- ===== SIDEBAR ===== -->
<nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <!-- User Info -->
        <div class="text-center p-3 bg-success text-white rounded m-2">
            <i class="bi bi-person-circle fs-1 mb-2"></i>
            <h6 class="mb-1"><?php echo $_SESSION['nama_lengkap'] ?? 'Orang Tua'; ?></h6>
            <small class="text-light">Orang Tua</small>
        </div>
        
        <!-- Menu - GUNAKAN PATH ABSOLUT DARI ROOT -->
        <ul class="nav flex-column">
            <!-- Dashboard -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'dashboard_orangtua.php' ? 'active' : ''; ?>" 
                   href="<?php echo $root_path; ?>/dashboard_orangtua.php">
                    <i class="bi bi-house-door me-2"></i> Dashboard
                </a>
            </li>
            
            <!-- Profil Anak -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'profil_anak.php' ? 'active' : ''; ?>" 
                   href="<?php echo $root_path; ?>/modules/orangtua/profil_anak.php">
                    <i class="bi bi-person-vcard me-2"></i> Profil Anak
                </a>
            </li>
            
            <!-- Jadwal Imunisasi -->
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($current_page, 'imunisasi') !== false ? 'active' : ''; ?>" 
                   href="<?php echo $root_path; ?>/modules/orangtua/jadwal_imunisasi.php">
                    <i class="bi bi-heart-pulse me-2"></i> Jadwal Imunisasi
                </a>
            </li>
            
            <!-- Jadwal Posyandu -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'jadwal_posyandu.php' ? 'active' : ''; ?>" 
                   href="<?php echo $root_path; ?>/modules/orangtua/jadwal_posyandu.php">
                    <i class="bi bi-calendar-event me-2"></i> Jadwal Posyandu
                </a>
            </li>
            
            <!-- Tips Kesehatan -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'tips_kesehatan.php' ? 'active' : ''; ?>" 
                   href="<?php echo $root_path; ?>/modules/orangtua/tips_kesehatan.php">
                    <i class="bi bi-lightbulb me-2"></i> Tips Kesehatan
                </a>
            </li>
            
            <!-- Kontak Posyandu -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'kontak_posyandu.php' ? 'active' : ''; ?>" 
                   href="<?php echo $root_path; ?>/modules/orangtua/kontak_posyandu.php">
                    <i class="bi bi-telephone me-2"></i> Kontak Posyandu
                </a>
            </li>
            
            <!-- Logout -->
            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="<?php echo $root_path; ?>/logout.php">
                    <i class="bi bi-box-arrow-right me-2"></i> Keluar
                </a>
            </li>
        </ul>
        
        <!-- Debug Info (hapus setelah fix) -->
        <div class="mt-3 p-2 bg-warning text-dark small rounded m-2">
            <strong>Debug Info:</strong><br>
            Root Path: <?php echo $root_path; ?><br>
            Current: <?php echo $current_page; ?>
        </div>
    </div>
</nav>