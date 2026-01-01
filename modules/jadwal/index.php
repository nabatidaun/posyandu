<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Check role access
$allowed_roles = ['admin', 'kader']; // Sesuaikan per module
checkRole($allowed_roles);

$page_title = "Data Balita";
$dashboard_page = false; // Bukan halaman dashboard

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';

// Search & Filter
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$tipe = isset($_GET['tipe']) ? clean_input($_GET['tipe']) : '';
$bulan = isset($_GET['bulan']) ? clean_input($_GET['bulan']) : '';

// Query dengan filter
$query = "SELECT j.*, u.nama_lengkap 
          FROM jadwal j 
          JOIN users u ON j.created_by = u.id 
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (j.judul LIKE '%$search%' OR j.deskripsi LIKE '%$search%' OR j.lokasi LIKE '%$search%')";
}

if (!empty($tipe) && in_array($tipe, ['penimbangan', 'senam_lansia', 'imunisasi', 'kegiatan', 'lainnya'])) {
    $query .= " AND j.tipe = '$tipe'";
}

if (!empty($bulan)) {
    $query .= " AND DATE_FORMAT(j.tanggal, '%Y-%m') = '$bulan'";
}

$query .= " ORDER BY j.tanggal DESC, j.waktu DESC";

$result = mysqli_query($conn, $query);
$total_data = mysqli_num_rows($result);

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$query .= " LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-calendar-event"></i> Data Jadwal</h2>
        <a href="create.php" class="btn btn-posyandu">
            <i class="bi bi-plus-circle"></i> Tambah Jadwal
        </a>
    </div>

    <!-- Filter & Search -->
    <div class="card card-posyandu mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Cari judul, deskripsi, atau lokasi..." value="<?php echo $search; ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="tipe">
                        <option value="">Semua Tipe</option>
                        <option value="penimbangan" <?php echo ($tipe == 'penimbangan') ? 'selected' : ''; ?>>Penimbangan</option>
                        <option value="senam_lansia" <?php echo ($tipe == 'senam_lansia') ? 'selected' : ''; ?>>Senam Lansia</option>
                        <option value="imunisasi" <?php echo ($tipe == 'imunisasi') ? 'selected' : ''; ?>>Imunisasi</option>
                        <option value="kegiatan" <?php echo ($tipe == 'kegiatan') ? 'selected' : ''; ?>>Kegiatan</option>
                        <option value="lainnya" <?php echo ($tipe == 'lainnya') ? 'selected' : ''; ?>>Lainnya</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="month" class="form-control" name="bulan" value="<?php echo $bulan ?: date('Y-m'); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Info Statistik -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Total Jadwal</h6>
                            <h3><?php echo $total_data; ?></h3>
                        </div>
                        <i class="bi bi-calendar-check display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <?php
        $query_penimbangan = "SELECT COUNT(*) as total FROM jadwal WHERE tipe = 'penimbangan'";
        $result_penimbangan = mysqli_query($conn, $query_penimbangan);
        $penimbangan = mysqli_fetch_assoc($result_penimbangan)['total'];
        
        $query_senam = "SELECT COUNT(*) as total FROM jadwal WHERE tipe = 'senam_lansia'";
        $result_senam = mysqli_query($conn, $query_senam);
        $senam = mysqli_fetch_assoc($result_senam)['total'];
        
        $query_imunisasi = "SELECT COUNT(*) as total FROM jadwal WHERE tipe = 'imunisasi'";
        $result_imunisasi = mysqli_query($conn, $query_imunisasi);
        $imunisasi = mysqli_fetch_assoc($result_imunisasi)['total'];
        ?>
        
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Jadwal Penimbangan</h6>
                            <h3><?php echo $penimbangan; ?></h3>
                        </div>
                        <i class="bi bi-clipboard2-plus display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Senam Lansia</h6>
                            <h3><?php echo $senam; ?></h3>
                        </div>
                        <i class="bi bi-person-walking display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Imunisasi</h6>
                            <h3><?php echo $imunisasi; ?></h3>
                        </div>
                        <i class="bi bi-heart-pulse display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Data -->
    <div class="card card-posyandu">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Jadwal</h5>
            <span class="badge bg-primary"><?php echo $total_data; ?> Jadwal</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-posyandu table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Judul</th>
                            <th>Tipe</th>
                            <th>Tanggal & Waktu</th>
                            <th>Lokasi</th>
                            <th>Peserta</th>
                            <th>Dibuat Oleh</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_data > 0): ?>
                            <?php $no = ($page - 1) * $limit + 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong><?php echo $row['judul']; ?></strong>
                                    <?php if ($row['deskripsi']): ?>
                                    <br><small class="text-muted"><?php echo substr($row['deskripsi'], 0, 50); ?>
                                    <?php echo (strlen($row['deskripsi']) > 50) ? '...' : ''; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $badge_class = [
                                        'penimbangan' => 'bg-info',
                                        'senam_lansia' => 'bg-success',
                                        'imunisasi' => 'bg-warning',
                                        'kegiatan' => 'bg-primary',
                                        'lainnya' => 'bg-secondary'
                                    ];
                                    $tipe_text = [
                                        'penimbangan' => 'Penimbangan',
                                        'senam_lansia' => 'Senam Lansia',
                                        'imunisasi' => 'Imunisasi',
                                        'kegiatan' => 'Kegiatan',
                                        'lainnya' => 'Lainnya'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $badge_class[$row['tipe']] ?? 'bg-secondary'; ?>">
                                        <i class="bi bi-<?php 
                                            echo $row['tipe'] == 'penimbangan' ? 'clipboard2-plus' : 
                                                 ($row['tipe'] == 'senam_lansia' ? 'person-walking' : 
                                                 ($row['tipe'] == 'imunisasi' ? 'heart-pulse' : 'calendar-event')); 
                                        ?>"></i>
                                        <?php echo $tipe_text[$row['tipe']] ?? ucfirst($row['tipe']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></strong><br>
                                    <small class="text-muted">
                                        <?php 
                                        if ($row['waktu']) {
                                            echo date('H:i', strtotime($row['waktu'])) . ' WIB';
                                        } else {
                                            echo 'Waktu belum ditentukan';
                                        }
                                        ?>
                                    </small>
                                </td>
                                <td><?php echo $row['lokasi'] ?: '-'; ?></td>
                                <td>
                                    <?php 
                                    $peserta_text = [
                                        'balita' => 'Balita',
                                        'lansia' => 'Lansia',
                                        'semua' => 'Semua',
                                        'kader' => 'Kader'
                                    ];
                                    ?>
                                    <span class="badge bg-secondary">
                                        <?php echo $peserta_text[$row['peserta']] ?? ucfirst($row['peserta']); ?>
                                    </span>
                                </td>
                                <td><?php echo $row['nama_lengkap']; ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn btn-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-delete" title="Hapus" onclick="return confirm('Yakin hapus jadwal ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-calendar-x display-1"></i>
                                        <h5>Tidak ada data jadwal</h5>
                                        <p>Silakan tambah jadwal terlebih dahulu</p>
                                        <a href="create.php" class="btn btn-posyandu">Tambah Jadwal</a>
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
                    $total_pages = ceil($total_data / $limit);
                    
                    // Previous button
                    if ($page > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page-1).'&search='.$search.'&tipe='.$tipe.'&bulan='.$bulan.'">Previous</a></li>';
                    }
                    
                    // Page numbers
                    for ($i = 1; $i <= $total_pages; $i++) {
                        $active = ($i == $page) ? 'active' : '';
                        echo '<li class="page-item '.$active.'"><a class="page-link" href="?page='.$i.'&search='.$search.'&tipe='.$tipe.'&bulan='.$bulan.'">'.$i.'</a></li>';
                    }
                    
                    // Next button
                    if ($page < $total_pages) {
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page+1).'&search='.$search.'&tipe='.$tipe.'&bulan='.$bulan.'">Next</a></li>';
                    }
                    ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php';?>