<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Cek ID parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Ambil data user
$query = "SELECT * FROM users WHERE id = $id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    header('Location: index.php');
    exit();
}

// Hanya admin atau user itu sendiri yang bisa lihat detail
if (!isAdmin() && $id != $_SESSION['user_id']) {
    header('Location: ../../dashboard.php');
    exit();
}

$page_title = "Detail User: " . $user['username'];
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Ambil statistik berdasarkan role user
if ($user['role'] == 'orangtua') {
    $query_anak = "SELECT COUNT(*) as total FROM balita WHERE orangtua_id = $id";
    $anak = mysqli_fetch_assoc(mysqli_query($conn, $query_anak))['total'];
} else if (in_array($user['role'], ['admin', 'kader'])) {
    $query_jadwal = "SELECT COUNT(*) as total FROM jadwal WHERE created_by = $id";
    $jadwal = mysqli_fetch_assoc(mysqli_query($conn, $query_jadwal))['total'];
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-badge"></i> Detail User</h2>
        <div>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <?php if (isAdmin() || $id == $_SESSION['user_id']): ?>
            <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-warning ms-2">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <!-- Card Profil -->
            <div class="card card-posyandu mb-4">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <div class="avatar-lg bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                             style="width: 100px; height: 100px; font-size: 40px;">
                            <?php echo strtoupper(substr($user['nama_lengkap'], 0, 1)); ?>
                        </div>
                    </div>
                    
                    <h4><?php echo $user['nama_lengkap']; ?></h4>
                    <p class="text-muted mb-1">@<?php echo $user['username']; ?></p>
                    
                    <span class="badge bg-<?php 
                        echo $user['role'] == 'admin' ? 'danger' : 
                             ($user['role'] == 'kader' ? 'warning' : 'success'); 
                    ?>">
                        <?php 
                        echo $user['role'] == 'admin' ? 'Administrator' : 
                             ($user['role'] == 'kader' ? 'Kader Posyandu' : 'Orang Tua'); 
                        ?>
                    </span>
                    
                    <hr>
                    
                    <div class="text-start">
                        <p><i class="bi bi-telephone me-2"></i> <?php echo $user['telepon'] ?: '-'; ?></p>
                        <p><i class="bi bi-geo-alt me-2"></i> <?php echo $user['alamat'] ?: '-'; ?></p>
                        <p><i class="bi bi-calendar me-2"></i> Bergabung: <?php echo date('d F Y', strtotime($user['created_at'])); ?></p>
                        <p><i class="bi bi-clock me-2"></i> ID: <?php echo $user['id']; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <?php if (isAdmin()): ?>
            <div class="card card-posyandu">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-lightning-charge"></i> Admin Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-outline-warning">
                            <i class="bi bi-pencil"></i> Edit User
                        </a>
                        <a href="change_password.php?id=<?php echo $id; ?>" class="btn btn-outline-info">
                            <i class="bi bi-key"></i> Reset Password
                        </a>
                        <?php if ($id != $_SESSION['user_id']): ?>
                        <a href="delete.php?id=<?php echo $id; ?>" 
                           class="btn btn-outline-danger"
                           onclick="return confirm('Yakin hapus user ini?')">
                            <i class="bi bi-trash"></i> Hapus User
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="col-md-8">
            <!-- Statistik Berdasarkan Role -->
            <div class="card card-posyandu mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Statistik</h5>
                </div>
                <div class="card-body">
                    <?php if ($user['role'] == 'orangtua'): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="text-center p-4 border rounded bg-light">
                                <h2 class="text-primary"><?php echo $anak; ?></h2>
                                <h5>Anak Terdaftar</h5>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-center p-4 border rounded bg-light">
                                <h2 class="text-success">0</h2>
                                <h5>Imunisasi</h5>
                            </div>
                        </div>
                    </div>
                    <?php elseif (in_array($user['role'], ['admin', 'kader'])): ?>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <h3 class="text-primary"><?php echo $jadwal; ?></h3>
                                <p class="mb-0">Jadwal Dibuat</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <h3 class="text-success">0</h3>
                                <p class="mb-0">Aktivitas</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <h3 class="text-warning">0</h3>
                                <p class="mb-0">Data Input</p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Informasi Sistem -->
            <div class="card card-posyandu">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi</h5>
                </div>
                <div class="card-body">
                    <?php if ($user['role'] == 'admin'): ?>
                    <div class="alert alert-danger">
                        <h6><i class="bi bi-shield-check"></i> Hak Akses Administrator</h6>
                        <p class="small mb-0">User ini memiliki akses penuh ke semua fitur sistem, termasuk manajemen user, backup database, dan pengaturan sistem.</p>
                    </div>
                    <?php elseif ($user['role'] == 'kader'): ?>
                    <div class="alert alert-warning">
                        <h6><i class="bi bi-person-heart"></i> Hak Akses Kader</h6>
                        <p class="small mb-0">User ini dapat mengelola data balita, lansia, jadwal, dan input penimbangan/imunisasi, tetapi tidak dapat mengelola user lain.</p>
                    </div>
                    <?php elseif ($user['role'] == 'orangtua'): ?>
                    <div class="alert alert-success">
                        <h6><i class="bi bi-people"></i> Hak Akses Orang Tua</h6>
                        <p class="small mb-0">User ini hanya dapat melihat data anaknya sendiri, jadwal imunisasi, dan riwayat kesehatan.</p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($id == $_SESSION['user_id']): ?>
                    <div class="alert alert-info">
                        <h6><i class="bi bi-person-circle"></i> Ini adalah akun Anda</h6>
                        <p class="small mb-0">Anda sedang melihat profil akun Anda sendiri.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>