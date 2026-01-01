<?php
// Cek apakah session sudah dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Inisialisasi variabel untuk mencegah error
$total_balita = $total_lansia = $total_kader = $total_timbang = $total_imunisasi = $total_pemeriksaan = $total_jadwal = $total_users = $reminder_count = 0;

// Jika ingin statistik, uncomment bagian ini dan sesuaikan dengan koneksi database Anda
/*
require_once __DIR__ . '/../../config/database.php';
if ($conn) {
    $queries = [
        'total_balita' => "SELECT COUNT(*) FROM balita",
        'total_lansia' => "SELECT COUNT(*) FROM lansia",
        'total_kader' => "SELECT COUNT(*) FROM kader",
        'total_timbang' => "SELECT COUNT(*) FROM penimbangan",
        'total_imunisasi' => "SELECT COUNT(*) FROM imunisasi",
        'total_pemeriksaan' => "SELECT COUNT(*) FROM pemeriksaan_lansia",
        'total_jadwal' => "SELECT COUNT(*) FROM jadwal",
        'total_users' => "SELECT COUNT(*) FROM users",
        'reminder_count' => "SELECT COUNT(*) FROM imunisasi WHERE tanggal_imunisasi >= CURDATE() AND tanggal_imunisasi <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)"
    ];
    
    foreach ($queries as $key => $query) {
        try {
            $result = $conn->query($query);
            $$key = $result ? $result->fetch_row()[0] : 0;
        } catch (Exception $e) {
            $$key = 0;
        }
    }
}
*/
?>

<!-- SIDEBAR -->
<nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse" id="sidebarMenu">
    <div class="position-sticky pt-3">
        <!-- Logo & User Info -->
        <div class="text-center p-3 border-bottom">
            <div class="avatar-lg bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" 
                 style="width: 60px; height: 60px; background-color: #0d6efd !important;">
                <i class="bi bi-heart-pulse fs-4"></i>
            </div>
            <h6 class="mb-1 fw-bold">Posyandu Digital</h6>
            <small class="text-muted d-block"><?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator'); ?></small>
            <small class="badge bg-info mt-1"><?php echo htmlspecialchars($_SESSION['role'] ?? 'Admin'); ?></small>
        </div>
        
        <!-- Main Menu -->
        <ul class="nav flex-column mt-3">
            <!-- Dashboard -->
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard_admin.php') ? 'active' : ''; ?>" 
                   href="<?php echo dirname($_SERVER['PHP_SELF']) == '/posyandu-app-2/modules/backup' ? '../../dashboard_admin.php' : 'dashboard_admin.php'; ?>">
                    <i class="bi bi-speedometer2 me-2"></i>
                    Dashboard
                </a>
            </li>
            
            <!-- Data Master -->
            <li class="nav-item mb-2">
                <a class="nav-link collapsed" data-bs-toggle="collapse" href="#collapseDataMaster" role="button" aria-expanded="false" aria-controls="collapseDataMaster">
                    <i class="bi bi-database me-2"></i>
                    Data Master
                    <i class="bi bi-chevron-down float-end"></i>
                </a>
                <div class="collapse" id="collapseDataMaster">
                    <ul class="nav flex-column ps-3 mt-1">
                        <li class="nav-item mb-1">
                            <a class="nav-link" href="../../modules/balita/index.php">
                                <i class="bi bi-people me-2"></i>
                                Data Balita
                                <span class="badge bg-primary float-end"><?php echo $total_balita; ?></span>
                            </a>
                        </li>
                        <li class="nav-item mb-1">
                            <a class="nav-link" href="../../modules/lansia/index.php">
                                <i class="bi bi-person-badge me-2"></i>
                                Data Lansia
                                <span class="badge bg-warning float-end"><?php echo $total_lansia; ?></span>
                            </a>
                        </li>
                        <li class="nav-item mb-1">
                            <a class="nav-link" href="../../modules/kader/index.php">
                                <i class="bi bi-person-check me-2"></i>
                                Data Kader
                                <span class="badge bg-info float-end"><?php echo $total_kader; ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            
            <!-- Kegiatan -->
            <li class="nav-item mb-2">
                <a class="nav-link collapsed" data-bs-toggle="collapse" href="#collapseKegiatan" role="button" aria-expanded="false" aria-controls="collapseKegiatan">
                    <i class="bi bi-calendar-check me-2"></i>
                    Kegiatan
                    <i class="bi bi-chevron-down float-end"></i>
                </a>
                <div class="collapse" id="collapseKegiatan">
                    <ul class="nav flex-column ps-3 mt-1">
                        <li class="nav-item mb-1">
                            <a class="nav-link" href="../../modules/penimbangan/index.php">
                                <i class="bi bi-clipboard-data me-2"></i>
                                Penimbangan
                                <span class="badge bg-success float-end"><?php echo $total_timbang; ?></span>
                            </a>
                        </li>
                        <li class="nav-item mb-1">
                            <a class="nav-link" href="../../modules/imunisasi/index.php">
                                <i class="bi bi-heart-pulse me-2"></i>
                                Imunisasi
                                <span class="badge bg-info float-end"><?php echo $total_imunisasi; ?></span>
                            </a>
                        </li>
                        <li class="nav-item mb-1">
                            <a class="nav-link" href="../../modules/lansia/pemeriksaan.php">
                                <i class="bi bi-clipboard-pulse me-2"></i>
                                Pemeriksaan Lansia
                                <span class="badge bg-danger float-end"><?php echo $total_pemeriksaan; ?></span>
                            </a>
                        </li>
                        <li class="nav-item mb-1">
                            <a class="nav-link" href="../../modules/jadwal/index.php">
                                <i class="bi bi-calendar-event me-2"></i>
                                Jadwal
                                <span class="badge bg-primary float-end"><?php echo $total_jadwal; ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            
            <!-- ANALYTICS & LAPORAN -->
            <li class="nav-item mt-3 mb-2">
                <small class="text-muted ps-3 fw-bold">ANALYTICS & LAPORAN</small>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link" href="../../modules/imunisasi/jadwal.php">
                    <i class="bi bi-calendar-week me-2"></i>
                    Jadwal Imunisasi
                </a>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link" href="../../modules/penimbangan/chart.php">
                    <i class="bi bi-graph-up me-2"></i>
                    Grafik Pertumbuhan
                </a>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link" href="../../modules/imunisasi/reminder.php">
                    <i class="bi bi-bell me-2"></i>
                    Pengingat
                    <?php if ($reminder_count > 0): ?>
                        <span class="badge bg-danger float-end"><?php echo $reminder_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link" href="../../modules/export/index.php">
                    <i class="bi bi-file-earmark-excel me-2"></i>
                    Export Data
                </a>
            </li>
            
            <!-- SYSTEM ADMIN (hanya untuk admin) -->
            <?php if (($_SESSION['role'] ?? '') == 'admin'): ?>
            <li class="nav-item mt-3 mb-2">
                <small class="text-muted ps-3 fw-bold">SYSTEM ADMIN</small>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link" href="../../modules/users/index.php">
                    <i class="bi bi-people me-2"></i>
                    User Management
                    <span class="badge bg-dark float-end"><?php echo $total_users; ?></span>
                </a>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link active" href="../../modules/backup/index.php">
                    <i class="bi bi-database-check me-2"></i>
                    Backup Data
                </a>
            </li>
            <?php endif; ?>
            
            <!-- QUICK ACTIONS -->
            <li class="nav-item mt-3 mb-2">
                <small class="text-muted ps-3 fw-bold">QUICK ACTIONS</small>
            </li>
            
            <li class="nav-item mb-2">
                <a href="../../modules/balita/create.php" class="btn btn-sm btn-primary w-100 mb-1">
                    <i class="bi bi-person-plus me-1"></i> Tambah Balita
                </a>
            </li>
            
            <li class="nav-item mb-2">
                <a href="../../modules/penimbangan/create.php" class="btn btn-sm btn-success w-100 mb-1">
                    <i class="bi bi-clipboard-plus me-1"></i> Input Penimbangan
                </a>
            </li>
            
            <li class="nav-item mb-2">
                <a href="../../modules/imunisasi/create.php" class="btn btn-sm btn-info w-100 mb-1">
                    <i class="bi bi-heart-pulse me-1"></i> Input Imunisasi
                </a>
            </li>
            
            <li class="nav-item mb-2">
                <a href="../../modules/lansia/create.php" class="btn btn-sm btn-warning w-100">
                    <i class="bi bi-person-plus me-1"></i> Tambah Lansia
                </a>
            </li>
            
            <!-- SYSTEM -->
            <li class="nav-item mt-3 mb-2">
                <small class="text-muted ps-3 fw-bold">SYSTEM</small>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link" href="<?php echo dirname($_SERVER['PHP_SELF']) == '/posyandu-app-2/modules/backup' ? '../../profile.php' : 'profile.php'; ?>">
                    <i class="bi bi-person-circle me-2"></i>
                    Profile
                </a>
            </li>
            
            <li class="nav-item mb-1">
                <a class="nav-link text-danger" href="<?php echo dirname($_SERVER['PHP_SELF']) == '/posyandu-app-2/modules/backup' ? '../../logout.php' : 'logout.php'; ?>">
                    <i class="bi bi-box-arrow-right me-2"></i>
                    Logout
                </a>
            </li>
        </ul>
    </div>
</nav>