<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// ===== AMBIL DATA STATISTIK DASAR =====
// Total Balita
$query_balita = "SELECT COUNT(*) as total FROM balita";
$result_balita = mysqli_query($conn, $query_balita);
$total_balita = mysqli_fetch_assoc($result_balita)['total'] ?? 0;

// Total Lansia
$query_lansia = "SELECT COUNT(*) as total FROM lansia";
$result_lansia = mysqli_query($conn, $query_lansia);
$total_lansia = mysqli_fetch_assoc($result_lansia)['total'] ?? 0;

// Total Kader Aktif
$query_kader = "SELECT COUNT(*) as total FROM kader WHERE status = 'Aktif'";
$result_kader = mysqli_query($conn, $query_kader);
$total_kader = mysqli_fetch_assoc($result_kader)['total'] ?? 0;

// Total Penimbangan bulan ini
$bulan_ini = date('Y-m');
$query_timbang = "SELECT COUNT(*) as total FROM penimbangan WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'";
$result_timbang = mysqli_query($conn, $query_timbang);
$total_timbang = mysqli_fetch_assoc($result_timbang)['total'] ?? 0;

// Total Imunisasi bulan ini
$query_imunisasi = "SELECT COUNT(*) as total FROM imunisasi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'";
$result_imunisasi = mysqli_query($conn, $query_imunisasi);
$total_imunisasi = mysqli_fetch_assoc($result_imunisasi)['total'] ?? 0;

// Total Pemeriksaan Lansia bulan ini
$query_pemeriksaan = "SELECT COUNT(*) as total FROM pemeriksaan_lansia WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'";
$result_pemeriksaan = mysqli_query($conn, $query_pemeriksaan);
$total_pemeriksaan = mysqli_fetch_assoc($result_pemeriksaan)['total'] ?? 0;

// Balita baru bulan ini
$query_baru = "SELECT COUNT(*) as total FROM balita WHERE DATE_FORMAT(created_at, '%Y-%m') = '$bulan_ini'";
$result_baru = mysqli_query($conn, $query_baru);
$total_baru = mysqli_fetch_assoc($result_baru)['total'] ?? 0;

// Total Jadwal Aktif
$query_jadwal = "SELECT COUNT(*) as total FROM jadwal WHERE tanggal >= CURDATE()";
$result_jadwal = mysqli_query($conn, $query_jadwal);
$total_jadwal = mysqli_fetch_assoc($result_jadwal)['total'] ?? 0;

// Total Users
$query_users = "SELECT COUNT(*) as total FROM users";
$result_users = mysqli_query($conn, $query_users);
$total_users = mysqli_fetch_assoc($result_users)['total'] ?? 0;

// ===== DATA UNTUK ANALYTICS =====
// Data trend 6 bulan terakhir
$labels_bulan = [];
$data_penimbangan = [];
$data_imunisasi = [];

for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $labels_bulan[] = $label;
    
    $query = "SELECT COUNT(*) as total FROM penimbangan WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    $data_penimbangan[] = $data['total'] ?? 0;
    
    $query = "SELECT COUNT(*) as total FROM imunisasi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    $data_imunisasi[] = $data['total'] ?? 0;
}

// Data jenis kelamin
$query_jk = "SELECT 
    SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) as laki,
    SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) as perempuan
    FROM balita";
$result_jk = mysqli_query($conn, $query_jk);
$jk = mysqli_fetch_assoc($result_jk);
$jk_laki = $jk['laki'] ?? 0;
$jk_perempuan = $jk['perempuan'] ?? 0;

// Data status gizi bulan ini
$query_gizi = "SELECT 
    COUNT(*) as total,
    CASE 
        WHEN (berat/((tinggi/100)*(tinggi/100))) < 14 THEN 'Sangat Kurus'
        WHEN (berat/((tinggi/100)*(tinggi/100))) < 16 THEN 'Kurus'
        WHEN (berat/((tinggi/100)*(tinggi/100))) < 18 THEN 'Normal'
        WHEN (berat/((tinggi/100)*(tinggi/100))) < 20 THEN 'Berlebih'
        ELSE 'Obesitas'
    END as status_gizi
    FROM penimbangan p
    WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'
    AND tanggal = (SELECT MAX(tanggal) FROM penimbangan WHERE balita_id = p.balita_id)
    GROUP BY status_gizi
    ORDER BY FIELD(status_gizi, 'Sangat Kurus', 'Kurus', 'Normal', 'Berlebih', 'Obesitas')";

$result_gizi = mysqli_query($conn, $query_gizi);
$data_gizi = [];
$labels_gizi = [];
if ($result_gizi) {
    while ($row = mysqli_fetch_assoc($result_gizi)) {
        $data_gizi[] = $row['total'];
        $labels_gizi[] = $row['status_gizi'];
    }
}

// Data cakupan imunisasi
$query_cakupan = "SELECT 
    j.kode,
    j.nama,
    COUNT(DISTINCT i.balita_id) as sudah,
    (SELECT COUNT(*) FROM balita WHERE TIMESTAMPDIFF(MONTH, tanggal_lahir, CURDATE()) BETWEEN j.usia_min AND j.usia_max) as seharusnya
    FROM jenis_imunisasi j
    LEFT JOIN imunisasi i ON j.id = i.jenis_imunisasi_id
    GROUP BY j.id
    HAVING seharusnya > 0
    ORDER BY j.usia_min
    LIMIT 8";

$result_cakupan = mysqli_query($conn, $query_cakupan);

// Balita dengan status gizi kurang
$query_gizi_kurang = "SELECT 
    b.nama,
    b.tanggal_lahir,
    TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) as usia,
    p.berat,
    p.tinggi,
    ROUND(p.berat/((p.tinggi/100)*(p.tinggi/100)), 2) as imt,
    p.tanggal as terakhir_timbang
    FROM penimbangan p
    JOIN balita b ON p.balita_id = b.id
    WHERE p.tanggal = (SELECT MAX(tanggal) FROM penimbangan WHERE balita_id = b.id)
    AND (p.berat/((p.tinggi/100)*(p.tinggi/100))) < 16
    ORDER BY imt ASC
    LIMIT 5";

$result_gizi_kurang = mysqli_query($conn, $query_gizi_kurang);
$jumlah_gizi_kurang = $result_gizi_kurang ? mysqli_num_rows($result_gizi_kurang) : 0;

// Imunisasi yang akan datang - QUERY YANG DIPERBAIKI
$query_jadwal_imunisasi = "SELECT 
    b.nama,
    b.tanggal_lahir,
    TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) as usia,
    j.nama as jenis_imunisasi,
    j.usia_min,
    j.usia_max,
    j.kode
    FROM balita b
    JOIN jenis_imunisasi j ON TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) 
                              BETWEEN COALESCE(j.usia_min, 0) AND COALESCE(j.usia_max, 120)
    LEFT JOIN imunisasi i ON i.balita_id = b.id AND i.jenis_imunisasi_id = j.id
    WHERE i.id IS NULL 
    AND j.booster = FALSE
    ORDER BY j.usia_min, b.nama
    LIMIT 5";

$result_jadwal_imunisasi = mysqli_query($conn, $query_jadwal_imunisasi);

// Hitung reminder count
$query_reminder = "SELECT COUNT(DISTINCT b.id) as count
                  FROM balita b
                  JOIN jenis_imunisasi j ON TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) 
                                            BETWEEN COALESCE(j.usia_min, 0) AND COALESCE(j.usia_max, 120)
                  LEFT JOIN imunisasi i ON i.balita_id = b.id AND i.jenis_imunisasi_id = j.id
                  WHERE i.id IS NULL 
                  AND j.booster = FALSE";
$result_reminder = mysqli_query($conn, $query_reminder);
$reminder_count = 0;
if ($result_reminder) {
    $reminder_data = mysqli_fetch_assoc($result_reminder);
    $reminder_count = $reminder_data ? $reminder_data['count'] : 0;
}

$page_title = "Dashboard Analytics";
$dashboard_page = true;
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- ===== SIDEBAR ===== -->
        <div class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
            <div class="position-sticky pt-3">
                <!-- Logo & User Info -->
                <div class="text-center p-3 border-bottom">
                    <div class="avatar-lg bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" 
                         style="width: 60px; height: 60px;">
                        <i class="bi bi-heart-pulse fs-4"></i>
                    </div>
                    <h6 class="mb-1">Posyandu Digital</h6>
                    <small class="text-muted"><?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User'); ?></small>
                    <small class="badge bg-info d-block mt-1"><?php echo htmlspecialchars($_SESSION['role'] ?? 'User'); ?></small>
                </div>
                
                <!-- Main Menu -->
                <ul class="nav flex-column mt-3">
                    <li class="nav-item mb-1">
                        <a class="nav-link active" href="dashboard_admin.php">
                            <i class="bi bi-speedometer2 me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    
                    <!-- Data Master Collapse -->
                    <li class="nav-item mb-2">
                        <a class="nav-link collapsed" data-bs-toggle="collapse" href="#dataMaster" role="button">
                            <i class="bi bi-database me-2"></i>
                            Data Master
                            <i class="bi bi-chevron-down float-end"></i>
                        </a>
                        <div class="collapse" id="dataMaster">
                            <ul class="nav flex-column ps-4 mt-1">
                                <li class="nav-item mb-1">
                                    <a class="nav-link" href="modules/balita/index.php">
                                        <i class="bi bi-people me-2"></i>
                                        Data Balita
                                        <span class="badge bg-primary float-end"><?php echo $total_balita; ?></span>
                                    </a>
                                </li>
                                <li class="nav-item mb-1">
                                    <a class="nav-link" href="modules/lansia/index.php">
                                        <i class="bi bi-person-badge me-2"></i>
                                        Data Lansia
                                        <span class="badge bg-warning float-end"><?php echo $total_lansia; ?></span>
                                    </a>
                                </li>
                                <li class="nav-item mb-1">
                                    <a class="nav-link" href="modules/Users/index.php">
                                        <i class="bi bi-person-check me-2"></i>
                                        Data Users
                                        <span class="badge bg-info float-end"><?php echo $total_kader; ?></span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    
                    <!-- Kegiatan Collapse -->
                    <li class="nav-item mb-2">
                        <a class="nav-link collapsed" data-bs-toggle="collapse" href="#kegiatanMenu" role="button">
                            <i class="bi bi-calendar-check me-2"></i>
                            Kegiatan
                            <i class="bi bi-chevron-down float-end"></i>
                        </a>
                        <div class="collapse" id="kegiatanMenu">
                            <ul class="nav flex-column ps-4 mt-1">
                                <li class="nav-item mb-1">
                                    <a class="nav-link" href="modules/penimbangan/index.php">
                                        <i class="bi bi-clipboard-data me-2"></i>
                                        Penimbangan
                                        <span class="badge bg-success float-end"><?php echo $total_timbang; ?></span>
                                    </a>
                                </li>
                                <li class="nav-item mb-1">
                                    <a class="nav-link" href="modules/imunisasi/index.php">
                                        <i class="bi bi-heart-pulse me-2"></i>
                                        Imunisasi
                                        <span class="badge bg-info float-end"><?php echo $total_imunisasi; ?></span>
                                    </a>
                                </li>
                                <li class="nav-item mb-1">
                                    <a class="nav-link" href="modules/jadwal/index.php">
                                        <i class="bi bi-calendar-event me-2"></i>
                                        Jadwal
                                        <span class="badge bg-primary float-end"><?php echo $total_jadwal; ?></span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    
                    <!-- Laporan & Analytics -->
                    <li class="nav-item mt-3 mb-2">
                        <small class="text-muted ps-3">ANALYTICS & LAPORAN</small>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="modules/imunisasi/jadwal.php">
                            <i class="bi bi-calendar-week me-2"></i>
                            Jadwal Imunisasi
                        </a>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="modules/penimbangan/chart.php">
                            <i class="bi bi-graph-up me-2"></i>
                            Grafik Pertumbuhan
                        </a>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="modules/imunisasi/reminder.php">
                            <i class="bi bi-bell me-2"></i>
                            Pengingat
                            <?php if ($reminder_count > 0): ?>
                            <span class="badge bg-danger float-end"><?php echo $reminder_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="modules/export/index.php">
                            <i class="bi bi-file-earmark-excel me-2"></i>
                            Export Data
                        </a>
                    </li>
                    
                    <!-- User Management -->
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                    <li class="nav-item mt-3 mb-2">
                        <small class="text-muted ps-3">SYSTEM ADMIN</small>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="modules/users/index.php">
                            <i class="bi bi-people me-2"></i>
                            User Management
                            <span class="badge bg-dark float-end"><?php echo $total_users; ?></span>
                        </a>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="modules/backup/index.php">
                            <i class="bi bi-database-check me-2"></i>
                            Backup Data
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Quick Actions -->
                    <li class="nav-item mt-3 mb-2">
                        <small class="text-muted ps-3">QUICK ACTIONS</small>
                    </li>
                    
                    <li class="nav-item mb-2">
                        <a href="modules/balita/create.php" class="btn btn-sm btn-primary w-100 mb-1">
                            <i class="bi bi-person-plus me-1"></i> Tambah Balita
                        </a>
                    </li>
                    
                    <li class="nav-item mb-2">
                        <a href="modules/penimbangan/create.php" class="btn btn-sm btn-success w-100 mb-1">
                            <i class="bi bi-clipboard-plus me-1"></i> Input Penimbangan
                        </a>
                    </li>
                    
                    <li class="nav-item mb-2">
                        <a href="modules/imunisasi/create.php" class="btn btn-sm btn-info w-100 mb-1">
                            <i class="bi bi-heart-pulse me-1"></i> Input Imunisasi
                        </a>
                    </li>
                    
                    <li class="nav-item mb-2">
                        <a href="modules/lansia/create.php" class="btn btn-sm btn-warning w-100">
                            <i class="bi bi-person-plus me-1"></i> Tambah Lansia
                        </a>
                    </li>
                    
                    <!-- System -->
                    <li class="nav-item mt-3 mb-2">
                        <small class="text-muted ps-3">SYSTEM</small>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="profile.php">
                            <i class="bi bi-person-circle me-2"></i>
                            Profile
                        </a>
                    </li>
                    
                    <li class="nav-item mb-1">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>
                            Logout
                        </a>
                    </li>
                </ul>
                
                <!-- System Info -->
                <div class="border-top mt-4 pt-3 px-3">
                    <small class="text-muted d-block">
                        <i class="bi bi-clock-history me-1"></i>
                        <?php echo date('d M Y, H:i'); ?>
                    </small>
                    <small class="text-muted">
                        <i class="bi bi-cpu me-1"></i>
                        Total Data: <?php echo $total_balita + $total_lansia + $total_kader; ?>
                    </small>
                </div>
            </div>
        </div>
        
        <!-- ===== MAIN CONTENT - ANALYTICS ===== -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <!-- Header -->
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="bi bi-graph-up-arrow"></i> Dashboard Analytics
                    <small class="text-muted fs-6">Posyandu Digital</small>
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                            <i class="bi bi-printer"></i> Print Report
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="exportDashboard()">
                            <i class="bi bi-file-earmark-excel"></i> Export Excel
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshDashboard()">
                        <i class="bi bi-arrow-clockwise"></i> Refresh
                    </button>
                </div>
            </div>
            
            <!-- Statistik Cards ROW 1 -->
            <div class="row mb-4">
                <!-- Total Balita -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        <i class="bi bi-people me-1"></i> Total Balita</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_balita; ?></div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <span class="text-success mr-2">
                                            <i class="bi bi-arrow-up"></i> <?php echo $total_baru; ?> baru
                                        </span>
                                        <span>bulan ini</span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-people fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Lansia -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        <i class="bi bi-person-badge me-1"></i> Total Lansia</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_lansia; ?></div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <span class="text-warning mr-2">
                                            <i class="bi bi-person-plus"></i> Terdaftar
                                        </span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-person-badge fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Kader -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        <i class="bi bi-person-check me-1"></i> Total Kader</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_kader; ?></div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <span class="text-info mr-2">
                                            <i class="bi bi-check-circle"></i> Aktif
                                        </span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-person-check fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Penimbangan Bulan Ini -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        <i class="bi bi-clipboard-data me-1"></i> Penimbangan</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_timbang; ?></div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <?php 
                                        $persen_timbang = $total_balita > 0 ? round(($total_timbang / $total_balita) * 100, 1) : 0;
                                        ?>
                                        <span class="<?php echo $persen_timbang >= 80 ? 'text-success' : ($persen_timbang >= 60 ? 'text-warning' : 'text-danger'); ?> mr-2">
                                            <i class="bi bi-<?php echo $persen_timbang >= 80 ? 'arrow-up' : ($persen_timbang >= 60 ? 'arrow-right' : 'arrow-down'); ?>"></i> 
                                            <?php echo $persen_timbang; ?>%
                                        </span>
                                        <span>cakupan</span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-clipboard-data fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistik Cards ROW 2 -->
            <div class="row mb-4">
                <!-- Imunisasi Bulan Ini -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        <i class="bi bi-heart-pulse me-1"></i> Imunisasi</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_imunisasi; ?></div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <?php 
                                        $rata_per_balita = $total_balita > 0 ? round($total_imunisasi / $total_balita, 1) : 0;
                                        ?>
                                        <span class="text-info mr-2">
                                            <i class="bi bi-heart-pulse"></i> 
                                            <?php echo $rata_per_balita; ?>x
                                        </span>
                                        <span>rata per balita</span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-heart-pulse fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pemeriksaan Lansia -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-danger shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                        <i class="bi bi-clipboard-pulse me-1"></i> Pemeriksaan Lansia</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_pemeriksaan; ?></div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <span class="text-danger mr-2">
                                            <i class="bi bi-activity"></i> Bulan Ini
                                        </span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-clipboard-pulse fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Balita Gizi Kurang -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        <i class="bi bi-exclamation-triangle me-1"></i> Gizi Kurang</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo $jumlah_gizi_kurang; ?>
                                    </div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <?php 
                                        $persen_gizi = $total_balita > 0 ? round(($jumlah_gizi_kurang / $total_balita) * 100, 1) : 0;
                                        ?>
                                        <span class="text-danger mr-2">
                                            <i class="bi bi-exclamation-triangle"></i> 
                                            <?php echo $persen_gizi; ?>%
                                        </span>
                                        <span>perlu perhatian</span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-exclamation-triangle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Jadwal Aktif -->
                <div class="col-xl-3 col-lg-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        <i class="bi bi-calendar-event me-1"></i> Jadwal Aktif</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_jadwal; ?></div>
                                    <div class="mt-2 mb-0 text-muted text-xs">
                                        <span class="text-success mr-2">
                                            <i class="bi bi-calendar-check"></i> Mendatang
                                        </span>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-calendar-event fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions untuk Admin/Kader -->
            <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'kader'): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-lightning-charge"></i> Quick Actions - Management
                            </h6>
                            <small class="text-muted">Akses cepat ke modul utama</small>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6 mb-3">
                                    <a href="modules/balita/create.php" class="btn btn-primary w-100 h-100 py-3 d-flex flex-column align-items-center justify-content-center quick-action-btn">
                                        <i class="bi bi-person-plus display-6 mb-2"></i>
                                        <span>Tambah Balita</span>
                                    </a>
                                </div>
                                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6 mb-3">
                                    <a href="modules/lansia/create.php" class="btn btn-warning w-100 h-100 py-3 d-flex flex-column align-items-center justify-content-center quick-action-btn">
                                        <i class="bi bi-person-plus display-6 mb-2"></i>
                                        <span>Tambah Lansia</span>
                                    </a>
                                </div>
                                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6 mb-3">
                                    <a href="modules/kader/create.php" class="btn btn-info w-100 h-100 py-3 d-flex flex-column align-items-center justify-content-center quick-action-btn">
                                        <i class="bi bi-person-badge display-6 mb-2"></i>
                                        <span>Tambah Kader</span>
                                    </a>
                                </div>
                                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6 mb-3">
                                    <a href="modules/jadwal/create.php" class="btn btn-success w-100 h-100 py-3 d-flex flex-column align-items-center justify-content-center quick-action-btn">
                                        <i class="bi bi-calendar-plus display-6 mb-2"></i>
                                        <span>Buat Jadwal</span>
                                    </a>
                                </div>
                                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6 mb-3">
                                    <a href="modules/penimbangan/create.php" class="btn btn-danger w-100 h-100 py-3 d-flex flex-column align-items-center justify-content-center quick-action-btn">
                                        <i class="bi bi-clipboard-plus display-6 mb-2"></i>
                                        <span>Penimbangan</span>
                                    </a>
                                </div>
                                <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6 mb-3">
                                    <a href="modules/imunisasi/create.php" class="btn btn-purple w-100 h-100 py-3 d-flex flex-column align-items-center justify-content-center quick-action-btn">
                                        <i class="bi bi-heart-pulse display-6 mb-2"></i>
                                        <span>Imunisasi</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Row 1: Line Chart & Pie Chart -->
            <div class="row mb-4">
                <!-- Line Chart - Trend Aktivitas -->
                <div class="col-xl-8 col-lg-7">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-activity"></i> Trend Aktivitas Posyandu (6 Bulan Terakhir)
                            </h6>
                            <div class="dropdown no-arrow">
                                <a class="dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-filter text-gray-400"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end shadow">
                                    <a class="dropdown-item" href="#" onclick="filterChart('all')">Semua Data</a>
                                    <a class="dropdown-item" href="#" onclick="filterChart('penimbangan')">Penimbangan Saja</a>
                                    <a class="dropdown-item" href="#" onclick="filterChart('imunisasi')">Imunisasi Saja</a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-area">
                                <canvas id="lineChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pie Chart - Distribusi Jenis Kelamin -->
                <div class="col-xl-4 col-lg-5">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-gender-ambiguous"></i> Distribusi Jenis Kelamin Balita
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-pie pt-4">
                                <canvas id="pieChart"></canvas>
                            </div>
                            <div class="mt-4 text-center small">
                                <span class="me-3">
                                    <i class="bi bi-circle-fill text-primary"></i> Laki-laki
                                    (<?php echo $jk_laki; ?>)
                                </span>
                                <span>
                                    <i class="bi bi-circle-fill text-pink"></i> Perempuan
                                    (<?php echo $jk_perempuan; ?>)
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 2: Bar Chart & Cakupan Imunisasi -->
            <div class="row mb-4">
                <!-- Bar Chart - Status Gizi -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-bar-chart"></i> Distribusi Status Gizi Bulan Ini
                            </h6>
                            <div class="dropdown no-arrow">
                                <a class="dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-info-circle text-gray-400"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end shadow">
                                    <div class="dropdown-header">Kriteria Status Gizi:</div>
                                    <div class="dropdown-item small"><span class="badge bg-danger">Sangat Kurus</span> IMT < 14</div>
                                    <div class="dropdown-item small"><span class="badge bg-warning">Kurus</span> IMT 14-16</div>
                                    <div class="dropdown-item small"><span class="badge bg-success">Normal</span> IMT 16-18</div>
                                    <div class="dropdown-item small"><span class="badge bg-warning">Berlebih</span> IMT 18-20</div>
                                    <div class="dropdown-item small"><span class="badge bg-danger">Obesitas</span> IMT > 20</div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-bar">
                                <canvas id="barChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Cakupan Imunisasi -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-speedometer"></i> Cakupan Imunisasi
                            </h6>
                            <div class="dropdown no-arrow">
                                <a class="dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-funnel text-gray-400"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end shadow">
                                    <a class="dropdown-item" href="#" onclick="filterVaksin('all')">Semua Vaksin</a>
                                    <a class="dropdown-item" href="#" onclick="filterVaksin('wajib')">Wajib Saja</a>
                                    <a class="dropdown-item" href="#" onclick="filterVaksin('booster')">Booster</a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered" id="cakupanTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Vaksin</th>
                                            <th class="text-center">Sudah</th>
                                            <th class="text-center">Target</th>
                                            <th class="text-center">Cakupan</th>
                                            <th>Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        if ($result_cakupan) {
                                            mysqli_data_seek($result_cakupan, 0);
                                            $total_cakupan = 0;
                                            $jumlah_vaksin = 0;
                                            while ($row = mysqli_fetch_assoc($result_cakupan)): 
                                                $total_cakupan += $row['seharusnya'] > 0 ? round(($row['sudah'] / $row['seharusnya']) * 100, 1) : 0;
                                                $jumlah_vaksin++;
                                                $cakupan_persen = $row['seharusnya'] > 0 ? round(($row['sudah'] / $row['seharusnya']) * 100, 1) : 0;
                                                $status_class = $cakupan_persen >= 80 ? 'success' : ($cakupan_persen >= 60 ? 'warning' : 'danger');
                                        ?>
                                        <tr class="vaksin-row" data-type="<?php echo strpos($row['nama'], 'Booster') !== false ? 'booster' : 'wajib'; ?>">
                                            <td>
                                                <small><strong><?php echo htmlspecialchars($row['kode']); ?></strong></small><br>
                                                <small class="text-muted"><?php echo htmlspecialchars(substr($row['nama'], 0, 20)); ?></small>
                                            </td>
                                            <td class="text-center"><?php echo $row['sudah']; ?></td>
                                            <td class="text-center"><?php echo $row['seharusnya']; ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $cakupan_persen; ?>%
                                                </span>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-<?php echo $status_class; ?>" 
                                                         role="progressbar" 
                                                         style="width: <?php echo min($cakupan_persen, 100); ?>%"
                                                         aria-valuenow="<?php echo $cakupan_persen; ?>">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; 
                                        } else {
                                            echo '<tr><td colspan="5" class="text-center">Data tidak tersedia</td></tr>';
                                        }
                                        ?>
                                    </tbody>
                                    <?php if ($jumlah_vaksin > 0): ?>
                                    <tfoot>
                                        <tr class="table-primary">
                                            <td><strong>Rata-rata</strong></td>
                                            <td colspan="3" class="text-center">
                                                <strong><?php echo round($total_cakupan / max($jumlah_vaksin, 1), 1); ?>%</strong>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-primary" 
                                                         role="progressbar" 
                                                         style="width: <?php echo min(round($total_cakupan / max($jumlah_vaksin, 1), 1), 100); ?>%">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tfoot>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 3: Data Tables -->
            <div class="row">
                <!-- Balita Perlu Perhatian -->
                <div class="col-xl-6 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-danger">
                                <i class="bi bi-exclamation-triangle"></i> Balita Perlu Perhatian (Gizi Kurang)
                            </h6>
                            <a href="modules/penimbangan/index.php" class="btn btn-sm btn-danger">
                                <i class="bi bi-arrow-right"></i> Detail
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nama Balita</th>
                                            <th>Usia</th>
                                            <th>Berat</th>
                                            <th>Tinggi</th>
                                            <th>IMT</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        if ($result_gizi_kurang && mysqli_num_rows($result_gizi_kurang) > 0):
                                            mysqli_data_seek($result_gizi_kurang, 0);
                                            while ($row = mysqli_fetch_assoc($result_gizi_kurang)):
                                                $imt = $row['imt'] ?? 0;
                                                if ($imt < 14) {
                                                    $status = 'Sangat Kurus';
                                                    $badge = 'danger';
                                                } else {
                                                    $status = 'Kurus';
                                                    $badge = 'warning';
                                                }
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['nama']); ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($row['terakhir_timbang'] ?? 'now')); ?>
                                                </small>
                                            </td>
                                            <td><?php echo $row['usia'] ?? 0; ?> bln</td>
                                            <td><?php echo $row['berat'] ?? 0; ?> kg</td>
                                            <td><?php echo $row['tinggi'] ?? 0; ?> cm</td>
                                            <td>
                                                <span class="badge bg-<?php echo $badge; ?>">
                                                    <?php echo number_format($imt, 2); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $badge; ?>">
                                                    <?php echo $status; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-success py-3">
                                                <i class="bi bi-check-circle display-4"></i>
                                                <h6 class="mt-2">Tidak ada balita gizi kurang</h6>
                                                <small>Semua balita dalam kondisi baik</small>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Jadwal Imunisasi Mendatang -->
                <div class="col-xl-6 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-calendar-check"></i> Jadwal Imunisasi Mendatang
                            </h6>
                            <a href="modules/imunisasi/reminder.php" class="btn btn-sm btn-primary">
                                <i class="bi bi-bell"></i> Semua Pengingat
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Balita</th>
                                            <th>Usia</th>
                                            <th>Vaksin</th>
                                            <th>Rekomendasi</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        if ($result_jadwal_imunisasi && mysqli_num_rows($result_jadwal_imunisasi) > 0):
                                            mysqli_data_seek($result_jadwal_imunisasi, 0);
                                            while ($row = mysqli_fetch_assoc($result_jadwal_imunisasi)):
                                                $usia = $row['usia'] ?? 0;
                                                $min = $row['usia_min'] ?? 0;
                                                $max = $row['usia_max'] ?? 0;
                                                
                                                if ($usia < $min) {
                                                    $status = 'Belum Waktu';
                                                    $badge = 'secondary';
                                                } elseif ($usia > $max) {
                                                    $status = 'Terlambat';
                                                    $badge = 'danger';
                                                } else {
                                                    $status = 'Tepat Waktu';
                                                    $badge = 'success';
                                                }
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['nama']); ?></strong><br>
                                                <small class="text-muted">
                                                    Lahir: <?php echo date('d/m/Y', strtotime($row['tanggal_lahir'] ?? 'now')); ?>
                                                </small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-info"><?php echo $usia; ?> bln</span>
                                            </td>
                                            <td>
                                                <small><strong><?php echo htmlspecialchars($row['kode']); ?></strong></small><br>
                                                <small><?php echo htmlspecialchars($row['jenis_imunisasi']); ?></small>
                                            </td>
                                            <td class="text-center">
                                                <small><?php echo $min; ?>-<?php echo $max; ?> bln</small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-<?php echo $badge; ?>">
                                                    <?php echo $status; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">
                                                <i class="bi bi-calendar-x display-4"></i>
                                                <h6 class="mt-2">Tidak ada jadwal mendatang</h6>
                                                <small>Semua imunisasi sudah sesuai jadwal</small>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Row 4: Quick Stats -->
            <div class="row">
                <div class="col-lg-12">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-lightning-charge"></i> Quick Stats & Indicators
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 quick-stat-card">
                                        <div class="text-primary mb-1">
                                            <i class="bi bi-thermometer-half fs-1"></i>
                                        </div>
                                        <h6 class="mb-0">Rata Berat</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $query = "SELECT AVG(berat) as avg FROM penimbangan WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'";
                                            $result = mysqli_query($conn, $query);
                                            $avg = $result ? mysqli_fetch_assoc($result)['avg'] : 0;
                                            echo $avg ? number_format($avg, 1) : '0.0'; 
                                            ?> kg
                                        </h4>
                                    </div>
                                </div>
                                
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 quick-stat-card">
                                        <div class="text-success mb-1">
                                            <i class="bi bi-arrow-up fs-1"></i>
                                        </div>
                                        <h6 class="mb-0">Rata Tinggi</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $query = "SELECT AVG(tinggi) as avg FROM penimbangan WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'";
                                            $result = mysqli_query($conn, $query);
                                            $avg = $result ? mysqli_fetch_assoc($result)['avg'] : 0;
                                            echo $avg ? number_format($avg, 1) : '0.0'; 
                                            ?> cm
                                        </h4>
                                    </div>
                                </div>
                                
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 quick-stat-card">
                                        <div class="text-info mb-1">
                                            <i class="bi bi-people fs-1"></i>
                                        </div>
                                        <h6 class="mb-0">Rata Umur</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $query = "SELECT AVG(TIMESTAMPDIFF(MONTH, tanggal_lahir, CURDATE())) as avg FROM balita";
                                            $result = mysqli_query($conn, $query);
                                            $avg = $result ? mysqli_fetch_assoc($result)['avg'] : 0;
                                            echo $avg ? number_format($avg, 1) : '0.0'; 
                                            ?> bln
                                        </h4>
                                    </div>
                                </div>
                                
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 quick-stat-card">
                                        <div class="text-warning mb-1">
                                            <i class="bi bi-heart-pulse fs-1"></i>
                                        </div>
                                        <h6 class="mb-0">Vaksin/Balita</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $query = "SELECT COUNT(*) as total FROM imunisasi";
                                            $result = mysqli_query($conn, $query);
                                            $total = $result ? mysqli_fetch_assoc($result)['total'] : 0;
                                            echo $total_balita > 0 ? round($total / $total_balita, 1) : 0; 
                                            ?>x
                                        </h4>
                                    </div>
                                </div>
                                
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 quick-stat-card">
                                        <div class="text-danger mb-1">
                                            <i class="bi bi-clipboard-check fs-1"></i>
                                        </div>
                                        <h6 class="mb-0">Timbang/Balita</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $query = "SELECT COUNT(*) as total FROM penimbangan";
                                            $result = mysqli_query($conn, $query);
                                            $total = $result ? mysqli_fetch_assoc($result)['total'] : 0;
                                            echo $total_balita > 0 ? round($total / $total_balita, 1) : 0; 
                                            ?>x
                                        </h4>
                                    </div>
                                </div>
                                
                                <div class="col-md-2 col-6 mb-3">
                                    <div class="border rounded p-3 quick-stat-card">
                                        <div class="text-dark mb-1">
                                            <i class="bi bi-calendar-event fs-1"></i>
                                        </div>
                                        <h6 class="mb-0">Total Kegiatan</h6>
                                        <h4 class="mb-0">
                                            <?php echo $total_timbang + $total_imunisasi + $total_pemeriksaan; ?>
                                        </h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Performance Indicators -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-speedometer"></i> Performance Indicators
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-4">
                                        <h6>Cakupan Penimbangan</h6>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-<?php echo $persen_timbang >= 80 ? 'success' : ($persen_timbang >= 60 ? 'warning' : 'danger'); ?>" 
                                                 style="width: <?php echo min($persen_timbang, 100); ?>%">
                                                <?php echo $persen_timbang; ?>%
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            Target: 80% (<?php echo $persen_timbang >= 80 ? 'Terpenuhi ✓' : 'Belum Terpenuhi ✗'; ?>)
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-4">
                                        <h6>Balita Bergizi Baik</h6>
                                        <?php 
                                        $gizi_baik = 0;
                                        if (!empty($data_gizi) && !empty($labels_gizi)) {
                                            foreach ($data_gizi as $key => $value) {
                                                if (isset($labels_gizi[$key]) && $labels_gizi[$key] == 'Normal') {
                                                    $gizi_baik = $value;
                                                    break;
                                                }
                                            }
                                        }
                                        $persen_gizi_baik = $total_balita > 0 ? round(($gizi_baik / $total_balita) * 100, 1) : 0;
                                        ?>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-<?php echo $persen_gizi_baik >= 70 ? 'success' : ($persen_gizi_baik >= 50 ? 'warning' : 'danger'); ?>" 
                                                 style="width: <?php echo min($persen_gizi_baik, 100); ?>%">
                                                <?php echo $persen_gizi_baik; ?>%
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo $gizi_baik; ?> dari <?php echo $total_balita; ?> balita
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-4">
                                        <h6>Kepatuhan Imunisasi</h6>
                                        <?php
                                        $query_patuh = "SELECT COUNT(DISTINCT b.id) as patuh
                                                       FROM balita b
                                                       WHERE NOT EXISTS (
                                                           SELECT 1 FROM jenis_imunisasi j
                                                           WHERE TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) 
                                                           BETWEEN COALESCE(j.usia_min, 0) AND COALESCE(j.usia_max, 120)
                                                           AND j.booster = FALSE
                                                           AND NOT EXISTS (
                                                               SELECT 1 FROM imunisasi i 
                                                               WHERE i.balita_id = b.id AND i.jenis_imunisasi_id = j.id
                                                           )
                                                       )";
                                        $result_patuh = mysqli_query($conn, $query_patuh);
                                        $patuh = $result_patuh ? mysqli_fetch_assoc($result_patuh)['patuh'] : 0;
                                        $persen_patuh = $total_balita > 0 ? round(($patuh / $total_balita) * 100, 1) : 0;
                                        ?>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-<?php echo $persen_patuh >= 85 ? 'success' : ($persen_patuh >= 70 ? 'warning' : 'danger'); ?>" 
                                                 style="width: <?php echo min($persen_patuh, 100); ?>%">
                                                <?php echo $persen_patuh; ?>%
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo $patuh; ?> balita imunisasi lengkap
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Chart Scripts -->
<script>
// Line Chart - Trend Aktivitas
const lineCtx = document.getElementById('lineChart');
if (lineCtx) {
    const lineChart = new Chart(lineCtx.getContext('2d'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($labels_bulan); ?>,
            datasets: [{
                label: 'Penimbangan',
                data: <?php echo json_encode($data_penimbangan); ?>,
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                fill: true,
                tension: 0.3,
                borderWidth: 2
            }, {
                label: 'Imunisasi',
                data: <?php echo json_encode($data_imunisasi); ?>,
                borderColor: '#1cc88a',
                backgroundColor: 'rgba(28, 200, 138, 0.1)',
                fill: true,
                tension: 0.3,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Jumlah Kegiatan'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Bulan'
                    }
                }
            }
        }
    });
}

// Pie Chart - Jenis Kelamin
const pieCtx = document.getElementById('pieChart');
if (pieCtx) {
    const pieChart = new Chart(pieCtx.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Laki-laki', 'Perempuan'],
            datasets: [{
                data: [<?php echo $jk_laki; ?>, <?php echo $jk_perempuan; ?>],
                backgroundColor: ['#4e73df', '#e83e8c'],
                hoverBackgroundColor: ['#2e59d9', '#d81b60'],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.raw || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '70%',
        }
    });
}

// Bar Chart - Status Gizi
const barCtx = document.getElementById('barChart');
if (barCtx) {
    const barChart = new Chart(barCtx.getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?php echo !empty($labels_gizi) ? json_encode($labels_gizi) : json_encode(['Tidak ada data']); ?>,
            datasets: [{
                label: 'Jumlah Balita',
                data: <?php echo !empty($data_gizi) ? json_encode($data_gizi) : json_encode([0]); ?>,
                backgroundColor: [
                    '#e74a3b', // Sangat Kurus
                    '#f6c23e', // Kurus
                    '#1cc88a', // Normal
                    '#36b9cc', // Berlebih
                    '#858796'  // Obesitas
                ],
                borderColor: [
                    '#e74a3b',
                    '#f6c23e',
                    '#1cc88a',
                    '#36b9cc',
                    '#858796'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Jumlah Balita'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Status Gizi'
                    }
                }
            }
        }
    });
}

// Filter functions
function filterChart(type) {
    if (typeof lineChart !== 'undefined') {
        if (type === 'penimbangan') {
            lineChart.data.datasets[0].hidden = false;
            lineChart.data.datasets[1].hidden = true;
        } else if (type === 'imunisasi') {
            lineChart.data.datasets[0].hidden = true;
            lineChart.data.datasets[1].hidden = false;
        } else {
            lineChart.data.datasets[0].hidden = false;
            lineChart.data.datasets[1].hidden = false;
        }
        lineChart.update();
    }
}

function filterVaksin(type) {
    const rows = document.querySelectorAll('#cakupanTable .vaksin-row');
    rows.forEach(row => {
        if (type === 'all') {
            row.style.display = '';
        } else {
            row.style.display = row.getAttribute('data-type') === type ? '' : 'none';
        }
    });
}

// Export dashboard to Excel
function exportDashboard() {
    // Create HTML table for export
    const data = [
        ['LAPORAN DASHBOARD POSYANDU', '', '', '', ''],
        ['Tanggal', new Date().toLocaleDateString('id-ID'), '', '', ''],
        ['User', '<?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User'); ?>', '', '', ''],
        ['', '', '', '', ''],
        ['STATISTIK UTAMA', '', '', '', ''],
        ['Total Balita', <?php echo $total_balita; ?>, '', '', ''],
        ['Total Lansia', <?php echo $total_lansia; ?>, '', '', ''],
        ['Total Kader', <?php echo $total_kader; ?>, '', '', ''],
        ['Penimbangan Bulan Ini', <?php echo $total_timbang; ?>, '', '', ''],
        ['Imunisasi Bulan Ini', <?php echo $total_imunisasi; ?>, '', '', ''],
        ['Pemeriksaan Lansia', <?php echo $total_pemeriksaan; ?>, '', '', ''],
        ['Jadwal Aktif', <?php echo $total_jadwal; ?>, '', '', ''],
        ['Balita Baru Bulan Ini', <?php echo $total_baru; ?>, '', '', ''],
        ['', '', '', '', ''],
        ['TREND AKTIVITAS (6 BULAN TERAKHIR)', '', '', '', ''],
        ['Bulan', 'Penimbangan', 'Imunisasi', '', '']
    ];
    
    // Add trend data
    <?php for ($i = 0; $i < count($labels_bulan); $i++): ?>
    data.push(['<?php echo $labels_bulan[$i]; ?>', <?php echo $data_penimbangan[$i]; ?>, <?php echo $data_imunisasi[$i]; ?>, '', '']);
    <?php endfor; ?>
    
    data.push(['', '', '', '', '']);
    data.push(['CAKUPAN IMUNISASI', 'Sudah', 'Target', 'Cakupan (%)', '']);
    
    <?php 
    if ($result_cakupan) {
        mysqli_data_seek($result_cakupan, 0);
        while ($row = mysqli_fetch_assoc($result_cakupan)):
            $cakupan = $row['seharusnya'] > 0 ? round(($row['sudah'] / $row['seharusnya']) * 100, 1) : 0;
    ?>
    data.push(['<?php echo addslashes($row['kode'] . ' - ' . $row['nama']); ?>', <?php echo $row['sudah']; ?>, <?php echo $row['seharusnya']; ?>, <?php echo $cakupan; ?>, '']);
    <?php endwhile; 
    }?>
    
    // Convert to Excel
    const ws = XLSX.utils.aoa_to_sheet(data);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Dashboard");
    XLSX.writeFile(wb, "dashboard_posyandu_<?php echo date('Y-m-d'); ?>.xlsx");
}

// Refresh dashboard
function refreshDashboard() {
    const refreshBtn = document.querySelector('.btn-outline-primary i');
    if (refreshBtn) {
        refreshBtn.classList.add('spin');
    }
    setTimeout(() => {
        window.location.reload();
    }, 500);
}

// Auto refresh every 5 minutes
setTimeout(function() {
    if (!document.hidden) {
        window.location.reload();
    }
}, 300000); // 5 minutes

// Add spin animation
const style = document.createElement('style');
style.textContent = `
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
.spin {
    animation: spin 0.5s linear infinite;
}
`;
document.head.appendChild(style);
</script>

<!-- Load SheetJS for Excel export -->
<script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>

<?php include 'includes/footer.php'; ?>