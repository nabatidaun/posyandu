<?php
// modules/orangtua/riwayat_penimbangan.php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'orangtua') {
    header('Location: ../../dashboard_router.php');
    exit();
}

$orangtua_id = $_SESSION['user_id'];

// Ambil semua anak orangtua ini untuk dropdown
$query_anak = "SELECT id, nama FROM balita WHERE orangtua_id = $orangtua_id ORDER BY nama";
$result_anak = mysqli_query($conn, $query_anak);
$jumlah_anak = mysqli_num_rows($result_anak);

// Parameter filter
$anak_id = isset($_GET['anak_id']) ? intval($_GET['anak_id']) : 0;
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('m');
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');

// Query riwayat penimbangan
$where_conditions = ["p.balita_id = b.id"];
$params = [];

if ($anak_id > 0) {
    $where_conditions[] = "p.balita_id = $anak_id AND b.orangtua_id = $orangtua_id";
} else {
    // Jika tidak pilih anak spesifik, ambil semua anak orangtua
    $where_conditions[] = "b.orangtua_id = $orangtua_id";
}

// Filter bulan & tahun
if ($bulan > 0) {
    $where_conditions[] = "MONTH(p.tanggal) = $bulan";
}
if ($tahun > 0) {
    $where_conditions[] = "YEAR(p.tanggal) = $tahun";
}

$where_clause = implode(' AND ', $where_conditions);

$query = "
    SELECT p.*, b.nama as nama_balita, b.tanggal_lahir,
           (SELECT COUNT(*) FROM penimbangan p2 WHERE p2.balita_id = p.balita_id) as total_timbang
    FROM penimbangan p, balita b
    WHERE $where_clause
    ORDER BY p.tanggal DESC
";

$result = mysqli_query($conn, $query);
$total_data = mysqli_num_rows($result);

$page_title = "Riwayat Penimbangan";
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Penimbangan - Posyandu Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { height: 100vh; position: fixed; top: 0; left: 0; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        main { margin-left: 16.66666667%; width: 83.33333333%; }
        @media (max-width: 767.98px) { .sidebar { position: static; height: auto; } main { margin-left: 0; width: 100%; } }
        .card { border-radius: 10px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .table-hover tbody tr:hover { background-color: rgba(40, 167, 69, 0.05); }
        .badge-status { min-width: 70px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../../includes/sidebar_orangtua.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-3 mb-4 border-bottom">
                    <h1 class="h2 fw-bold text-success">
                        <i class="bi bi-clipboard-data me-2"></i> Riwayat Penimbangan
                    </h1>
                    <div class="btn-toolbar">
                        <a href="../dashboard_orangtua.php" class="btn btn-outline-secondary btn-sm">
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
                <!-- Filter -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="bi bi-funnel me-2"></i> Filter Data</h6>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Pilih Anak</label>
                                <select name="anak_id" class="form-select">
                                    <option value="0">Semua Anak</option>
                                    <?php mysqli_data_seek($result_anak, 0); ?>
                                    <?php while($anak = mysqli_fetch_assoc($result_anak)): ?>
                                    <option value="<?php echo $anak['id']; ?>" <?php echo ($anak_id == $anak['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($anak['nama']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Bulan</label>
                                <select name="bulan" class="form-select">
                                    <option value="0">Semua Bulan</option>
                                    <?php 
                                    $bulan_names = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                                                   'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                                    for ($i = 1; $i <= 12; $i++): 
                                    ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($bulan == $i) ? 'selected' : ''; ?>>
                                        <?php echo $bulan_names[$i-1]; ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Tahun</label>
                                <select name="tahun" class="form-select">
                                    <option value="0">Semua Tahun</option>
                                    <?php for ($i = date('Y'); $i >= 2020; $i--): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($tahun == $i) ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-search me-1"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-0">Total Penimbangan</h6>
                                        <h3 class="mt-2"><?php echo $total_data; ?></h3>
                                    </div>
                                    <i class="bi bi-clipboard-data fs-1 opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-0">Jumlah Anak</h6>
                                        <h3 class="mt-2"><?php echo $jumlah_anak; ?></h3>
                                    </div>
                                    <i class="bi bi-people fs-1 opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-0">Rata-rata/Bulan</h6>
                                        <h3 class="mt-2"><?php echo $total_data > 0 ? round($total_data / 12, 1) : 0; ?></h3>
                                    </div>
                                    <i class="bi bi-calendar-month fs-1 opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-0">Terakhir</h6>
                                        <h6 class="mt-2">
                                            <?php if ($total_data > 0): ?>
                                            <?php 
                                            mysqli_data_seek($result, 0);
                                            $last = mysqli_fetch_assoc($result);
                                            echo date('d M Y', strtotime($last['tanggal']));
                                            ?>
                                            <?php else: ?>
                                            -
                                            <?php endif; ?>
                                        </h6>
                                    </div>
                                    <i class="bi bi-clock-history fs-1 opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tabel Riwayat -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center bg-success text-white">
                        <h6 class="mb-0">
                            <i class="bi bi-list-ul me-2"></i> 
                            Daftar Riwayat Penimbangan 
                            <?php if ($anak_id > 0): ?>
                            <small class="ms-2">(Data spesifik anak)</small>
                            <?php endif; ?>
                        </h6>
                        <span class="badge bg-light text-success"><?php echo $total_data; ?> data</span>
                    </div>
                    
                    <div class="card-body">
                        <?php if ($total_data > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Tanggal</th>
                                        <?php if ($anak_id == 0): ?>
                                        <th>Nama Anak</th>
                                        <?php endif; ?>
                                        <th>Berat (kg)</th>
                                        <th>Tinggi (cm)</th>
                                        <th>Lingkar Kepala</th>
                                        <th>Status Gizi</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    mysqli_data_seek($result, 0);
                                    $no = 1;
                                    while ($row = mysqli_fetch_assoc($result)): 
                                        // Hitung status gizi berdasarkan berat badan
                                        $status = 'Normal';
                                        $badge_class = 'success';
                                        
                                        if ($row['berat'] < 2.5) {
                                            $status = 'Kurang';
                                            $badge_class = 'warning';
                                        } elseif ($row['berat'] > 4.5) {
                                            $status = 'Lebih';
                                            $badge_class = 'danger';
                                        }
                                    ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td>
                                            <strong><?php echo date('d M Y', strtotime($row['tanggal'])); ?></strong><br>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($row['tanggal'])); ?></small>
                                        </td>
                                        
                                        <?php if ($anak_id == 0): ?>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['nama_balita']); ?></strong><br>
                                            <small class="text-muted">
                                                Usia: <?php 
                                                $usia = date_diff(date_create($row['tanggal_lahir']), date_create($row['tanggal']));
                                                echo $usia->format('%y') . ' thn ' . $usia->format('%m') . ' bln';
                                                ?>
                                            </small>
                                        </td>
                                        <?php endif; ?>
                                        
                                        <td>
                                            <span class="badge bg-primary p-2"><?php echo $row['berat']; ?> kg</span>
                                        </td>
                                        
                                        <td>
                                            <span class="badge bg-info p-2"><?php echo $row['tinggi']; ?> cm</span>
                                        </td>
                                        
                                        <td>
                                            <span class="badge bg-secondary p-2"><?php echo $row['lingkar_kepala']; ?> cm</span>
                                        </td>
                                        
                                        <td>
                                            <span class="badge bg-<?php echo $badge_class; ?> badge-status"><?php echo $status; ?></span>
                                        </td>
                                        
                                        <td>
                                            <?php if (!empty($row['catatan'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($row['catatan']); ?></small>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination atau info -->
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-2"></i>
                            Menampilkan <?php echo $total_data; ?> data penimbangan 
                            <?php if ($bulan > 0): ?>
                            pada bulan <?php echo $bulan_names[$bulan-1]; ?> 
                            <?php endif; ?>
                            <?php if ($tahun > 0): ?>
                            tahun <?php echo $tahun; ?>
                            <?php endif; ?>
                        </div>
                        
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-clipboard-x display-4 text-muted"></i>
                            <h5 class="mt-3 text-muted">Tidak ada data penimbangan</h5>
                            <p class="text-muted">Data akan muncul setelah anak ditimbang di posyandu</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>