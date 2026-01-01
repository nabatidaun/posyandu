<?php
require_once 'config/database.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Ambil data user
$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

$page_title = "Profil User";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-4">
            <div class="card card-posyandu">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person-circle"></i> Profil Saya</h5>
                </div>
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
                        <?php echo getRoleText($user['role']); ?>
                    </span>
                    
                    <hr>
                    
                    <div class="text-start">
                        <p><i class="bi bi-telephone me-2"></i> <?php echo $user['telepon'] ?: '-'; ?></p>
                        <p><i class="bi bi-geo-alt me-2"></i> <?php echo $user['alamat'] ?: '-'; ?></p>
                        <p><i class="bi bi-calendar me-2"></i> Bergabung: <?php echo date('d F Y', strtotime($user['created_at'])); ?></p>
                    </div>
                    
                    <a href="edit_profile.php" class="btn btn-outline-primary w-100 mt-3">
                        <i class="bi bi-pencil"></i> Edit Profil
                    </a>
                    <a href="change_password.php" class="btn btn-outline-warning w-100 mt-2">
                        <i class="bi bi-key"></i> Ganti Password
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <!-- Statistik berdasarkan role -->
            <div class="card card-posyandu mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Aktivitas</h5>
                </div>
                <div class="card-body">
                    <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'kader'): ?>
                    <div class="row">
                        <div class="col-md-4">
                            <?php
                            $query_balita = "SELECT COUNT(*) as total FROM balita";
                            $balita = mysqli_fetch_assoc(mysqli_query($conn, $query_balita))['total'];
                            ?>
                            <div class="text-center p-3 border rounded">
                                <h3 class="text-primary"><?php echo $balita; ?></h3>
                                <p class="mb-0">Balita Terdaftar</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <?php
                            $query_jadwal = "SELECT COUNT(*) as total FROM jadwal WHERE created_by = $user_id";
                            $jadwal = mysqli_fetch_assoc(mysqli_query($conn, $query_jadwal))['total'];
                            ?>
                            <div class="text-center p-3 border rounded">
                                <h3 class="text-success"><?php echo $jadwal; ?></h3>
                                <p class="mb-0">Jadwal Dibuat</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <?php
                            $query_penimbangan = "SELECT COUNT(*) as total FROM penimbangan";
                            $penimbangan = mysqli_fetch_assoc(mysqli_query($conn, $query_penimbangan))['total'];
                            ?>
                            <div class="text-center p-3 border rounded">
                                <h3 class="text-warning"><?php echo $penimbangan; ?></h3>
                                <p class="mb-0">Penimbangan</p>
                            </div>
                        </div>
                    </div>
                    <?php elseif ($_SESSION['role'] == 'orangtua'): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <?php
                            $query_anak = "SELECT COUNT(*) as total FROM balita WHERE orangtua_id = $user_id";
                            $anak = mysqli_fetch_assoc(mysqli_query($conn, $query_anak))['total'];
                            ?>
                            <div class="text-center p-4 border rounded bg-light">
                                <h2 class="text-primary"><?php echo $anak; ?></h2>
                                <h5>Anak Terdaftar</h5>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <?php
                            $query_imunisasi = "SELECT COUNT(*) as total FROM imunisasi i 
                                               JOIN balita b ON i.balita_id = b.id 
                                               WHERE b.orangtua_id = $user_id";
                            $imunisasi = mysqli_fetch_assoc(mysqli_query($conn, $query_imunisasi))['total'];
                            ?>
                            <div class="text-center p-4 border rounded bg-light">
                                <h2 class="text-success"><?php echo $imunisasi; ?></h2>
                                <h5>Imunisasi</h5>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Informasi Sistem -->
            <div class="card card-posyandu">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Sistem</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6><i class="bi bi-shield-check"></i> Keamanan Akun</h6>
                        <p class="small mb-0">Pastikan password Anda kuat dan tidak dibagikan ke orang lain.</p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="bi bi-exclamation-triangle"></i> Penting</h6>
                        <p class="small mb-0">Segera ganti password default untuk keamanan akun Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>