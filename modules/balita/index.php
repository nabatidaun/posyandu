<?php
// modules/[nama_module]/index.php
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
$jenis_kelamin = isset($_GET['jk']) ? clean_input($_GET['jk']) : '';

// Query dengan filter
$query = "SELECT * FROM balita WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (nama LIKE '%$search%' OR nik LIKE '%$search%' OR nama_ibu LIKE '%$search%')";
}

if (!empty($jenis_kelamin) && in_array($jenis_kelamin, ['L', 'P'])) {
    $query .= " AND jenis_kelamin = '$jenis_kelamin'";
}

$query .= " ORDER BY created_at DESC";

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
        <h2><i class="bi bi-people"></i> Data Balita</h2>
        <a href="create.php" class="btn btn-posyandu">
            <i class="bi bi-person-plus"></i> Tambah Balita
        </a>
    </div>

    <!-- Filter & Search -->
    <div class="card card-posyandu mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Cari NIK, Nama, atau Nama Ibu..." value="<?php echo $search; ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="jk">
                        <option value="">Semua Jenis Kelamin</option>
                        <option value="L" <?php echo ($jenis_kelamin == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo ($jenis_kelamin == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div class="col-md-3">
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
                            <h6 class="card-title">Total Balita</h6>
                            <h3><?php echo $total_data; ?></h3>
                        </div>
                        <i class="bi bi-people display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <?php
        $query_l = "SELECT COUNT(*) as total FROM balita WHERE jenis_kelamin = 'L'";
        $result_l = mysqli_query($conn, $query_l);
        $laki = mysqli_fetch_assoc($result_l)['total'];
        
        $query_p = "SELECT COUNT(*) as total FROM balita WHERE jenis_kelamin = 'P'";
        $result_p = mysqli_query($conn, $query_p);
        $perempuan = mysqli_fetch_assoc($result_p)['total'];
        ?>
        
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Laki-laki</h6>
                            <h3><?php echo $laki; ?></h3>
                        </div>
                        <i class="bi bi-gender-male display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Perempuan</h6>
                            <h3><?php echo $perempuan; ?></h3>
                        </div>
                        <i class="bi bi-gender-female display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Rata-rata Umur</h6>
                            <h3><?php 
                            $query_umur = "SELECT AVG(TIMESTAMPDIFF(MONTH, tanggal_lahir, CURDATE())) as avg_age FROM balita";
                            $result_umur = mysqli_query($conn, $query_umur);
                            $avg_age = mysqli_fetch_assoc($result_umur)['avg_age'];
                            echo number_format($avg_age, 1) . ' bln';
                            ?></h3>
                        </div>
                        <i class="bi bi-calendar display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Data -->
    <div class="card card-posyandu">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Balita</h5>
            <span class="badge bg-primary"><?php echo $total_data; ?> Data</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-posyandu table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>NIK</th>
                            <th>Nama Balita</th>
                            <th>TTL</th>
                            <th>Jenis Kelamin</th>
                            <th>Nama Ibu</th>
                            <th>Alamat</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_data > 0): ?>
                            <?php $no = ($page - 1) * $limit + 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo $row['nik']; ?></strong></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px;">
                                            <?php echo substr($row['nama'], 0, 1); ?>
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
                                        $birthDate = new DateTime($row['tanggal_lahir']);
                                        $today = new DateTime();
                                        $diff = $today->diff($birthDate);
                                        echo $diff->y . ' thn ' . $diff->m . ' bln';
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge <?php echo ($row['jenis_kelamin'] == 'L') ? 'bg-info' : 'bg-warning'; ?>">
                                        <i class="bi bi-<?php echo ($row['jenis_kelamin'] == 'L') ? 'gender-male' : 'gender-female'; ?>"></i>
                                        <?php echo ($row['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan'; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['nama_ibu']; ?></td>
                                <td>
                                    <small><?php echo substr($row['alamat'], 0, 30); ?>
                                    <?php echo (strlen($row['alamat']) > 30) ? '...' : ''; ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn btn-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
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
                                <td colspan="8" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-people display-1"></i>
                                        <h5>Tidak ada data balita</h5>
                                        <p>Silakan tambah data balita terlebih dahulu</p>
                                        <a href="create.php" class="btn btn-posyandu">Tambah Balita</a>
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
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page-1).'&search='.$search.'&jk='.$jenis_kelamin.'">Previous</a></li>';
                    }
                    
                    // Page numbers
                    for ($i = 1; $i <= $total_pages; $i++) {
                        $active = ($i == $page) ? 'active' : '';
                        echo '<li class="page-item '.$active.'"><a class="page-link" href="?page='.$i.'&search='.$search.'&jk='.$jenis_kelamin.'">'.$i.'</a></li>';
                    }
                    
                    // Next button
                    if ($page < $total_pages) {
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page+1).'&search='.$search.'&jk='.$jenis_kelamin.'">Next</a></li>';
                    }
                    ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php';?>