<?php
// modules/orangtua/jadwal_posyandu.php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'orangtua') {
    header('Location: ../../dashboard_router.php');
    exit();
}

$orangtua_id = $_SESSION['user_id'];
$nama_orangtua = $_SESSION['nama_lengkap'];

// Ambil semua anak untuk info
$query_anak = "SELECT COUNT(*) as total FROM balita WHERE orangtua_id = $orangtua_id";
$result_anak = mysqli_fetch_assoc(mysqli_query($conn, $query_anak));
$jumlah_anak = $result_anak['total'];

// Filter parameter
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('m');
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
$tipe = isset($_GET['tipe']) ? $_GET['tipe'] : 'semua';

// Query jadwal dengan filter
$where_conditions = ["tanggal >= CURDATE()"];
if ($bulan > 0) {
    $where_conditions[] = "MONTH(tanggal) = $bulan";
}
if ($tahun > 0) {
    $where_conditions[] = "YEAR(tanggal) = $tahun";
}
if ($tipe != 'semua') {
    $where_conditions[] = "tipe = '$tipe'";
}

$where_clause = implode(' AND ', $where_conditions);

$query_jadwal = "
    SELECT * FROM jadwal 
    WHERE $where_clause
    AND (peserta IN ('balita', 'semua') OR peserta LIKE '%balita%')
    ORDER BY tanggal, waktu
";

$result_jadwal = mysqli_query($conn, $query_jadwal);
$total_jadwal = mysqli_num_rows($result_jadwal);

// Statistik
$query_stats = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN tanggal = CURDATE() THEN 1 ELSE 0 END) as hari_ini,
        SUM(CASE WHEN tanggal = DATE_ADD(CURDATE(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as besok,
        SUM(CASE WHEN peserta = 'balita' THEN 1 ELSE 0 END) as khusus_balita
    FROM jadwal 
    WHERE tanggal >= CURDATE()
    AND (peserta IN ('balita', 'semua') OR peserta LIKE '%balita%')
";

$stats = mysqli_fetch_assoc(mysqli_query($conn, $query_stats));

$page_title = "Jadwal Posyandu";
include '../../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Posyandu - Posyandu Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #28a745;
            --warning-color: #f59e0b;
        }
        
        body { 
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        .page-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), #20c997);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(40, 167, 69, 0.2);
        }
        
        .jadwal-card {
            background: white;
            border-radius: 12px;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .jadwal-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.12);
        }
        
        .jadwal-card.today {
            border-left: 5px solid var(--primary-color);
        }
        
        .jadwal-card.tomorrow {
            border-left: 5px solid var(--warning-color);
        }
        
        .jadwal-date {
            background: linear-gradient(135deg, var(--primary-color), #20c997);
            color: white;
            padding: 15px;
            text-align: center;
            min-width: 80px;
        }
        
        .jadwal-date .day {
            font-size: 24px;
            font-weight: bold;
            line-height: 1;
        }
        
        .jadwal-date .month {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .badge-jadwal {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .stat-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .stat-box:hover {
            transform: translateY(-3px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            line-height: 1;
        }
        
        .calendar-view {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .calendar-day {
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        
        .calendar-day.has-jadwal {
            background: rgba(40, 167, 69, 0.1);
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .calendar-day.today {
            background: var(--primary-color);
            color: white;
        }
        
        .info-panel {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 25px;
            margin-top: 30px;
        }
        
        .filter-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
    <div class="page-container">
        <!-- Header -->
        <div class="header-section">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h2 fw-bold mb-2">
                        <i class="bi bi-calendar-event me-2"></i> Jadwal Posyandu
                    </h1>
                    <p class="mb-0 opacity-90">Informasi jadwal kegiatan posyandu terbaru</p>
                </div>
                <div class="text-end">
                    <div class="badge bg-white text-success fs-6 mb-2"><?php echo date('d F Y'); ?></div>
                    <br>
                    <a href="../../dashboard_orangtua.php" class="btn btn-light btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Statistik -->
        <div class="row mb-4">
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                    <small class="text-muted">Total Jadwal Mendatang</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-box">
                    <div class="stat-number" style="color: var(--primary-color);"><?php echo $stats['hari_ini'] ?? 0; ?></div>
                    <small class="text-muted">Hari Ini</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-box">
                    <div class="stat-number" style="color: var(--warning-color);"><?php echo $stats['besok'] ?? 0; ?></div>
                    <small class="text-muted">Besok</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-box">
                    <div class="stat-number" style="color: #667eea;"><?php echo $stats['khusus_balita'] ?? 0; ?></div>
                    <small class="text-muted">Khusus Balita</small>
                </div>
            </div>
        </div>
        
        <!-- Filter -->
        <div class="filter-card">
            <h5 class="mb-3"><i class="bi bi-funnel me-2"></i> Filter Jadwal</h5>
            <form method="GET" class="row g-3">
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
                        <?php for ($i = date('Y'); $i <= date('Y') + 1; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo ($tahun == $i) ? 'selected' : ''; ?>>
                            <?php echo $i; ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Tipe Kegiatan</label>
                    <select name="tipe" class="form-select">
                        <option value="semua" <?php echo ($tipe == 'semua') ? 'selected' : ''; ?>>Semua Tipe</option>
                        <option value="penimbangan" <?php echo ($tipe == 'penimbangan') ? 'selected' : ''; ?>>Penimbangan</option>
                        <option value="imunisasi" <?php echo ($tipe == 'imunisasi') ? 'selected' : ''; ?>>Imunisasi</option>
                        <option value="kegiatan" <?php echo ($tipe == 'kegiatan') ? 'selected' : ''; ?>>Kegiatan Lain</option>
                    </select>
                </div>
                
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-search me-1"></i> Terapkan Filter
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Daftar Jadwal -->
        <div class="row">
            <div class="col-lg-8">
                <h4 class="mb-3">
                    Daftar Jadwal
                    <?php if ($total_jadwal > 0): ?>
                    <span class="badge bg-success ms-2"><?php echo $total_jadwal; ?> jadwal</span>
                    <?php endif; ?>
                </h4>
                
                <?php if ($total_jadwal > 0): ?>
                    <?php while($jadwal = mysqli_fetch_assoc($result_jadwal)): 
                        $is_today = date('Y-m-d', strtotime($jadwal['tanggal'])) == date('Y-m-d');
                        $is_tomorrow = date('Y-m-d', strtotime($jadwal['tanggal'])) == date('Y-m-d', strtotime('+1 day'));
                        $card_class = '';
                        
                        if ($is_today) $card_class = 'today';
                        elseif ($is_tomorrow) $card_class = 'tomorrow';
                        
                        $tipe_badge = [
                            'penimbangan' => ['color' => 'success', 'icon' => 'bi-clipboard-data'],
                            'imunisasi' => ['color' => 'danger', 'icon' => 'bi-heart-pulse'],
                            'kegiatan' => ['color' => 'info', 'icon' => 'bi-calendar-check'],
                            'senam_lansia' => ['color' => 'warning', 'icon' => 'bi-activity'],
                            'lainnya' => ['color' => 'secondary', 'icon' => 'bi-calendar']
                        ][$jadwal['tipe'] ?? 'kegiatan'] ?? ['color' => 'secondary', 'icon' => 'bi-calendar'];
                    ?>
                    <div class="jadwal-card <?php echo $card_class; ?>">
                        <div class="row g-0">
                            <div class="col-md-2">
                                <div class="jadwal-date">
                                    <div class="day"><?php echo date('d', strtotime($jadwal['tanggal'])); ?></div>
                                    <div class="month"><?php echo date('M', strtotime($jadwal['tanggal'])); ?></div>
                                    <div class="year small mt-1"><?php echo date('Y', strtotime($jadwal['tanggal'])); ?></div>
                                </div>
                            </div>
                            <div class="col-md-10">
                                <div class="p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h5 class="mb-1"><?php echo htmlspecialchars($jadwal['judul']); ?></h5>
                                            <div class="mb-2">
                                                <span class="badge bg-<?php echo $tipe_badge['color']; ?> badge-jadwal me-2">
                                                    <i class="bi <?php echo $tipe_badge['icon']; ?> me-1"></i>
                                                    <?php echo ucfirst($jadwal['tipe']); ?>
                                                </span>
                                                <span class="badge bg-light text-dark badge-jadwal">
                                                    <i class="bi bi-people me-1"></i>
                                                    <?php echo $jadwal['peserta']; ?>
                                                </span>
                                            </div>
                                        </div>
                                        <?php if ($is_today): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-star-fill me-1"></i> Hari Ini
                                        </span>
                                        <?php elseif ($is_tomorrow): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-alarm me-1"></i> Besok
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-clock text-primary me-2"></i>
                                                <span><?php echo date('H:i', strtotime($jadwal['waktu'])); ?></span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-geo-alt text-primary me-2"></i>
                                                <span><?php echo htmlspecialchars($jadwal['lokasi']); ?></span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <?php if (!empty($jadwal['deskripsi'])): ?>
                                            <p class="mb-0 text-muted small"><?php echo htmlspecialchars($jadwal['deskripsi']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($is_today || $is_tomorrow): ?>
                                    <div class="alert alert-success alert-dismissible fade show mt-2 mb-0 py-2" role="alert">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <small>
                                            <strong>Pengingat:</strong> 
                                            <?php if ($is_today): ?>
                                            Jangan lupa datang ke posyandu hari ini!
                                            <?php else: ?>
                                            Persiapkan keperluan untuk besok.
                                            <?php endif; ?>
                                            Bawa buku KIA dan perlengkapan anak.
                                        </small>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    
                    <!-- Pagination atau info -->
                    <div class="alert alert-info mt-3">
                        <i class="bi bi-info-circle me-2"></i>
                        Menampilkan <?php echo $total_jadwal; ?> jadwal 
                        <?php if ($bulan > 0): ?>
                        pada bulan <?php echo $bulan_names[$bulan-1]; ?> 
                        <?php endif; ?>
                        <?php if ($tahun > 0): ?>
                        tahun <?php echo $tahun; ?>
                        <?php endif; ?>
                    </div>
                    
                <?php else: ?>
                <div class="text-center py-5">
                    <div class="mb-4">
                        <i class="bi bi-calendar-x display-1 text-muted opacity-50"></i>
                    </div>
                    <h4 class="text-muted mb-3">Tidak ada jadwal</h4>
                    <p class="text-muted mb-4">
                        Tidak ada jadwal posyandu yang sesuai dengan filter yang dipilih.
                        Coba filter lain atau hubungi posyandu untuk informasi lebih lanjut.
                    </p>
                    <a href="?bulan=0&tahun=<?php echo date('Y'); ?>&tipe=semua" class="btn btn-success">
                        <i class="bi bi-arrow-clockwise me-2"></i> Tampilkan Semua Jadwal
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar Info -->
            <div class="col-lg-4">
                <!-- Kalender Mini -->
                <div class="calendar-view mb-4">
                    <h5 class="mb-3"><i class="bi bi-calendar3 me-2"></i> Kalender</h5>
                    <?php
                    $current_month = date('n');
                    $current_year = date('Y');
                    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $current_month, $current_year);
                    $first_day = date('N', strtotime("$current_year-$current_month-01"));
                    
                    // Ambil hari-hari yang ada jadwal
                    $hari_berjadwal = [];
                    $query_hari = "SELECT DAY(tanggal) as hari FROM jadwal 
                                WHERE MONTH(tanggal) = $current_month 
                                AND YEAR(tanggal) = $current_year
                                AND (peserta IN ('balita', 'semua') OR peserta LIKE '%balita%')";
                    $result_hari = mysqli_query($conn, $query_hari);
                    while ($row = mysqli_fetch_assoc($result_hari)) {
                        $hari_berjadwal[] = $row['hari'];
                    }
                    ?>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0"><?php echo $bulan_names[$current_month-1]; ?> <?php echo $current_year; ?></h6>
                            <span class="badge bg-success"><?php echo count($hari_berjadwal); ?> hari ada jadwal</span>
                        </div>
                        
                        <div class="row text-center mb-2">
                            <?php 
                            $hari_singkat = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
                            foreach ($hari_singkat as $hari): 
                            ?>
                            <div class="col p-1">
                                <small class="text-muted fw-bold"><?php echo $hari; ?></small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="row">
                            <?php 
                            /* Spacer untuk hari pertama - FIXED: ganti // dengan */
                            for ($i = 1; $i < $first_day; $i++): 
                            ?>
                            <div class="col p-1">
                                <div class="calendar-day"></div>
                            </div>
                            <?php endfor; ?>
                            
                            <?php
                            // Tanggal
                            for ($day = 1; $day <= $days_in_month; $day++): 
                                $is_today = ($day == date('j') && $current_month == date('n'));
                                $has_jadwal = in_array($day, $hari_berjadwal);
                                $day_class = $is_today ? 'today' : ($has_jadwal ? 'has-jadwal' : '');
                            ?>
                            <div class="col p-1">
                                <div class="calendar-day <?php echo $day_class; ?>">
                                    <small><?php echo $day; ?></small>
                                    <?php if ($has_jadwal && !$is_today): ?>
                                    <div class="mt-1">
                                        <i class="bi bi-circle-fill" style="font-size: 6px; color: var(--primary-color);"></i>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php 
                            // Pindah baris setiap 7 hari
                            if (($first_day + $day - 1) % 7 == 0) {
                                echo '</div><div class="row">';
                            }
                            endfor; 
                            ?>
                        </div>
                    </div>
                </div>
                
                <!-- Info Penting -->
                <div class="info-panel">
                    <h5 class="mb-3"><i class="bi bi-info-circle me-2"></i> Informasi Penting</h5>
                    
                    <div class="mb-3">
                        <h6><i class="bi bi-check-circle me-2"></i> Yang Harus Dibawa:</h6>
                        <ul class="small mb-0">
                            <li>Buku KIA / KMS</li>
                            <li>Kartu Keluarga (fotokopi)</li>
                            <li>Masker untuk orangtua & anak</li>
                            <li>Perlengkapan pribadi anak</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <h6><i class="bi bi-clock me-2"></i> Jam Layanan:</h6>
                        <p class="small mb-0">Senin - Jumat: 08.00 - 12.00 WIB</p>
                        <p class="small mb-0">Sabtu: 08.00 - 11.00 WIB</p>
                    </div>
                    
                    <div>
                        <h6><i class="bi bi-telephone me-2"></i> Kontak Darurat:</h6>
                        <p class="small mb-0">Posyandu Melati: (021) 1234567</p>
                        <p class="small mb-0">Bidan: 0812-3456-7890</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <footer class="mt-5 pt-4 border-top text-center">
            <p class="text-muted small">
                &copy; <?php echo date('Y'); ?> Sistem Posyandu Digital | 
                Informasi jadwal dapat berubah sewaktu-waktu. Hubungi posyandu untuk konfirmasi.
            </p>
        </footer>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Highlight filter yang aktif
        document.addEventListener('DOMContentLoaded', function() {
            const params = new URLSearchParams(window.location.search);
            if (params.toString()) {
                document.querySelector('form').classList.add('was-validated');
            }
        });
    </script>
</body>
</html>