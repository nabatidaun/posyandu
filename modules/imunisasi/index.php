<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Check role access
$allowed_roles = ['admin', 'kader']; // Sesuaikan per module
checkRole($allowed_roles);

$page_title = "Data Imunisasi";
$dashboard_page = false; // Bukan halaman dashboard

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';

// Filter
$filter_balita = isset($_GET['balita_id']) ? (int)$_GET['balita_id'] : 0;
$filter_jenis = isset($_GET['jenis']) ? clean_input($_GET['jenis']) : '';
$filter_bulan = isset($_GET['bulan']) ? clean_input($_GET['bulan']) : date('Y-m');

// Query dengan filter
$query = "SELECT i.*, b.nama as nama_balita, b.tanggal_lahir, 
          j.nama as nama_jenis, j.kode as kode_jenis
          FROM imunisasi i 
          JOIN balita b ON i.balita_id = b.id 
          LEFT JOIN jenis_imunisasi j ON i.jenis_imunisasi_id = j.id 
          WHERE 1=1";

if ($filter_balita > 0) {
    $query .= " AND i.balita_id = $filter_balita";
}

if (!empty($filter_jenis)) {
    $query .= " AND i.jenis_imunisasi_id = '$filter_jenis'";
}

if (!empty($filter_bulan)) {
    $query .= " AND DATE_FORMAT(i.tanggal, '%Y-%m') = '$filter_bulan'";
}

$query .= " ORDER BY i.tanggal DESC";

$result = mysqli_query($conn, $query);
$total_data = mysqli_num_rows($result);

// Ambil daftar balita untuk filter
$query_balita = "SELECT id, nama FROM balita ORDER BY nama";
$result_balita = mysqli_query($conn, $query_balita);

// Ambil daftar jenis imunisasi
$query_jenis = "SELECT id, kode, nama FROM jenis_imunisasi ORDER BY usia_min";
$result_jenis = mysqli_query($conn, $query_jenis);

// Hitung statistik
$query_stats = "SELECT 
                COUNT(DISTINCT balita_id) as total_balita,
                COUNT(*) as total_imunisasi,
                COUNT(DISTINCT jenis) as total_jenis
                FROM imunisasi";
                
if (!empty($filter_bulan)) {
    $query_stats .= " WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$filter_bulan'";
}

$result_stats = mysqli_query($conn, $query_stats);
$stats = mysqli_fetch_assoc($result_stats);
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-heart-pulse"></i> Data Imunisasi</h2>
        <div>
            <a href="jadwal.php" class="btn btn-info">
                <i class="bi bi-calendar-check"></i> Jadwal
            </a>
            <a href="create.php" class="btn btn-posyandu">
                <i class="bi bi-plus-circle"></i> Input Imunisasi
            </a>
        </div>
    </div>

    <!-- Statistik -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card bg-primary text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Total Imunisasi</h6>
                    <h4 class="mb-0"><?php echo $total_data; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6">
            <div class="card bg-info text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Balita Divaksin</h6>
                    <h4 class="mb-0"><?php echo $stats['total_balita'] ?? 0; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6">
            <div class="card bg-success text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Jenis Vaksin</h6>
                    <h4 class="mb-0"><?php echo $stats['total_jenis'] ?? 0; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6">
            <div class="card bg-warning text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Bulan Ini</h6>
                    <h4 class="mb-0">
                        <?php 
                        $query_bulan = "SELECT COUNT(*) as total FROM imunisasi 
                                       WHERE DATE_FORMAT(tanggal, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
                        $result_bulan = mysqli_query($conn, $query_bulan);
                        $bulan_ini = mysqli_fetch_assoc($result_bulan)['total'];
                        echo $bulan_ini;
                        ?>
                    </h4>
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
                <div class="col-md-4">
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
                
                <div class="col-md-3">
                    <label class="form-label">Jenis Imunisasi</label>
                    <select class="form-select" name="jenis">
                        <option value="">Semua Jenis</option>
                        <?php 
                        mysqli_data_seek($result_jenis, 0); // Reset pointer
                        while ($jenis = mysqli_fetch_assoc($result_jenis)): 
                        ?>
                        <option value="<?php echo $jenis['id']; ?>" 
                            <?php echo ($filter_jenis == $jenis['id']) ? 'selected' : ''; ?>>
                            <?php echo $jenis['kode']; ?> - <?php echo $jenis['nama']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Bulan</label>
                    <input type="month" class="form-control" name="bulan" value="<?php echo $filter_bulan; ?>">
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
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
            <h5 class="mb-0">Daftar Imunisasi</h5>
            <div>
                <a href="reminder.php" class="btn btn-sm btn-warning">
                    <i class="bi bi-bell"></i> Pengingat
                </a>
                <button class="btn btn-sm btn-success" onclick="exportToExcel()">
                    <i class="bi bi-file-earmark-excel"></i> Export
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
                            <th>Balita</th>
                            <th>Jenis Imunisasi</th>
                            <th>Dosis</th>
                            <th>Batch No.</th>
                            <th>Dokter</th>
                            <th>Keterangan</th>
                            <th width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_data > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                // Tentukan warna badge berdasarkan jenis imunisasi
                                $badge_color = getBadgeColor($row['kode_jenis'] ?? '');
                                $usia_saat_vaksin = getUsiaSaatVaksin($row['tanggal_lahir'], $row['tanggal']);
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
                                    <small class="text-muted">Usia: <?php echo $usia_saat_vaksin; ?></small>
                                </td>
                                <td>
                                    <span class="badge <?php echo $badge_color; ?> mb-1">
                                        <?php echo $row['kode_jenis'] ?? $row['jenis']; ?>
                                    </span><br>
                                    <small><?php echo $row['nama_jenis'] ?? $row['jenis']; ?></small>
                                </td>
                                <td>
                                    <?php echo $row['dosis'] ?? '-'; ?>
                                </td>
                                <td>
                                    <code><?php echo $row['batch_number'] ?? '-'; ?></code>
                                </td>
                                <td>
                                    <?php echo $row['dokter'] ?? 'Bidan'; ?>
                                </td>
                                <td>
                                    <small><?php echo substr($row['keterangan'], 0, 30); ?>
                                    <?php echo (strlen($row['keterangan']) > 30) ? '...' : ''; ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-delete" 
                                           title="Hapus" onclick="return confirm('Yakin hapus data imunisasi ini?')">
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
                                        <i class="bi bi-heart display-1"></i>
                                        <h5>Tidak ada data imunisasi</h5>
                                        <p>Silakan input data imunisasi terlebih dahulu</p>
                                        <a href="create.php" class="btn btn-posyandu">Input Imunisasi</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Summary -->
        <?php if ($total_data > 0): ?>
        <div class="card-footer">
            <div class="row">
                <div class="col-md-6">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i> Menampilkan <?php echo $total_data; ?> data imunisasi
                    </small>
                </div>
                <div class="col-md-6 text-end">
                    <div class="chart-legend">
                        <div class="legend-item">
                            <div class="legend-color bg-primary"></div>
                            <span>Wajib</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color bg-success"></div>
                            <span>Booster</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color bg-info"></div>
                            <span>Tambahan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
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
    downloadLink.download = 'data_imunisasi_<?php echo date('Y-m-d'); ?>.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php 
// Function untuk warna badge
function getBadgeColor($kode) {
    $kode = strtoupper($kode);
    if (strpos($kode, 'BOOSTER') !== false || $kode == 'MMR') {
        return 'bg-success';
    } elseif (in_array($kode, ['HB0', 'BCG', 'DPT', 'POLIO', 'CAMPAK'])) {
        return 'bg-primary';
    } else {
        return 'bg-info';
    }
}

// Function untuk hitung usia saat vaksin
function getUsiaSaatVaksin($tanggal_lahir, $tanggal_vaksin) {
    if (!$tanggal_lahir || !$tanggal_vaksin) return '-';
    
    $lahir = new DateTime($tanggal_lahir);
    $vaksin = new DateTime($tanggal_vaksin);
    $usia = $lahir->diff($vaksin);
    
    if ($usia->y > 0) {
        return $usia->y . ' thn ' . $usia->m . ' bln';
    } else {
        return $usia->m . ' bln ' . $usia->d . ' hr';
    }
}

include __DIR__ . '/../../includes/footer.php'; 
?>