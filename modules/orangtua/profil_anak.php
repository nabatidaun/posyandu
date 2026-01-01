<?php
// modules/orangtua/profil_anak.php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'orangtua') {
    header('Location: ../../dashboard_router.php');
    exit();
}

$orangtua_id = $_SESSION['user_id'];

// Ambil semua anak orangtua ini
$query_anak = "SELECT * FROM balita WHERE orangtua_id = $orangtua_id ORDER BY tanggal_lahir";
$result_anak = mysqli_query($conn, $query_anak);
$jumlah_anak = mysqli_num_rows($result_anak);

// Jika ada parameter anak_id, ambil data anak spesifik
$anak_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$anak_data = null;

if ($anak_id > 0) {
    $query = "SELECT * FROM balita WHERE id = $anak_id AND orangtua_id = $orangtua_id";
    $result = mysqli_query($conn, $query);
    if (mysqli_num_rows($result) > 0) {
        $anak_data = mysqli_fetch_assoc($result);
    }
}

$page_title = "Profil Anak";
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Anak - Posyandu Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { height: 100vh; position: fixed; top: 0; left: 0; box-shadow: 0 0 15px rgba(0,0,0,0.1); z-index: 100; }
        main { margin-left: 16.66666667%; width: 83.33333333%; }
        @media (max-width: 767.98px) { .sidebar { position: static; height: auto; } main { margin-left: 0; width: 100%; } }
        .card { border-radius: 10px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .info-box { border-left: 4px solid #28a745; padding-left: 15px; margin-bottom: 15px; }
        .info-box.warning { border-left-color: #ffc107; }
        .info-box.danger { border-left-color: #dc3545; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (sama seperti dashboard) -->
            <?php include '../../includes/sidebar_orangtua.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-3 mb-4 border-bottom">
                    <h1 class="h2 fw-bold text-success">
                        <i class="bi bi-person me-2"></i> Profil Anak
                    </h1>
                    <div class="btn-toolbar">
                        <a href="../../dashboard_orangtua.php" class="btn btn-outline-secondary btn-sm me-2">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
                
                <?php if ($jumlah_anak == 0): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Belum ada data anak terhubung dengan akun Anda.
                </div>
                
                <?php else: ?>
                <!-- Pilih Anak (jika lebih dari 1) -->
                <?php if ($jumlah_anak > 1): ?>
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="bi bi-people me-2"></i> Pilih Anak</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php mysqli_data_seek($result_anak, 0); ?>
                            <?php while($anak = mysqli_fetch_assoc($result_anak)): ?>
                            <div class="col-md-3 mb-3">
                                <a href="?id=<?php echo $anak['id']; ?>" 
                                   class="card text-decoration-none <?php echo ($anak_id == $anak['id']) ? 'border-success' : 'border'; ?>">
                                    <div class="card-body text-center">
                                        <div class="mb-2">
                                            <?php if ($anak['jenis_kelamin'] == 'L'): ?>
                                            <i class="bi bi-gender-male fs-3 text-primary"></i>
                                            <?php else: ?>
                                            <i class="bi bi-gender-female fs-3 text-danger"></i>
                                            <?php endif; ?>
                                        </div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($anak['nama']); ?></h6>
                                        <small class="text-muted">
                                            <?php 
                                            $usia = date_diff(date_create($anak['tanggal_lahir']), date_create('now'));
                                            echo $usia->format('%y') . ' thn ' . $usia->format('%m') . ' bln';
                                            ?>
                                        </small>
                                    </div>
                                </a>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Tampilkan data anak -->
                <?php 
                // Jika tidak ada anak_id yang dipilih, ambil anak pertama
                if (!$anak_data && $jumlah_anak > 0) {
                    mysqli_data_seek($result_anak, 0);
                    $anak_data = mysqli_fetch_assoc($result_anak);
                    $anak_id = $anak_data['id'];
                }
                
                if ($anak_data):
                    // Hitung usia
                    $usia = date_diff(date_create($anak_data['tanggal_lahir']), date_create('now'));
                    $usia_tahun = $usia->format('%y');
                    $usia_bulan = $usia->format('%m');
                    
                    // Data penimbangan terakhir
                    $query_timbang = "SELECT * FROM penimbangan WHERE balita_id = $anak_id ORDER BY tanggal DESC LIMIT 1";
                    $timbang_terakhir = mysqli_fetch_assoc(mysqli_query($conn, $query_timbang));
                    
                    // Data imunisasi
                    $query_imunisasi = "SELECT COUNT(*) as total FROM imunisasi WHERE balita_id = $anak_id";
                    $total_imunisasi = mysqli_fetch_assoc(mysqli_query($conn, $query_imunisasi))['total'];
                ?>
                <div class="row">
                    <!-- Kolom 1: Data Pribadi -->
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0"><i class="bi bi-person-badge me-2"></i> Data Pribadi</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-box">
                                            <small class="text-muted">Nama Lengkap</small>
                                            <h5><?php echo htmlspecialchars($anak_data['nama']); ?></h5>
                                        </div>
                                        
                                        <div class="info-box">
                                            <small class="text-muted">NIK</small>
                                            <h5><?php echo htmlspecialchars($anak_data['nik'] ?? '-'); ?></h5>
                                        </div>
                                        
                                        <div class="info-box">
                                            <small class="text-muted">Tanggal Lahir</small>
                                            <h5><?php echo date('d F Y', strtotime($anak_data['tanggal_lahir'])); ?></h5>
                                        </div>
                                        
                                        <div class="info-box">
                                            <small class="text-muted">Jenis Kelamin</small>
                                            <h5>
                                                <?php if ($anak_data['jenis_kelamin'] == 'L'): ?>
                                                <span class="badge bg-primary">Laki-laki</span>
                                                <?php else: ?>
                                                <span class="badge bg-danger">Perempuan</span>
                                                <?php endif; ?>
                                            </h5>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="info-box">
                                            <small class="text-muted">Usia</small>
                                            <h5>
                                                <?php if ($usia_tahun > 0): ?>
                                                <?php echo $usia_tahun; ?> Tahun
                                                <?php endif; ?>
                                                <?php echo $usia_bulan; ?> Bulan
                                            </h5>
                                        </div>
                                        
                                        <div class="info-box">
                                            <small class="text-muted">Nama Ibu</small>
                                            <h5><?php echo htmlspecialchars($anak_data['nama_ibu'] ?? '-'); ?></h5>
                                        </div>
                                        
                                        <div class="info-box">
                                            <small class="text-muted">Nama Ayah</small>
                                            <h5><?php echo htmlspecialchars($anak_data['nama_ayah'] ?? '-'); ?></h5>
                                        </div>
                                        
                                        <div class="info-box">
                                            <small class="text-muted">No. Telepon</small>
                                            <h5><?php echo htmlspecialchars($anak_data['no_telepon'] ?? '-'); ?></h5>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="info-box">
                                    <small class="text-muted">Alamat</small>
                                    <p class="mb-0"><?php echo htmlspecialchars($anak_data['alamat'] ?? '-'); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Data Tumbuh Kembang -->
                        <div class="card mb-4">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="bi bi-graph-up me-2"></i> Data Tumbuh Kembang</h6>
                            </div>
                            <div class="card-body">
                                <?php if ($timbang_terakhir): ?>
                                <div class="row text-center">
                                    <div class="col-md-4 mb-3">
                                        <div class="p-3 border rounded bg-light">
                                            <h2 class="text-primary"><?php echo $timbang_terakhir['berat']; ?> kg</h2>
                                            <small class="text-muted">Berat Badan</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="p-3 border rounded bg-light">
                                            <h2 class="text-success"><?php echo $timbang_terakhir['tinggi']; ?> cm</h2>
                                            <small class="text-muted">Tinggi Badan</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="p-3 border rounded bg-light">
                                            <h2 class="text-info"><?php echo $timbang_terakhir['lingkar_kepala']; ?> cm</h2>
                                            <small class="text-muted">Lingkar Kepala</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-calendar me-2"></i>
                                    Data terakhir tanggal: <?php echo date('d F Y', strtotime($timbang_terakhir['tanggal'])); ?>
                                    <?php if (!empty($timbang_terakhir['catatan'])): ?>
                                    <br><i class="bi bi-chat-text me-2"></i>
                                    Catatan: <?php echo htmlspecialchars($timbang_terakhir['catatan']); ?>
                                    <?php endif; ?>
                                </div>
                                <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-clipboard-x display-4 text-muted"></i>
                                    <h5 class="mt-3 text-muted">Belum ada data penimbangan</h5>
                                    <p class="text-muted">Data akan tersedia setelah anak ditimbang di posyandu</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Kolom 2: Statistik & Info -->
                    <div class="col-lg-4">
                        <!-- Ringkasan Statistik -->
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i> Ringkasan Statistik</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>Imunisasi Diberikan</span>
                                    <span class="badge bg-success"><?php echo $total_imunisasi; ?> kali</span>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>Penimbangan Terakhir</span>
                                    <span>
                                        <?php if ($timbang_terakhir): ?>
                                        <?php echo date('d/m/Y', strtotime($timbang_terakhir['tanggal'])); ?>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Status Imunisasi</span>
                                    <span>
                                        <?php if ($total_imunisasi >= 10): ?>
                                        <span class="badge bg-success">Lengkap</span>
                                        <?php elseif ($total_imunisasi >= 5): ?>
                                        <span class="badge bg-warning">Cukup</span>
                                        <?php else: ?>
                                        <span class="badge bg-danger">Kurang</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Info Penting -->
                        <div class="card mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0"><i class="bi bi-exclamation-circle me-2"></i> Info Penting</h6>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-light mb-2">
                                    <h6><i class="bi bi-calendar-check text-primary"></i> Jadwal Posyandu</h6>
                                    <small>Kunjungi posyandu setiap bulan untuk penimbangan rutin</small>
                                </div>
                                
                                <div class="alert alert-light mb-2">
                                    <h6><i class="bi bi-heart-pulse text-danger"></i> Imunisasi</h6>
                                    <small>Pastikan imunisasi lengkap sesuai usia anak</small>
                                </div>
                                
                                <div class="alert alert-light">
                                    <h6><i class="bi bi-egg-fried text-success"></i> Nutrisi</h6>
                                    <small>Berikan makanan bergizi seimbang sesuai usia</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Actions -->
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="bi bi-lightning me-2"></i> Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="riwayat_penimbangan.php?anak_id=<?php echo $anak_id; ?>" class="btn btn-outline-primary">
                                        <i class="bi bi-clipboard-data me-2"></i> Lihat Riwayat Timbang
                                    </a>
                                    <a href="jadwal_imunisasi.php?anak_id=<?php echo $anak_id; ?>" class="btn btn-outline-success">
                                        <i class="bi bi-heart-pulse me-2"></i> Jadwal Imunisasi
                                    </a>
                                    <a href="jadwal_posyandu.php" class="btn btn-outline-warning">
                                        <i class="bi bi-calendar-event me-2"></i> Jadwal Posyandu
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>