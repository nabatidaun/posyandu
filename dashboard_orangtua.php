<?php
// dashboard_orangtua.php - VERSI LENGKAP DENGAN MULTI ANAK SUPPORT
require_once 'config/database.php';
require_once 'includes/auth_check.php';

if ($_SESSION['role'] != 'orangtua') {
    header('Location: dashboard_router.php');
    exit();
}

$orangtua_id = $_SESSION['user_id'];

// ==================== FUNGSI HELPER ====================
function executeQuery($conn, $query) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Query failed: " . $query . " - Error: " . mysqli_error($conn));
        return false;
    }
    return $result;
}

// ==================== QUERY UTAMA ====================

// 1. AMBIL SEMUA ANAK ORANGTUA INI
$semua_anak = [];
$jumlah_anak = 0;

$query_anak = "SELECT * FROM balita WHERE orangtua_id = $orangtua_id ORDER BY tanggal_lahir";
$result_anak = executeQuery($conn, $query_anak);

if ($result_anak) {
    $jumlah_anak = mysqli_num_rows($result_anak);
    if ($jumlah_anak > 0) {
        while ($row = mysqli_fetch_assoc($result_anak)) {
            $semua_anak[] = $row;
        }
        // Reset pointer untuk penggunaan selanjutnya
        mysqli_data_seek($result_anak, 0);
    }
}

// 2. DATA UNTUK ANAK UTAMA (ANAK PERTAMA)
$anak_utama = null;
$penimbangan_terakhir = null;
$imunisasi_berikutnya = null;
$riwayat_timbang = false;

if ($jumlah_anak > 0) {
    $anak_utama = $semua_anak[0];
    $anak_id_utama = $anak_utama['id'];
    
    // A. Penimbangan terakhir untuk anak utama
    $query_timbang = "SELECT * FROM penimbangan WHERE balita_id = $anak_id_utama ORDER BY tanggal DESC LIMIT 1";
    $result_timbang = executeQuery($conn, $query_timbang);
    if ($result_timbang && mysqli_num_rows($result_timbang) > 0) {
        $penimbangan_terakhir = mysqli_fetch_assoc($result_timbang);
    }
    
    // B. Riwayat penimbangan 5 terakhir untuk anak utama
    $query_riwayat = "SELECT * FROM penimbangan WHERE balita_id = $anak_id_utama ORDER BY tanggal DESC LIMIT 5";
    $riwayat_timbang = executeQuery($conn, $query_riwayat);
    
    // C. Imunisasi berikutnya untuk anak utama
    $query_imunisasi = "
        SELECT j.nama, j.usia_min, j.usia_max
        FROM jenis_imunisasi j
        WHERE NOT EXISTS (
            SELECT 1 FROM imunisasi i 
            WHERE i.balita_id = $anak_id_utama AND i.jenis_imunisasi_id = j.id
        )
        AND TIMESTAMPDIFF(MONTH, '{$anak_utama['tanggal_lahir']}', CURDATE()) BETWEEN j.usia_min AND j.usia_max
        AND j.booster = FALSE
        ORDER BY j.usia_min
        LIMIT 1
    ";
    $result_imunisasi = executeQuery($conn, $query_imunisasi);
    if ($result_imunisasi && mysqli_num_rows($result_imunisasi) > 0) {
        $imunisasi_berikutnya = mysqli_fetch_assoc($result_imunisasi);
    }
}

// 3. JADWAL POSYANDU UNTUK SEMUA ANAK
$jadwal_posyandu = false;
$query_jadwal = "
    SELECT * FROM jadwal 
    WHERE tanggal >= CURDATE() 
    AND (peserta IN ('balita', 'semua') OR peserta LIKE '%balita%')
    ORDER BY tanggal 
    LIMIT 3
";
$jadwal_posyandu = executeQuery($conn, $query_jadwal);

// 4. JUMLAH IMUNISASI YANG SUDAH DIBERIKAN
$total_imunisasi = 0;
if ($jumlah_anak > 0) {
    foreach ($semua_anak as $anak) {
        $anak_id = $anak['id'];
        $query_count = "SELECT COUNT(*) as total FROM imunisasi WHERE balita_id = $anak_id";
        $result_count = executeQuery($conn, $query_count);
        if ($result_count && $row = mysqli_fetch_assoc($result_count)) {
            $total_imunisasi += $row['total'];
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Orang Tua - Posyandu Digital</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            z-index: 100;
            overflow-y: auto;
        }
        
        main {
            margin-left: 16.66666667%;
            width: 83.33333333%;
        }
        
        @media (max-width: 767.98px) {
            .sidebar {
                height: auto;
                position: static;
            }
            main {
                margin-left: 0;
                width: 100%;
            }
        }
        
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
        }
        
        .avatar-lg {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
        }
        
        .bg-success-light {
            background-color: rgba(40, 167, 69, 0.1) !important;
        }
        
        .bg-primary-light {
            background-color: rgba(13, 110, 253, 0.1) !important;
        }
        
        .bg-info-light {
            background-color: rgba(23, 162, 184, 0.1) !important;
        }
        
        .bg-warning-light {
            background-color: rgba(255, 193, 7, 0.1) !important;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            font-weight: 600;
        }
        
        .btn-primary-custom:hover {
            background: linear-gradient(135deg, #218838 0%, #1ba87e 100%);
            transform: translateY(-2px);
        }
        
        .anak-card {
            border-left: 4px solid #28a745;
        }
        
        .jadwal-card {
            border-left: 4px solid #fd7e14;
        }
        
        .tips-card {
            border-left: 4px solid #ffc107;
        }
        
        .nav-tabs .nav-link {
            border-radius: 8px 8px 0 0;
            margin-right: 5px;
        }
        
        .nav-tabs .nav-link.active {
            background-color: #28a745;
            color: white;
            border-color: #28a745;
        }
        
        .tab-content {
            background: white;
            border-radius: 0 0 10px 10px;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-top: none;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- ===== SIDEBAR ORANG TUA ===== -->
            <?php include 'includes/sidebar_orangtua.php'; ?>
            <!-- ===== MAIN CONTENT ===== -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-3 mb-4 border-bottom">
                    <h1 class="h2 fw-bold text-success">
                        <i class="bi bi-house-door me-2"></i> Dashboard Orang Tua
                    </h1>
                    <div class="btn-toolbar">
                        <div class="badge bg-success p-2 me-2">
                            <i class="bi bi-calendar me-1"></i> <?php echo date('d F Y'); ?>
                        </div>
                        <div class="badge bg-primary p-2">
                            <i class="bi bi-people me-1"></i> <?php echo $jumlah_anak; ?> Anak
                        </div>
                    </div>
                </div>
                
                <?php if ($jumlah_anak == 0): ?>
                <!-- ===== TAMPILAN JIKA BELUM ADA ANAK ===== -->
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="card shadow border-0">
                            <div class="card-body text-center py-5">
                                <div class="avatar-lg bg-success-light text-success rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4" 
                                     style="width: 120px; height: 120px;">
                                    <i class="bi bi-people display-3"></i>
                                </div>
                                
                                <h3 class="fw-bold text-success mb-3">Belum Ada Data Anak</h3>
                                
                                <p class="text-muted mb-4 px-5">
                                    Silakan hubungi kader posyandu untuk mendaftarkan anak Anda ke dalam sistem.
                                    Atau hubungi admin untuk menghubungkan akun Anda dengan data anak yang sudah ada.
                                </p>
                                
                                <div class="row justify-content-center mb-4">
                                    <div class="col-md-8">
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle me-2"></i>
                                            <small>
                                                <strong>Untuk mendaftarkan anak:</strong>
                                                <ul class="mt-2 mb-0">
                                                    <li>Datang ke posyandu terdekat</li>
                                                    <li>Bawa dokumen: KK, Akta Kelahiran, Buku KIA</li>
                                                    <li>Kader akan input data dan hubungkan dengan akun Anda</li>
                                                </ul>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <a href="kontak_posyandu.php" class="btn btn-primary-custom btn-lg me-2">
                                        <i class="bi bi-telephone me-2"></i> Hubungi Posyandu
                                    </a>
                                    <a href="hubungi_admin.php" class="btn btn-outline-success btn-lg">
                                        <i class="bi bi-person-lines-fill me-2"></i> Hubungi Admin
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php else: ?>
                <!-- ===== TAMPILAN JIKA SUDAH ADA ANAK ===== -->
                
                <!-- Informasi Anak -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-success d-flex align-items-center">
                            <i class="bi bi-check-circle-fill fs-4 me-3"></i>
                            <div>
                                <strong>Akun Anda terhubung dengan <?php echo $jumlah_anak; ?> anak</strong>
                                <?php if ($jumlah_anak > 1): ?>
                                <span class="text-muted ms-2">(Gunakan tab di bawah untuk melihat data masing-masing anak)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tab untuk Multi Anak (jika lebih dari 1) -->
                <?php if ($jumlah_anak > 1): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="bi bi-people me-2"></i> Pilih Anak</h6>
                            </div>
                            <div class="card-body p-0">
                                <ul class="nav nav-tabs" id="anakTab" role="tablist">
                                    <?php foreach ($semua_anak as $index => $anak): ?>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link <?php echo $index == 0 ? 'active' : ''; ?>" 
                                                id="tab-<?php echo $anak['id']; ?>" 
                                                data-bs-toggle="tab" 
                                                data-bs-target="#anak-<?php echo $anak['id']; ?>" 
                                                type="button">
                                            <i class="bi bi-person me-1"></i>
                                            <?php echo htmlspecialchars($anak['nama']); ?>
                                            <small class="ms-1">(<?php echo ($anak['jenis_kelamin'] == 'L') ? 'L' : 'P'; ?>)</small>
                                        </button>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Konten Data Anak -->
                <div class="<?php echo $jumlah_anak > 1 ? 'tab-content' : ''; ?>" id="anakTabContent">
                    <?php 
                    // Loop untuk setiap anak (jika multi-tab)
                    $anak_to_display = $jumlah_anak > 1 ? $semua_anak : [$anak_utama];
                    
                    foreach ($anak_to_display as $index => $anak): 
                        $anak_id = $anak['id'];
                        
                        // Query data spesifik untuk anak ini (jika bukan anak utama)
                        if ($index > 0) {
                            $query_timbang_anak = "SELECT * FROM penimbangan WHERE balita_id = $anak_id ORDER BY tanggal DESC LIMIT 1";
                            $result_timbang_anak = executeQuery($conn, $query_timbang_anak);
                            $penimbangan_anak = $result_timbang_anak && mysqli_num_rows($result_timbang_anak) > 0 ? mysqli_fetch_assoc($result_timbang_anak) : null;
                            
                            $query_imunisasi_anak = "
                                SELECT j.nama, j.usia_min, j.usia_max
                                FROM jenis_imunisasi j
                                WHERE NOT EXISTS (
                                    SELECT 1 FROM imunisasi i 
                                    WHERE i.balita_id = $anak_id AND i.jenis_imunisasi_id = j.id
                                )
                                AND TIMESTAMPDIFF(MONTH, '{$anak['tanggal_lahir']}', CURDATE()) BETWEEN j.usia_min AND j.usia_max
                                AND j.booster = FALSE
                                ORDER BY j.usia_min
                                LIMIT 1
                            ";
                            $result_imunisasi_anak = executeQuery($conn, $query_imunisasi_anak);
                            $imunisasi_anak = $result_imunisasi_anak && mysqli_num_rows($result_imunisasi_anak) > 0 ? mysqli_fetch_assoc($result_imunisasi_anak) : null;
                        } else {
                            // Gunakan data anak utama yang sudah diquery
                            $penimbangan_anak = $penimbangan_terakhir;
                            $imunisasi_anak = $imunisasi_berikutnya;
                        }
                        
                        // Hitung usia anak
                        $usia = date_diff(date_create($anak['tanggal_lahir']), date_create('now'));
                        $usia_tahun = $usia->format('%y');
                        $usia_bulan = $usia->format('%m');
                    ?>
                    <div class="<?php echo $jumlah_anak > 1 ? 'tab-pane fade' : ''; ?> <?php echo $index == 0 ? 'show active' : ''; ?>" 
                         id="anak-<?php echo $anak['id']; ?>">
                        
                        <!-- Info Anak -->
                        <div class="row mb-4">
                            <!-- Profil Anak -->
                            <div class="col-lg-4 mb-4">
                                <div class="card shadow h-100 anak-card">
                                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                        <h6 class="m-0 fw-bold">
                                            <i class="bi bi-person me-2"></i> Profil Anak
                                        </h6>
                                        <span class="badge bg-light text-success">Anak ke-<?php echo $index + 1; ?></span>
                                    </div>
                                    <div class="card-body text-center py-4">
                                        <div class="avatar-lg bg-success-light text-success rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                             style="width: 90px; height: 90px;">
                                            <?php if ($anak['jenis_kelamin'] == 'L'): ?>
                                            <i class="bi bi-gender-male fs-1"></i>
                                            <?php else: ?>
                                            <i class="bi bi-gender-female fs-1"></i>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <h4 class="fw-bold text-success mb-2"><?php echo htmlspecialchars($anak['nama']); ?></h4>
                                        
                                        <div class="row text-center mb-3">
                                            <div class="col-6">
                                                <div class="p-2">
                                                    <i class="bi bi-gender-ambig text-primary fs-4"></i>
                                                    <p class="mb-0 small">
                                                        <?php echo ($anak['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan'; ?>
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="p-2">
                                                    <i class="bi bi-calendar text-primary fs-4"></i>
                                                    <p class="mb-0 small">
                                                        <?php echo date('d/m/Y', strtotime($anak['tanggal_lahir'])); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="p-3 bg-light rounded">
                                            <h2 class="text-success mb-1">
                                                <?php echo $usia_tahun > 0 ? $usia_tahun . ' Tahun ' : ''; ?>
                                                <?php echo $usia_bulan; ?> Bulan
                                            </h2>
                                            <small class="text-muted">Usia Saat Ini</small>
                                        </div>
                                        
                                        <?php if (!empty($anak['nama_ibu']) || !empty($anak['nama_ayah'])): ?>
                                        <div class="mt-3 pt-3 border-top">
                                            <small class="text-muted d-block">Orang Tua:</small>
                                            <p class="mb-0">
                                                <?php if (!empty($anak['nama_ibu'])): ?>
                                                <i class="bi bi-person-heart text-danger"></i> <?php echo htmlspecialchars($anak['nama_ibu']); ?>
                                                <?php endif; ?>
                                                <?php if (!empty($anak['nama_ayah'])): ?>
                                                <br>
                                                <i class="bi bi-person-standing text-primary"></i> <?php echo htmlspecialchars($anak['nama_ayah']); ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Data Tumbuh Kembang -->
                            <div class="col-lg-4 mb-4">
                                <div class="card shadow h-100">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="m-0 fw-bold">
                                            <i class="bi bi-clipboard-data me-2"></i> Data Tumbuh Kembang
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <?php if ($penimbangan_anak): ?>
                                        <div class="text-center py-2">
                                            <div class="row mb-4">
                                                <div class="col-6">
                                                    <div class="p-3 border rounded bg-primary-light">
                                                        <h2 class="text-primary stat-number mb-1">
                                                            <?php echo $penimbangan_anak['berat']; ?>
                                                        </h2>
                                                        <small class="text-muted">Berat (kg)</small>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="p-3 border rounded bg-info-light">
                                                        <h2 class="text-info stat-number mb-1">
                                                            <?php echo $penimbangan_anak['tinggi']; ?>
                                                        </h2>
                                                        <small class="text-muted">Tinggi (cm)</small>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <p class="text-muted mb-3">
                                                <i class="bi bi-calendar-check me-1"></i>
                                                Terakhir ditimbang: <?php echo date('d M Y', strtotime($penimbangan_anak['tanggal'])); ?>
                                            </p>
                                            
                                            <?php if (!empty($penimbangan_anak['catatan'])): ?>
                                            <div class="alert alert-light small">
                                                <i class="bi bi-chat-text"></i>
                                                <?php echo htmlspecialchars($penimbangan_anak['catatan']); ?>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="mt-3">
                                                <a href="riwayat_penimbangan.php?anak_id=<?php echo $anak_id; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-clock-history me-1"></i> Lihat Riwayat
                                                </a>
                                            </div>
                                        </div>
                                        <?php else: ?>
                                        <div class="text-center py-4">
                                            <div class="avatar-lg bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                                 style="width: 70px; height: 70px;">
                                                <i class="bi bi-clipboard-x fs-3"></i>
                                            </div>
                                            <h5 class="text-muted mb-2">Belum Ada Data</h5>
                                            <p class="text-muted small mb-4">
                                                Data penimbangan akan muncul setelah anak ditimbang di posyandu
                                            </p>
                                            <a href="jadwal_posyandu.php" class="btn btn-primary btn-sm">
                                                <i class="bi bi-calendar me-1"></i> Cek Jadwal
                                            </a>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Status Imunisasi -->
                            <div class="col-lg-4 mb-4">
                                <div class="card shadow h-100">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="m-0 fw-bold">
                                            <i class="bi bi-heart-pulse me-2"></i> Status Imunisasi
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <?php if ($imunisasi_anak): ?>
                                        <div class="text-center py-3">
                                            <div class="avatar-lg bg-info-light text-info rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                                 style="width: 70px; height: 70px;">
                                                <i class="bi bi-heart-pulse fs-3"></i>
                                            </div>
                                            <h5 class="text-info mb-2"><?php echo htmlspecialchars($imunisasi_anak['nama']); ?></h5>
                                            <p class="text-muted mb-3">
                                                <i class="bi bi-clock-history me-1"></i>
                                                Usia: <?php echo $imunisasi_anak['usia_min']; ?>-<?php echo $imunisasi_anak['usia_max']; ?> bulan
                                            </p>
                                            <div class="alert alert-info">
                                                <i class="bi bi-info-circle me-1"></i>
                                                <small>Segera bawa anak ke posyandu untuk mendapatkan imunisasi ini</small>
                                            </div>
                                        </div>
                                        <?php else: ?>
                                        <div class="text-center py-4">
                                            <div class="avatar-lg bg-success-light text-success rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                                 style="width: 70px; height: 70px;">
                                                <i class="bi bi-check-circle fs-3"></i>
                                            </div>
                                            <h5 class="text-success mb-2">Imunisasi Lengkap</h5>
                                            <p class="text-muted small mb-4">
                                                Selamat! Semua imunisasi wajib sudah diberikan sesuai jadwal
                                            </p>
                                            <div class="alert alert-success">
                                                <i class="bi bi-check-circle me-1"></i>
                                                <small>Anak Anda terlindungi dari berbagai penyakit berbahaya</small>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Hanya untuk anak utama (index 0) atau jika single anak -->
                        <?php if ($index == 0): ?>
                        <!-- Riwayat Penimbangan Terbaru -->
                        <?php if ($riwayat_timbang && mysqli_num_rows($riwayat_timbang) > 0): ?>
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card shadow">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h6 class="m-0 fw-bold text-success">
                                            <i class="bi bi-graph-up me-2"></i> Riwayat Penimbangan Terakhir
                                        </h6>
                                        <span class="badge bg-success">5 Data Terbaru</span>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Tanggal</th>
                                                        <th>Berat Badan (kg)</th>
                                                        <th>Tinggi Badan (cm)</th>
                                                        <th>Lingkar Kepala (cm)</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php while($riwayat = mysqli_fetch_assoc($riwayat_timbang)): ?>
                                                    <tr>
                                                        <td><strong><?php echo date('d M Y', strtotime($riwayat['tanggal'])); ?></strong></td>
                                                        <td><span class="badge bg-primary p-2"><?php echo $riwayat['berat']; ?> kg</span></td>
                                                        <td><span class="badge bg-info p-2"><?php echo $riwayat['tinggi']; ?> cm</span></td>
                                                        <td><span class="badge bg-secondary p-2"><?php echo $riwayat['lingkar_kepala']; ?> cm</span></td>
                                                        <td>
                                                            <?php 
                                                            $berat = $riwayat['berat'];
                                                            if ($berat < 2.5) {
                                                                echo '<span class="badge bg-warning">Kurang</span>';
                                                            } elseif ($berat > 4.5) {
                                                                echo '<span class="badge bg-danger">Lebih</span>';
                                                            } else {
                                                                echo '<span class="badge bg-success">Normal</span>';
                                                            }
                                                            ?>
                                                        </td>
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
                        
                        <!-- Jadwal & Tips -->
                        <div class="row mt-4">
                            <!-- Jadwal Posyandu -->
                            <div class="col-lg-6 mb-4">
                                <div class="card shadow h-100 jadwal-card">
                                    <div class="card-header bg-warning text-dark">
                                        <h6 class="m-0 fw-bold">
                                            <i class="bi bi-calendar-event me-2"></i> Jadwal Posyandu Terdekat
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <?php if ($jadwal_posyandu && mysqli_num_rows($jadwal_posyandu) > 0): ?>
                                        <div class="list-group list-group-flush">
                                            <?php while($jadwal = mysqli_fetch_assoc($jadwal_posyandu)): ?>
                                            <div class="list-group-item border-0 py-3">
                                                <div class="d-flex align-items-start">
                                                    <div class="me-3 text-center">
                                                        <div class="bg-warning text-white rounded p-2" style="width: 50px;">
                                                            <small class="d-block"><?php echo date('d', strtotime($jadwal['tanggal'])); ?></small>
                                                            <strong><?php echo date('M', strtotime($jadwal['tanggal'])); ?></strong>
                                                        </div>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($jadwal['judul']); ?></h6>
                                                        <small class="text-muted">
                                                            <i class="bi bi-clock me-1"></i> <?php echo $jadwal['waktu']; ?> | 
                                                            <i class="bi bi-geo-alt me-1"></i> <?php echo $jadwal['lokasi']; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endwhile; ?>
                                        </div>
                                        <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="bi bi-calendar-x fs-1 text-muted"></i>
                                            <p class="mt-3 text-muted">Belum ada jadwal posyandu terdekat</p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Tips Kesehatan -->
                            <div class="col-lg-6 mb-4">
                                <div class="card shadow h-100 tips-card">
                                    <div class="card-header bg-light text-dark">
                                        <h6 class="m-0 fw-bold">
                                            <i class="bi bi-lightbulb me-2"></i> Tips Kesehatan Anak
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-light mb-3">
                                            <h6><i class="bi bi-droplet text-primary me-2"></i> Pentingnya Imunisasi</h6>
                                            <small>Imunisasi melindungi anak dari penyakit berbahaya. Pastikan anak mendapat imunisasi lengkap sesuai jadwal.</small>
                                        </div>
                                        <div class="alert alert-light mb-3">
                                            <h6><i class="bi bi-egg-fried text-success me-2"></i> Nutrisi Seimbang</h6>
                                            <small>Berikan ASI eksklusif 6 bulan, lanjutkan dengan MPASI yang bergizi seimbang.</small>
                                        </div>
                                        <div class="alert alert-light">
                                            <h6><i class="bi bi-activity text-warning me-2"></i> Stimulasi Tumbuh Kembang</h6>
                                            <small>Lakukan stimulasi sesuai usia anak untuk mendukung perkembangan motorik dan kognitif.</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Footer -->
                <footer class="mt-5 pt-4 border-top">
                    <div class="row">
                        <div class="col-12 text-center">
                            <p class="text-muted">
                                &copy; <?php echo date('Y'); ?> Sistem Posyandu Digital - 
                                <small>Oleh Tim Pengembangan Web Semester 5</small>
                            </p>
                        </div>
                    </div>
                </footer>
            </main>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto refresh setiap 10 menit
        setTimeout(function() {
            window.location.reload();
        }, 600000);
        
        // Inisialisasi tab jika ada
        document.addEventListener('DOMContentLoaded', function() {
            var triggerTabList = [].slice.call(document.querySelectorAll('#anakTab button'));
            triggerTabList.forEach(function (triggerEl) {
                var tabTrigger = new bootstrap.Tab(triggerEl);
                triggerEl.addEventListener('click', function (event) {
                    event.preventDefault();
                    tabTrigger.show();
                });
            });
        });
    </script>
</body>
</html>