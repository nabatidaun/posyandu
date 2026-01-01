<?php
// modules/orangtua/jadwal_imunisasi.php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'orangtua') {
    header('Location: ../../dashboard_router.php');
    exit();
}

$orangtua_id = $_SESSION['user_id'];

// Ambil semua anak orangtua
$query_anak = "SELECT id, nama, tanggal_lahir FROM balita WHERE orangtua_id = $orangtua_id ORDER BY tanggal_lahir";
$result_anak = mysqli_query($conn, $query_anak);
$jumlah_anak = mysqli_num_rows($result_anak);

// Parameter filter
$anak_id = isset($_GET['anak_id']) ? intval($_GET['anak_id']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : 'semua'; // semua, sudah, belum

$page_title = "Jadwal Imunisasi";
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Imunisasi - Posyandu Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { height: 100vh; position: fixed; top: 0; left: 0; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        main { margin-left: 16.66666667%; width: 83.33333333%; }
        @media (max-width: 767.98px) { .sidebar { position: static; height: auto; } main { margin-left: 0; width: 100%; } }
        .card { border-radius: 10px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .imunisasi-card { border-left: 4px solid; margin-bottom: 15px; }
        .imunisasi-card.sudah { border-left-color: #28a745; background-color: rgba(40, 167, 69, 0.05); }
        .imunisasi-card.belum { border-left-color: #dc3545; background-color: rgba(220, 53, 69, 0.05); }
        .imunisasi-card.akan { border-left-color: #ffc107; background-color: rgba(255, 193, 7, 0.05); }
        .progress { height: 10px; }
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
                        <i class="bi bi-heart-pulse me-2"></i> Jadwal Imunisasi
                    </h1>
                    <div class="btn-toolbar">
                        <a href="../../dashboard_orangtua.php" class="btn btn-outline-secondary btn-sm">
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
                <!-- Filter dan Statistik -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-body">
                                <form method="GET" class="row g-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Pilih Anak</label>
                                        <select name="anak_id" class="form-select" onchange="this.form.submit()">
                                            <option value="0">Semua Anak</option>
                                            <?php mysqli_data_seek($result_anak, 0); ?>
                                            <?php while($anak = mysqli_fetch_assoc($result_anak)): ?>
                                            <option value="<?php echo $anak['id']; ?>" <?php echo ($anak_id == $anak['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($anak['nama']); ?>
                                            </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-5">
                                        <label class="form-label">Status Imunisasi</label>
                                        <select name="status" class="form-select" onchange="this.form.submit()">
                                            <option value="semua" <?php echo ($status == 'semua') ? 'selected' : ''; ?>>Semua Status</option>
                                            <option value="sudah" <?php echo ($status == 'sudah') ? 'selected' : ''; ?>>Sudah Diberikan</option>
                                            <option value="belum" <?php echo ($status == 'belum') ? 'selected' : ''; ?>>Belum Diberikan</option>
                                            <option value="akan" <?php echo ($status == 'akan') ? 'selected' : ''; ?>>Akan Datang</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-2 d-flex align-items-end">
                                        <a href="?anak_id=<?php echo $anak_id; ?>&status=semua" class="btn btn-outline-secondary w-100">
                                            Reset
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">Cakupan Imunisasi</h6>
                                        <?php 
                                        // Hitung persentase imunisasi
                                        $total_imunisasi_wajib = 12; // Total imunisasi wajib
                                        $imunisasi_diberikan = 0;
                                        
                                        if ($anak_id > 0) {
                                            $query = "SELECT COUNT(*) as total FROM imunisasi WHERE balita_id = $anak_id";
                                            $result = mysqli_fetch_assoc(mysqli_query($conn, $query));
                                            $imunisasi_diberikan = $result['total'];
                                        } else {
                                            // Hitung untuk semua anak
                                            $query = "SELECT COUNT(*) as total FROM imunisasi i 
                                                     JOIN balita b ON i.balita_id = b.id 
                                                     WHERE b.orangtua_id = $orangtua_id";
                                            $result = mysqli_fetch_assoc(mysqli_query($conn, $query));
                                            $imunisasi_diberikan = $result['total'];
                                        }
                                        
                                        $persentase = ($imunisasi_diberikan / $total_imunisasi_wajib) * 100;
                                        ?>
                                        <div class="mt-2">
                                            <div class="progress bg-white bg-opacity-25">
                                                <div class="progress-bar bg-white" style="width: <?php echo $persentase; ?>%"></div>
                                            </div>
                                            <small><?php echo round($persentase, 1); ?>% (<?php echo $imunisasi_diberikan; ?>/<?php echo $total_imunisasi_wajib; ?>)</small>
                                        </div>
                                    </div>
                                    <i class="bi bi-heart-pulse fs-1 opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Data Imunisasi -->
                <div class="row">
                    <?php 
                    // Loop untuk setiap anak yang dipilih
                    $anak_to_process = [];
                    
                    if ($anak_id > 0) {
                        // Ambil data anak spesifik
                        $query = "SELECT * FROM balita WHERE id = $anak_id AND orangtua_id = $orangtua_id";
                        $result = mysqli_query($conn, $query);
                        if (mysqli_num_rows($result) > 0) {
                            $anak_to_process[] = mysqli_fetch_assoc($result);
                        }
                    } else {
                        // Ambil semua anak
                        mysqli_data_seek($result_anak, 0);
                        while ($anak = mysqli_fetch_assoc($result_anak)) {
                            $anak_to_process[] = $anak;
                        }
                    }
                    
                    foreach ($anak_to_process as $anak): 
                        $current_anak_id = $anak['id'];
                        
                        // Ambil semua jenis imunisasi
                        $query_jenis = "SELECT * FROM jenis_imunisasi ORDER BY usia_min";
                        $result_jenis = mysqli_query($conn, $query_jenis);
                        
                        // Ambil imunisasi yang sudah diberikan untuk anak ini
                        $query_sudah = "SELECT i.*, j.nama as jenis_nama, j.usia_min, j.usia_max 
                                       FROM imunisasi i 
                                       JOIN jenis_imunisasi j ON i.jenis_imunisasi_id = j.id 
                                       WHERE i.balita_id = $current_anak_id 
                                       ORDER BY i.tanggal";
                        $result_sudah = mysqli_query($conn, $query_sudah);
                        
                        // Buat array imunisasi sudah
                        $imunisasi_sudah = [];
                        while ($row = mysqli_fetch_assoc($result_sudah)) {
                            $imunisasi_sudah[$row['jenis_imunisasi_id']] = $row;
                        }
                    ?>
                    <div class="col-12 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center bg-info text-white">
                                <h6 class="mb-0">
                                    <i class="bi bi-person me-2"></i> <?php echo htmlspecialchars($anak['nama']); ?>
                                    <small class="ms-2">
                                        (Usia: <?php 
                                        $usia = date_diff(date_create($anak['tanggal_lahir']), date_create('now'));
                                        echo $usia->format('%y') . ' tahun ' . $usia->format('%m') . ' bulan';
                                        ?>)
                                    </small>
                                </h6>
                                <span class="badge bg-light text-info">
                                    <?php echo count($imunisasi_sudah); ?> dari <?php echo mysqli_num_rows($result_jenis); ?> imunisasi
                                </span>
                            </div>
                            
                            <div class="card-body">
                                <div class="row">
                                    <?php 
                                    mysqli_data_seek($result_jenis, 0);
                                    while ($jenis = mysqli_fetch_assoc($result_jenis)): 
                                        $status = 'belum';
                                        $card_class = 'belum';
                                        $badge_class = 'danger';
                                        $icon = 'bi-clock';
                                        $info = '';
                                        
                                        if (isset($imunisasi_sudah[$jenis['id']])) {
                                            $status = 'sudah';
                                            $card_class = 'sudah';
                                            $badge_class = 'success';
                                            $icon = 'bi-check-circle';
                                            $info = 'Diberikan: ' . date('d M Y', strtotime($imunisasi_sudah[$jenis['id']]['tanggal']));
                                        } else {
                                            // Cek apakah sudah waktunya imunisasi ini
                                            $usia_anak = date_diff(date_create($anak['tanggal_lahir']), date_create('now'));
                                            $usia_bulan = ($usia_anak->y * 12) + $usia_anak->m;
                                            
                                            if ($usia_bulan >= $jenis['usia_min'] && $usia_bulan <= $jenis['usia_max']) {
                                                $status = 'akan';
                                                $card_class = 'akan';
                                                $badge_class = 'warning';
                                                $icon = 'bi-calendar-check';
                                                $info = 'Usia tepat: ' . $jenis['usia_min'] . '-' . $jenis['usia_max'] . ' bulan';
                                            } elseif ($usia_bulan > $jenis['usia_max']) {
                                                $status = 'terlambat';
                                                $card_class = 'belum';
                                                $badge_class = 'danger';
                                                $icon = 'bi-exclamation-triangle';
                                                $info = 'Terlambat (usia ' . $jenis['usia_max'] . '+ bulan)';
                                            } else {
                                                $info = 'Usia ' . $jenis['usia_min'] . '-' . $jenis['usia_max'] . ' bulan';
                                            }
                                        }
                                        
                                        // Filter berdasarkan status yang dipilih
                                        if ($status != 'semua' && $status != $status && $status != 'akan') {
                                            continue;
                                        }
                                    ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="imunisasi-card <?php echo $card_class; ?> p-3">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($jenis['nama']); ?></h6>
                                                    <small class="text-muted"><?php echo $jenis['kode']; ?></small>
                                                </div>
                                                <span class="badge bg-<?php echo $badge_class; ?>">
                                                    <i class="bi <?php echo $icon; ?>"></i>
                                                </span>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <i class="bi bi-clock me-1"></i>
                                                    Usia: <?php echo $jenis['usia_min']; ?>-<?php echo $jenis['usia_max']; ?> bulan
                                                </small>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <i class="bi bi-droplet me-1"></i>
                                                    Dosis: <?php echo $jenis['dosis']; ?>
                                                </small>
                                            </div>
                                            
                                            <?php if (!empty($info)): ?>
                                            <div class="mt-2">
                                                <small><strong><?php echo $info; ?></strong></small>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($status == 'belum' || $status == 'terlambat'): ?>
                                            <div class="mt-2">
                                                <small class="text-danger">
                                                    <i class="bi bi-exclamation-circle me-1"></i>
                                                    Segera ke posyandu
                                                </small>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                            
                            <div class="card-footer bg-light">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <span class="badge bg-success rounded-pill p-2">
                                            <i class="bi bi-check-circle me-1"></i>
                                            <?php echo count($imunisasi_sudah); ?> Sudah
                                        </span>
                                    </div>
                                    <div class="col-4">
                                        <span class="badge bg-warning rounded-pill p-2">
                                            <i class="bi bi-calendar-check me-1"></i>
                                            <?php 
                                            // Hitung yang akan datang
                                            $akan_datang = 0;
                                            mysqli_data_seek($result_jenis, 0);
                                            while ($jenis = mysqli_fetch_assoc($result_jenis)) {
                                                if (!isset($imunisasi_sudah[$jenis['id']])) {
                                                    $usia_anak = date_diff(date_create($anak['tanggal_lahir']), date_create('now'));
                                                    $usia_bulan = ($usia_anak->y * 12) + $usia_anak->m;
                                                    if ($usia_bulan >= $jenis['usia_min'] && $usia_bulan <= $jenis['usia_max']) {
                                                        $akan_datang++;
                                                    }
                                                }
                                            }
                                            echo $akan_datang;
                                            ?> Akan
                                        </span>
                                    </div>
                                    <div class="col-4">
                                        <span class="badge bg-danger rounded-pill p-2">
                                            <i class="bi bi-clock me-1"></i>
                                            <?php 
                                            $total_jenis = mysqli_num_rows($result_jenis);
                                            echo $total_jenis - count($imunisasi_sudah) - $akan_datang;
                                            ?> Belum
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Informasi Penting -->
                <div class="card mt-4">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i> Informasi Penting tentang Imunisasi</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="alert alert-light">
                                    <h6><i class="bi bi-check-circle text-success me-2"></i> Manfaat Imunisasi</h6>
                                    <small>
                                        • Mencegah penyakit berbahaya<br>
                                        • Meningkatkan kekebalan tubuh<br>
                                        • Melindungi dari komplikasi
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-light">
                                    <h6><i class="bi bi-exclamation-triangle text-danger me-2"></i> Efek Samping</h6>
                                    <small>
                                        • Demam ringan (normal)<br>
                                        • Bengkak di area suntik<br>
                                        • Rewel beberapa jam (temporary)
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="bi bi-lightbulb me-2"></i> Tips:</h6>
                            <small>
                                • Bawa buku KIA saat imunisasi<br>
                                • Beri ASI sebelum/setelah imunisasi untuk bayi<br>
                                • Pantau suhu tubuh setelah imunisasi<br>
                                • Segera hubungi dokter jika demam tinggi (>38°C)
                            </small>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>