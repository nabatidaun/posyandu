<?php
// dashboard_kader.php - VERSI SIMPLE
require_once 'config/database.php';
require_once 'includes/auth_check.php';

if ($_SESSION['role'] != 'kader') {
    header('Location: dashboard_router.php');
    exit();
}

$kader_id = $_SESSION['user_id'];

// ==================== QUERY YANG LEBIH AMAN ====================
$stats = [];

// 1. Balita Binaan - Query yang lebih fleksibel
$query_balita = "SELECT COUNT(*) as total FROM balita";
$result = mysqli_query($conn, $query_balita);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $stats['balita_binaan'] = $row['total'] ?? 0;
} else {
    // Coba alternatif: mungkin tabel bernama anak_balita?
    $query_alt = "SHOW TABLES LIKE '%balita%'";
    $alt_result = mysqli_query($conn, $query_alt);
    if (mysqli_num_rows($alt_result) > 0) {
        $table = mysqli_fetch_array($alt_result)[0];
        $query = "SELECT COUNT(*) as total FROM $table";
        $result2 = mysqli_query($conn, $query);
        $stats['balita_binaan'] = $result2 ? mysqli_fetch_assoc($result2)['total'] : 0;
    } else {
        $stats['balita_binaan'] = 0;
    }
}

// 2. Penimbangan Hari Ini - Cari nama kolom yang benar
$query_timbang = "";
// Coba beberapa kemungkinan nama kolom tanggal
$date_columns = ['tanggal', 'tgl', 'date', 'created_at', 'timestamp'];

foreach ($date_columns as $col) {
    $check_col = "SHOW COLUMNS FROM penimbangan LIKE '$col'";
    $check = mysqli_query($conn, $check_col);
    if (mysqli_num_rows($check) > 0) {
        $query_timbang = "SELECT COUNT(*) as total FROM penimbangan WHERE DATE($col) = CURDATE()";
        break;
    }
}

if (empty($query_timbang)) {
    // Jika tidak ada tabel penimbangan, coba alternatif
    $tables_result = mysqli_query($conn, "SHOW TABLES LIKE '%timbang%'");
    if (mysqli_num_rows($tables_result) > 0) {
        $table_name = mysqli_fetch_array($tables_result)[0];
        $query_timbang = "SELECT COUNT(*) as total FROM $table_name";
    }
}

$stats['penimbangan_hari_ini'] = 0;
if (!empty($query_timbang)) {
    $result = mysqli_query($conn, $query_timbang);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats['penimbangan_hari_ini'] = $row['total'] ?? 0;
    }
}

// 3. Imunisasi Terjadwal - Dengan handle error
$stats['imunisasi_terjadwal'] = 0;
try {
    $query_imunisasi = "SELECT COUNT(*) as total FROM imunisasi WHERE DATE(tanggal) >= CURDATE()";
    $result = mysqli_query($conn, $query_imunisasi);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats['imunisasi_terjadwal'] = $row['total'] ?? 0;
    }
} catch (Exception $e) {
    // Jika error, coba tanpa filter tanggal
    $query_simple = "SELECT COUNT(*) as total FROM imunisasi";
    $result = mysqli_query($conn, $query_simple);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats['imunisasi_terjadwal'] = $row['total'] ?? 0;
    }
}

// 4. Jadwal Hari Ini
$stats['jadwal_hari_ini'] = 0;
$query_jadwal = "SELECT COUNT(*) as total FROM jadwal WHERE DATE(tanggal) = CURDATE()";
$result = mysqli_query($conn, $query_jadwal);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $stats['jadwal_hari_ini'] = $row['total'] ?? 0;
}

// ==================== DATA UNTUK TABEL ====================

// A. Jadwal Hari Ini
$jadwal_hari_ini = false;
$query_jadwal_data = "SELECT * FROM jadwal WHERE DATE(tanggal) = CURDATE() ORDER BY waktu LIMIT 5";
$result_jadwal = mysqli_query($conn, $query_jadwal_data);
if ($result_jadwal) {
    $jadwal_hari_ini = $result_jadwal;
}

// B. Balita Data - Simple query
$balita_data = false;
$query_balita_simple = "SELECT nama, tanggal_lahir FROM balita LIMIT 5";
$result_balita = mysqli_query($conn, $query_balita_simple);
if ($result_balita) {
    $balita_data = $result_balita;
}

// C. Penimbangan Terbaru
$penimbangan_data = false;
$query_timbang_data = "SELECT b.nama as nama_balita, p.berat_badan, p.tanggal 
                       FROM penimbangan p 
                       JOIN balita b ON p.balita_id = b.id 
                       ORDER BY p.tanggal DESC 
                       LIMIT 5";

// Cek apakah query bisa dijalankan
$result_timbang = mysqli_query($conn, $query_timbang_data);
if (!$result_timbang) {
    // Coba query yang lebih sederhana
    $query_simple_timbang = "SELECT * FROM penimbangan ORDER BY tanggal DESC LIMIT 5";
    $result_timbang = mysqli_query($conn, $query_simple_timbang);
}

if ($result_timbang) {
    $penimbangan_data = $result_timbang;
}

// ==================== TAMPILAN ====================
include 'includes/header.php';
include 'includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kader - Posyandu Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { height: 100vh; position: fixed; top: 0; left: 0; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        main { margin-left: 16.66666667%; width: 83.33333333%; }
        @media (max-width: 767.98px) { .sidebar { position: static; height: auto; } main { margin-left: 0; width: 100%; } }
        .card { border-radius: 10px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .border-left-primary { border-left: 4px solid #4e73df !important; }
        .border-left-success { border-left: 4px solid #1cc88a !important; }
        .border-left-info { border-left: 4px solid #36b9cc !important; }
        .border-left-warning { border-left: 4px solid #f6c23e !important; }
        .stat-number { font-size: 1.8rem; font-weight: bold; }
        .text-xs { font-size: 0.8rem !important; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <div class="text-center p-3 border-bottom">
                        <div class="avatar-lg bg-info text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" 
                             style="width: 60px; height: 60px;">
                            <i class="bi bi-person-badge fs-4"></i>
                        </div>
                        <h6 class="mb-1">Kader Posyandu</h6>
                        <small class="text-muted"><?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Kader'); ?></small>
                        <small class="badge bg-info mt-1"><?php echo htmlspecialchars($_SESSION['role'] ?? 'Kader'); ?></small>
                    </div>
                    
                    <ul class="nav flex-column mt-3">
                        <li class="nav-item mb-1"><a class="nav-link active" href="dashboard_kader.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                        <li class="nav-item mb-1"><a class="nav-link" href="modules/balita/index.php"><i class="bi bi-people me-2"></i>Data Balita</a></li>
                        <li class="nav-item mb-1"><a class="nav-link" href="modules/Lansia/index.php"><i class="bi bi-people me-2"></i>Data Lansia</a></li>
                        <li class="nav-item mb-1"><a class="nav-link" href="modules/penimbangan/create.php"><i class="bi bi-clipboard-plus me-2"></i>Input Penimbangan</a></li>
                        <li class="nav-item mb-1"><a class="nav-link" href="modules/imunisasi/create.php"><i class="bi bi-heart-pulse me-2"></i>Input Imunisasi</a></li>
                        <li class="nav-item mb-1"><a class="nav-link" href="modules/jadwal/index.php"><i class="bi bi-calendar me-2"></i>Jadwal</a></li>
                        <li class="nav-item mt-4 mb-1"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-3 mb-4 border-bottom">
                    <h1 class="h2 fw-bold text-primary"><i class="bi bi-person-badge me-2"></i> Dashboard Kader</h1>
                    <div class="badge bg-primary p-2"><i class="bi bi-calendar me-1"></i> <?php echo date('d F Y'); ?></div>
                </div>
                
                <!-- INFO DEBUG (Hanya tampil jika ada data kosong) -->
                <?php if (array_sum($stats) == 0): ?>
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Data Belum Tersedia</h5>
                    <p>Database terdeteksi tapi data statistik masih kosong. Kemungkinan:</p>
                    <ol>
                        <li>Belum ada data di tabel-tabel</li>
                        <li>Nama tabel/kolom berbeda dengan yang diharapkan</li>
                        <li>Perlu sinkronisasi struktur database</li>
                    </ol>
                    <a href="?debug=1" class="btn btn-sm btn-outline-danger">Aktifkan Mode Debug</a>
                </div>
                <?php endif; ?>
                
                <!-- Stat Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs fw-bold text-primary text-uppercase mb-1">Balita</div>
                                        <div class="h5 mb-0 fw-bold text-gray-800 stat-number"><?php echo $stats['balita_binaan']; ?></div>
                                    </div>
                                    <div class="col-auto"><i class="bi bi-people fs-1 text-primary opacity-50"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs fw-bold text-success text-uppercase mb-1">Penimbangan Hari Ini</div>
                                        <div class="h5 mb-0 fw-bold text-gray-800 stat-number"><?php echo $stats['penimbangan_hari_ini']; ?></div>
                                    </div>
                                    <div class="col-auto"><i class="bi bi-clipboard-data fs-1 text-success opacity-50"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs fw-bold text-info text-uppercase mb-1">Imunisasi</div>
                                        <div class="h5 mb-0 fw-bold text-gray-800 stat-number"><?php echo $stats['imunisasi_terjadwal']; ?></div>
                                    </div>
                                    <div class="col-auto"><i class="bi bi-heart-pulse fs-1 text-info opacity-50"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs fw-bold text-warning text-uppercase mb-1">Jadwal Hari Ini</div>
                                        <div class="h5 mb-0 fw-bold text-gray-800 stat-number"><?php echo $stats['jadwal_hari_ini']; ?></div>
                                    </div>
                                    <div class="col-auto"><i class="bi bi-calendar fs-1 text-warning opacity-50"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Jadwal & Data -->
                <div class="row mb-4">
                    <!-- Jadwal -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow h-100">
                            <div class="card-header bg-primary text-white">
                                <h6 class="m-0 fw-bold"><i class="bi bi-calendar-event me-2"></i> Jadwal Hari Ini</h6>
                            </div>
                            <div class="card-body">
                                <?php if ($jadwal_hari_ini && mysqli_num_rows($jadwal_hari_ini) > 0): ?>
                                    <?php while($jadwal = mysqli_fetch_assoc($jadwal_hari_ini)): ?>
                                    <div class="border-bottom pb-2 mb-2">
                                        <strong><?php echo $jadwal['judul'] ?? 'Jadwal'; ?></strong><br>
                                        <small class="text-muted">
                                            <i class="bi bi-clock"></i> <?php echo $jadwal['waktu'] ?? '00:00'; ?> | 
                                            <i class="bi bi-geo-alt"></i> <?php echo $jadwal['lokasi'] ?? '-'; ?>
                                        </small>
                                    </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="bi bi-calendar-x fs-1"></i>
                                        <p>Tidak ada jadwal hari ini</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Data Balita -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow h-100">
                            <div class="card-header bg-info text-white">
                                <h6 class="m-0 fw-bold"><i class="bi bi-people me-2"></i> Data Balita</h6>
                            </div>
                            <div class="card-body">
                                <?php if ($balita_data && mysqli_num_rows($balita_data) > 0): ?>
                                    <?php while($balita = mysqli_fetch_assoc($balita_data)): ?>
                                    <div class="border-bottom pb-2 mb-2">
                                        <strong><?php echo $balita['nama'] ?? 'N/A'; ?></strong><br>
                                        <small class="text-muted">
                                            Lahir: <?php echo date('d/m/Y', strtotime($balita['tanggal_lahir'] ?? date('Y-m-d'))); ?>
                                        </small>
                                    </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="bi bi-people fs-1"></i>
                                        <p>Belum ada data balita</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Penimbangan Terbaru -->
                <?php if ($penimbangan_data && mysqli_num_rows($penimbangan_data) > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow">
                            <div class="card-header bg-success text-white">
                                <h6 class="m-0 fw-bold"><i class="bi bi-clipboard-data me-2"></i> Penimbangan Terbaru</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr><th>Nama</th><th>Tanggal</th><th>Berat</th><th>Tinggi</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php while($row = mysqli_fetch_assoc($penimbangan_data)): ?>
                                            <tr>
                                                <td><?php echo $row['nama_balita'] ?? $row['nama'] ?? 'N/A'; ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($row['tanggal'] ?? date('Y-m-d'))); ?></td>
                                                <td><?php echo $row['berat_badan'] ?? 'N/A'; ?> kg</td>
                                                <td><?php echo $row['tinggi_badan'] ?? 'N/A'; ?> cm</td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Quick Actions -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow">
                            <div class="card-header bg-dark text-white">
                                <h6 class="m-0 fw-bold"><i class="bi bi-lightning-charge me-2"></i> Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-2">
                                    <div class="col-md-2 col-4">
                                        <a href="modules/penimbangan/create.php" class="btn btn-success w-100">
                                            <i class="bi bi-clipboard-plus"></i><br><small>Timbang</small>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-4">
                                        <a href="modules/imunisasi/create.php" class="btn btn-info w-100">
                                            <i class="bi bi-heart-pulse"></i><br><small>Vaksin</small>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-4">
                                        <a href="modules/balita/create.php" class="btn btn-primary w-100">
                                            <i class="bi bi-person-plus"></i><br><small>Balita Baru</small>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-4">
                                        <a href="modules/jadwal/create.php" class="btn btn-warning w-100">
                                            <i class="bi bi-calendar-plus"></i><br><small>Jadwal</small>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-4">
                                        <a href="modules/lansia/index.php" class="btn btn-secondary w-100">
                                            <i class="bi bi-people-fill"></i><br><small>Data Lansia</small>
                                        </a>
                                    </div>
                                    <div class="col-md-2 col-4">
                                        <a href="modules/export/index.php" class="btn btn-dark w-100">
                                            <i class="bi bi-file-text"></i><br><small>Laporan</small>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <footer class="mt-5 pt-4 border-top text-center text-muted">
                    <small>&copy; <?php echo date('Y'); ?> Sistem Posyandu Digital</small>
                </footer>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>