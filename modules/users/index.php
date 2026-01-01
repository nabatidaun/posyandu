<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Hanya admin yang boleh akses
checkRole(['admin']);

$page_title = "Manajemen User";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Search & Filter
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$role = isset($_GET['role']) ? clean_input($_GET['role']) : '';

// Query dengan filter
$query = "SELECT * FROM users WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (username LIKE '%$search%' OR nama_lengkap LIKE '%$search%' OR telepon LIKE '%$search%')";
}

if (!empty($role) && in_array($role, ['admin', 'kader', 'orangtua'])) {
    $query .= " AND role = '$role'";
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
        <h2><i class="bi bi-people-fill"></i> Manajemen User</h2>
        <a href="create.php" class="btn btn-posyandu">
            <i class="bi bi-person-plus"></i> Tambah User
        </a>
    </div>

    <!-- Filter & Search -->
    <div class="card card-posyandu mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Cari username, nama, atau telepon..." value="<?php echo $search; ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="role">
                        <option value="">Semua Role</option>
                        <option value="admin" <?php echo ($role == 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="kader" <?php echo ($role == 'kader') ? 'selected' : ''; ?>>Kader</option>
                        <option value="orangtua" <?php echo ($role == 'orangtua') ? 'selected' : ''; ?>>Orang Tua</option>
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
        <?php
        $query_admin = "SELECT COUNT(*) as total FROM users WHERE role = 'admin'";
        $result_admin = mysqli_query($conn, $query_admin);
        $admin_count = mysqli_fetch_assoc($result_admin)['total'];
        
        $query_kader = "SELECT COUNT(*) as total FROM users WHERE role = 'kader'";
        $result_kader = mysqli_query($conn, $query_kader);
        $kader_count = mysqli_fetch_assoc($result_kader)['total'];
        
        $query_ortu = "SELECT COUNT(*) as total FROM users WHERE role = 'orangtua'";
        $result_ortu = mysqli_query($conn, $query_ortu);
        $ortu_count = mysqli_fetch_assoc($result_ortu)['total'];
        ?>
        
        <div class="col-md-4">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Admin</h6>
                            <h3><?php echo $admin_count; ?></h3>
                        </div>
                        <i class="bi bi-shield-check display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Kader</h6>
                            <h3><?php echo $kader_count; ?></h3>
                        </div>
                        <i class="bi bi-person-heart display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Orang Tua</h6>
                            <h3><?php echo $ortu_count; ?></h3>
                        </div>
                        <i class="bi bi-people display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Data -->
    <div class="card card-posyandu">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar User</h5>
            <span class="badge bg-primary"><?php echo $total_data; ?> User</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-posyandu table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Role</th>
                            <th>Telepon</th>
                            <th>Tanggal Daftar</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_data > 0): ?>
                            <?php $no = ($page - 1) * $limit + 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><strong><?php echo $row['username']; ?></strong></td>
                                <td><?php echo $row['nama_lengkap']; ?></td>
                                <td>
                                    <?php 
                                    $badge_class = [
                                        'admin' => 'bg-danger',
                                        'kader' => 'bg-warning',
                                        'orangtua' => 'bg-success'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $badge_class[$row['role']] ?? 'bg-secondary'; ?>">
                                        <?php 
                                        echo $row['role'] == 'admin' ? 'Admin' : 
                                             ($row['role'] == 'kader' ? 'Kader' : 'Orang Tua'); 
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo $row['telepon'] ?: '-'; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn btn-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-danger btn-delete" 
                                           title="Hapus" 
                                           onclick="return confirm('Yakin hapus user <?php echo $row['username']; ?>?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php else: ?>
                                        <button class="btn btn-secondary" disabled title="Tidak bisa hapus akun sendiri">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-people display-1"></i>
                                        <h5>Tidak ada data user</h5>
                                        <a href="create.php" class="btn btn-posyandu">Tambah User</a>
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
                    
                    if ($page > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page-1).'&search='.$search.'&role='.$role.'">Previous</a></li>';
                    }
                    
                    for ($i = 1; $i <= $total_pages; $i++) {
                        $active = ($i == $page) ? 'active' : '';
                        echo '<li class="page-item '.$active.'"><a class="page-link" href="?page='.$i.'&search='.$search.'&role='.$role.'">'.$i.'</a></li>';
                    }
                    
                    if ($page < $total_pages) {
                        echo '<li class="page-item"><a class="page-link" href="?page='.($page+1).'&search='.$search.'&role='.$role.'">Next</a></li>';
                    }
                    ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>