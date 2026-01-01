<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek akses - hanya admin & kader yang bisa akses
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    $_SESSION['error'] = "Akses ditolak! Hanya admin dan kader yang dapat mengakses.";
    header('Location: ../../dashboard.php');
    exit();
}

$page_title = "Data Lansia";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Search & Filter
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$status = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$jenis_kelamin = isset($_GET['jk']) ? clean_input($_GET['jk']) : '';

// Query dengan filter
$query = "SELECT * FROM lansia WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (nama LIKE '%$search%' OR nik LIKE '%$search%' OR alamat LIKE '%$search%')";
}

if (!empty($status) && in_array($status, ['Sehat', 'Rentan', 'Sakit'])) {
    $query .= " AND status = '$status'";
}

if (!empty($jenis_kelamin) && in_array($jenis_kelamin, ['L', 'P'])) {
    $query .= " AND jenis_kelamin = '$jenis_kelamin'";
}

$query .= " ORDER BY nama ASC";

$result = mysqli_query($conn, $query);
$total_data = mysqli_num_rows($result);

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$query .= " LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

// Hitung statistik
$query_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Sehat' THEN 1 ELSE 0 END) as sehat,
    SUM(CASE WHEN status = 'Rentan' THEN 1 ELSE 0 END) as rentan,
    SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) as sakit,
    SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) as laki,
    SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) as perempuan
    FROM lansia";

$result_stats = mysqli_query($conn, $query_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Hitung rata-rata usia
$query_usia = "SELECT AVG(TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE())) as avg_age FROM lansia";
$result_usia = mysqli_query($conn, $query_usia);
$avg_age = mysqli_fetch_assoc($result_usia)['avg_age'];
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-people-fill"></i> Data Lansia</h2>
        <a href="create.php" class="btn btn-posyandu">
            <i class="bi bi-person-plus"></i> Tambah Lansia
        </a>
    </div>

    <!-- Statistik -->
    <div class="row mb-4">
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Total</h6>
                    <h4 class="mb-0"><?php echo $stats['total']; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Sehat</h6>
                    <h4 class="mb-0"><?php echo $stats['sehat']; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Rentan</h6>
                    <h4 class="mb-0"><?php echo $stats['rentan']; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Sakit</h6>
                    <h4 class="mb-0"><?php echo $stats['sakit']; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Laki-laki</h6>
                    <h4 class="mb-0"><?php echo $stats['laki']; ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-2 col-6 mb-3">
            <div class="card bg-secondary text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Perempuan</h6>
                    <h4 class="mb-0"><?php echo $stats['perempuan']; ?></h4>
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
                    <label class="form-label">Cari (Nama/NIK/Alamat)</label>
                    <input type="text" class="form-control" name="search" value="<?php echo $search; ?>" 
                           placeholder="Cari nama, NIK, atau alamat...">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Status Kesehatan</label>
                    <select class="form-select" name="status">
                        <option value="">Semua Status</option>
                        <option value="Sehat" <?php echo ($status == 'Sehat') ? 'selected' : ''; ?>>Sehat</option>
                        <option value="Rentan" <?php echo ($status == 'Rentan') ? 'selected' : ''; ?>>Rentan</option>
                        <option value="Sakit" <?php echo ($status == 'Sakit') ? 'selected' : ''; ?>>Sakit</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Jenis Kelamin</label>
                    <select class="form-select" name="jk">
                        <option value="">Semua</option>
                        <option value="L" <?php echo ($jenis_kelamin == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo ($jenis_kelamin == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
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
            <h5 class="mb-0">Daftar Lansia</h5>
            <div>
                <span class="badge bg-primary"><?php echo $total_data; ?> Data</span>
                <button class="btn btn-sm btn-success ms-2" onclick="exportToExcel()">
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
                            <th>NIK</th>
                            <th>Nama Lansia</th>
                            <th>TTL</th>
                            <th>Usia</th>
                            <th>Jenis Kelamin</th>
                            <th>Status</th>
                            <th>Kontak</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_data > 0): ?>
                            <?php $no = ($page - 1) * $limit + 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                // Hitung usia
                                $tgl_lahir = new DateTime($row['tanggal_lahir']);
                                $today = new DateTime();
                                $usia = $today->diff($tgl_lahir);
                                $usia_tahun = $usia->y;
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo $row['nik']; ?></strong></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-warning text-white rounded-circle d-flex align-items-center justify-content-center me-2" 
                                             style="width: 36px; height: 36px;">
                                            <?php echo strtoupper(substr($row['nama'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <strong><?php echo $row['nama']; ?></strong><br>
                                            <small class="text-muted">ID: <?php echo $row['id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($row['tanggal_lahir'])); ?><br>
                                    <small class="text-muted">
                                        <?php 
                                        $kota = ''; // Bisa ditambahkan field kota lahir jika ada
                                        echo $kota ?: 'Tempat lahir';
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo $usia_tahun; ?> tahun
                                    </span><br>
                                    <small class="text-muted">
                                        <?php echo $usia->m; ?> bulan
                                    </small>
                                </td>
                                <td>
                                    <span class="badge <?php echo ($row['jenis_kelamin'] == 'L') ? 'bg-info' : 'bg-warning'; ?>">
                                        <i class="bi bi-<?php echo ($row['jenis_kelamin'] == 'L') ? 'gender-male' : 'gender-female'; ?>"></i>
                                        <?php echo ($row['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $status_badge = [
                                        'Sehat' => ['bg-success', 'Sehat'],
                                        'Rentan' => ['bg-warning', 'Rentan'],
                                        'Sakit' => ['bg-danger', 'Sakit']
                                    ];
                                    $badge = $status_badge[$row['status']] ?? ['bg-secondary', 'Tidak Diketahui'];
                                    ?>
                                    <span class="badge <?php echo $badge[0]; ?>">
                                        <?php echo $badge[1]; ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo $row['no_telepon'] ?: '-'; ?></small><br>
                                    <small class="text-muted"><?php echo $row['nama_pasangan'] ? 'Pasangan: ' . $row['nama_pasangan'] : ''; ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn btn-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-delete" 
                                           title="Hapus" onclick="return confirm('Yakin hapus data lansia ini?')">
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
                                        <i class="bi bi-people display-1"></i>
                                        <h5>Tidak ada data lansia</h5>
                                        <p>Silakan tambah data lansia terlebih dahulu</p>
                                        <a href="create.php" class="btn btn-posyandu">Tambah Lansia</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_data > 0): ?>
        <div class="card-footer">
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mb-0">
                    <?php
                    $total_pages = ceil($stats['total'] / $limit);
                    
                    // Previous button
                    if ($page > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page-1).'&search='.$search.'&status='.$status.'&jk='.$jenis_kelamin.'">Previous</a></li>';
                    }
                    
                    // Page numbers
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    for ($i = $start_page; $i <= $end_page; $i++) {
                        $active = ($i == $page) ? 'active' : '';
                        echo '<li class="page-item '.$active.'"><a class="page-link" href="?page='.$i.'&search='.$search.'&status='.$status.'&jk='.$jenis_kelamin.'">'.$i.'</a></li>';
                    }
                    
                    // Next button
                    if ($page < $total_pages) {
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page+1).'&search='.$search.'&status='.$status.'&jk='.$jenis_kelamin.'">Next</a></li>';
                    }
                    ?>
                </ul>
            </nav>
            
            <div class="text-center mt-2">
                <small class="text-muted">
                    Menampilkan <?php echo min($limit, $total_data); ?> dari <?php echo $stats['total']; ?> data lansia
                    | Rata-rata usia: <?php echo number_format($avg_age, 1); ?> tahun
                </small>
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
            let text = cols[j].innerText.replace(/\n/g, ' ').trim();
            row.push('"' + text + '"');
        }
        csv.push(row.join(','));
    }
    
    // Download file
    let csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
    let downloadLink = document.createElement('a');
    downloadLink.download = 'data_lansia_<?php echo date("Y-m-d"); ?>.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Auto-hide alerts
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php include '../../includes/footer.php'; ?>