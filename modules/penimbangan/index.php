<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$page_title = "Data Penimbangan";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Filter
$filter_balita = isset($_GET['balita_id']) ? (int)$_GET['balita_id'] : 0;
$filter_bulan = isset($_GET['bulan']) ? clean_input($_GET['bulan']) : date('Y-m');

// Query dengan filter
$query = "SELECT p.*, b.nama as nama_balita, b.tanggal_lahir 
          FROM penimbangan p 
          JOIN balita b ON p.balita_id = b.id 
          WHERE 1=1";

if ($filter_balita > 0) {
    $query .= " AND p.balita_id = $filter_balita";
}

if (!empty($filter_bulan)) {
    $query .= " AND DATE_FORMAT(p.tanggal, '%Y-%m') = '$filter_bulan'";
}

$query .= " ORDER BY p.tanggal DESC";

$result = mysqli_query($conn, $query);
$total_data = mysqli_num_rows($result);

// Ambil daftar balita untuk filter
$query_balita = "SELECT id, nama FROM balita ORDER BY nama";
$result_balita = mysqli_query($conn, $query_balita);

// Hitung statistik
$query_stats = "SELECT 
                COUNT(DISTINCT balita_id) as total_balita,
                AVG(berat) as rata_berat,
                AVG(tinggi) as rata_tinggi,
                MAX(berat) as max_berat,
                MIN(berat) as min_berat
                FROM penimbangan";
                
if (!empty($filter_bulan)) {
    $query_stats .= " WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$filter_bulan'";
}

$result_stats = mysqli_query($conn, $query_stats);
$stats = mysqli_fetch_assoc($result_stats);
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-clipboard-data"></i> Data Penimbangan</h2>
        <a href="create.php" class="btn btn-posyandu">
            <i class="bi bi-plus-circle"></i> Input Penimbangan
        </a>
    </div>

    <!-- Statistik -->
    <div class="row mb-4">
        <div class="col-md-2 col-6">
            <div class="card bg-primary text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Total Data</h6>
                    <h4 class="mb-0"><?php echo $total_data; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6">
            <div class="card bg-info text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Balita Ditimbang</h6>
                    <h4 class="mb-0"><?php echo $stats['total_balita'] ?? 0; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6">
            <div class="card bg-success text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Rata Berat</h6>
                    <h4 class="mb-0"><?php echo number_format($stats['rata_berat'] ?? 0, 2); ?> kg</h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6">
            <div class="card bg-warning text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Rata Tinggi</h6>
                    <h4 class="mb-0"><?php echo number_format($stats['rata_tinggi'] ?? 0, 2); ?> cm</h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6">
            <div class="card bg-danger text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Max Berat</h6>
                    <h4 class="mb-0"><?php echo number_format($stats['max_berat'] ?? 0, 2); ?> kg</h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6">
            <div class="card bg-dark text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Min Berat</h6>
                    <h4 class="mb-0"><?php echo number_format($stats['min_berat'] ?? 0, 2); ?> kg</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card card-posyandu mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Data</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Pilih Balita</label>
                    <select class="form-select" name="balita_id">
                        <option value="">Semua Balita</option>
                        <?php while ($balita = mysqli_fetch_assoc($result_balita)): ?>
                        <option value="<?php echo $balita['id']; ?>" 
                            <?php echo ($filter_balita == $balita['id']) ? 'selected' : ''; ?>>
                            <?php echo $balita['nama']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Bulan</label>
                    <input type="month" class="form-control" name="bulan" value="<?php echo $filter_bulan; ?>">
                </div>
                
                <div class="col-md-3 d-flex align-items-end">
                    <div class="d-grid gap-2 w-100">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Data -->
    <div class="card card-posyandu">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Penimbangan</h5>
            <div>
                <a href="chart.php<?php echo $filter_balita ? '?balita_id='.$filter_balita : ''; ?>" class="btn btn-sm btn-info">
                    <i class="bi bi-graph-up"></i> Lihat Grafik
                </a>
                <button class="btn btn-sm btn-success" onclick="exportToExcel()">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </button>
            </div>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-posyandu table-hover mb-0" id="dataTable">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Tanggal</th>
                            <th>Nama Balita</th>
                            <th>Usia</th>
                            <th>Berat (kg)</th>
                            <th>Tinggi (cm)</th>
                            <th>Status Gizi</th>
                            <th>Catatan</th>
                            <th width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_data > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                // Hitung umur saat penimbangan
                                $tgl_lahir = new DateTime($row['tanggal_lahir']);
                                $tgl_timbang = new DateTime($row['tanggal']);
                                $usia = $tgl_lahir->diff($tgl_timbang);
                                $usia_bulan = ($usia->y * 12) + $usia->m;
                                
                                // Tentukan status gizi (standar WHO sederhana)
                                $status_gizi = getStatusGizi($row['berat'], $usia_bulan, $row['jenis_kelamin'] ?? 'L');
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></strong><br>
                                    <small class="text-muted"><?php echo date('H:i', strtotime($row['tanggal'])); ?></small>
                                </td>
                                <td>
                                    <a href="../balita/detail.php?id=<?php echo $row['balita_id']; ?>" class="text-decoration-none">
                                        <?php echo $row['nama_balita']; ?>
                                    </a><br>
                                    <small class="text-muted">ID: <?php echo $row['balita_id']; ?></small>
                                </td>
                                <td>
                                    <?php echo $usia_bulan; ?> bln<br>
                                    <small class="text-muted"><?php echo $usia->y; ?>th <?php echo $usia->m; ?>bln</small>
                                </td>
                                <td>
                                    <span class="badge bg-primary p-2" style="font-size: 1em;">
                                        <?php echo $row['berat']; ?> kg
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-info p-2" style="font-size: 1em;">
                                        <?php echo $row['tinggi']; ?> cm
                                    </span>
                                </td>
                                <td>
                                    <?php echo $status_gizi['badge']; ?>
                                </td>
                                <td>
                                    <small><?php echo substr($row['catatan'], 0, 30); ?>
                                    <?php echo (strlen($row['catatan']) > 30) ? '...' : ''; ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-delete" title="Hapus" onclick="return confirm('Yakin hapus data ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-clipboard-x display-1"></i>
                                        <h5>Tidak ada data penimbangan</h5>
                                        <p>Silakan input data penimbangan terlebih dahulu</p>
                                        <a href="create.php" class="btn btn-posyandu">Input Penimbangan</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Function untuk export ke Excel
function exportToExcel() {
    const table = document.getElementById('dataTable');
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length; j++) {
            // Hapus tag HTML dan ambil teks saja
            let text = cols[j].innerText.replace(/\n/g, ' ').trim();
            row.push('"' + text + '"');
        }
        csv.push(row.join(','));
    }
    
    // Download file
    let csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
    let downloadLink = document.createElement('a');
    downloadLink.download = 'data_penimbangan_<?php echo date('Y-m-d'); ?>.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php 
// Function untuk menentukan status gizi (sederhana)
function getStatusGizi($berat, $usia_bulan, $jenis_kelamin) {
    // Standar sederhana (bisa diganti dengan standar WHO yang lebih akurat)
    if ($usia_bulan <= 0) return ['status' => 'Baru Lahir', 'badge' => '<span class="badge bg-secondary">Baru Lahir</span>'];
    
    // Berat normal untuk usia (standar sangat sederhana)
    $berat_normal_min = 2.5 + ($usia_bulan * 0.5); // Rumus sederhana
    $berat_normal_max = 3.5 + ($usia_bulan * 0.7);
    
    if ($berat < $berat_normal_min * 0.8) {
        return ['status' => 'Kurus', 'badge' => '<span class="badge bg-danger">Kurus</span>'];
    } elseif ($berat < $berat_normal_min) {
        return ['status' => 'Kurang', 'badge' => '<span class="badge bg-warning">Kurang</span>'];
    } elseif ($berat <= $berat_normal_max) {
        return ['status' => 'Normal', 'badge' => '<span class="badge bg-success">Normal</span>'];
    } elseif ($berat <= $berat_normal_max * 1.2) {
        return ['status' => 'Berlebih', 'badge' => '<span class="badge bg-warning">Berlebih</span>'];
    } else {
        return ['status' => 'Obesitas', 'badge' => '<span class="badge bg-danger">Obesitas</span>'];
    }
}

include '../../includes/footer.php'; 
?>