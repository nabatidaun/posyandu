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

// Cek parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID lansia tidak valid!";
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];
$page_title = "Detail Data Lansia";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Ambil data lansia
$query_lansia = "SELECT * FROM lansia WHERE id = $id";
$result_lansia = mysqli_query($conn, $query_lansia);

if (mysqli_num_rows($result_lansia) == 0) {
    echo '<div class="container-fluid mt-4">
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> Data lansia tidak ditemukan!
            </div>
            <a href="index.php" class="btn btn-secondary">Kembali ke Data Lansia</a>
          </div>';
    include '../../includes/footer.php';
    exit();
}

$lansia = mysqli_fetch_assoc($result_lansia);

// Hitung usia
$tgl_lahir = new DateTime($lansia['tanggal_lahir']);
$today = new DateTime();
$usia = $today->diff($tgl_lahir);

// Ambil riwayat pemeriksaan
$query_pemeriksaan = "SELECT * FROM pemeriksaan_lansia 
                      WHERE lansia_id = $id 
                      ORDER BY tanggal DESC, created_at DESC 
                      LIMIT 10";
$result_pemeriksaan = mysqli_query($conn, $query_pemeriksaan);
$total_pemeriksaan = mysqli_num_rows($result_pemeriksaan);

// Ambil riwayat kehadiran senam dari tabel jadwal
$query_senam = "SELECT 
                    j.id,
                    j.judul,
                    j.tanggal,
                    j.waktu,
                    j.lokasi,
                    j.deskripsi,
                    j.tipe,
                    j.peserta,
                    j.created_by,
                    j.created_at
                FROM jadwal j
                WHERE j.tipe = 'senam_lansia'
                AND j.peserta IN ('lansia', 'semua')
                AND j.tanggal <= CURDATE()
                ORDER BY j.tanggal DESC
                LIMIT 10";
                
$result_senam = mysqli_query($conn, $query_senam);
if ($result_senam) {
    $total_senam = mysqli_num_rows($result_senam);
} else {
    $total_senam = 0;
    $result_senam = false;
}

// Statistik pemeriksaan terakhir
$query_last_checkup = "SELECT * FROM pemeriksaan_lansia 
                       WHERE lansia_id = $id 
                       ORDER BY tanggal DESC 
                       LIMIT 1";
$result_last_checkup = mysqli_query($conn, $query_last_checkup);
$last_checkup = mysqli_num_rows($result_last_checkup) > 0 ? mysqli_fetch_assoc($result_last_checkup) : null;
?>

<div class="container-fluid mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../../dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="index.php">Data Lansia</a></li>
            <li class="breadcrumb-item active">Detail Lansia</li>
        </ol>
    </nav>
    
    <!-- Header dengan Tombol Aksi -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-badge"></i> Detail Data Lansia</h2>
        <div class="btn-group">
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <a href="edit.php?id=<?php echo $lansia['id']; ?>" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="delete.php?id=<?php echo $lansia['id']; ?>" class="btn btn-danger btn-delete" 
               onclick="return confirm('Yakin hapus data lansia ini?')">
                <i class="bi bi-trash"></i> Hapus
            </a>
        </div>
    </div>
    
    <!-- Notifikasi -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Kolom Kiri: Profile & Info -->
        <div class="col-md-4">
            <!-- Profile Card -->
            <div class="card card-posyandu mb-4">
                <div class="card-body text-center">
                    <!-- Avatar -->
                    <div class="avatar-lg bg-warning text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 120px; height: 120px; font-size: 3rem;">
                        <?php echo strtoupper(substr($lansia['nama'], 0, 1)); ?>
                    </div>
                    
                    <h4 class="mb-1"><?php echo $lansia['nama']; ?></h4>
                    <p class="text-muted mb-2">ID: <?php echo $lansia['id']; ?></p>
                    
                    <!-- Status Badge -->
                    <?php
                    $status_badge = [
                        'Sehat' => ['bg-success', 'Sehat'],
                        'Rentan' => ['bg-warning', 'Rentan'],
                        'Sakit' => ['bg-danger', 'Sakit']
                    ];
                    $badge = $status_badge[$lansia['status']] ?? ['bg-secondary', 'Tidak Diketahui'];
                    ?>
                    <span class="badge <?php echo $badge[0]; ?> fs-6 mb-3">
                        <?php echo $badge[1]; ?>
                    </span>
                    
                    <hr>
                    
                    <!-- Info Singkat -->
                    <div class="row text-start">
                        <div class="col-6 mb-2">
                            <small class="text-muted">NIK</small><br>
                            <strong><?php echo $lansia['nik']; ?></strong>
                        </div>
                        <div class="col-6 mb-2">
                            <small class="text-muted">Usia</small><br>
                            <strong><?php echo $usia->y; ?> tahun</strong>
                        </div>
                        <div class="col-6 mb-2">
                            <small class="text-muted">Jenis Kelamin</small><br>
                            <strong>
                                <?php echo ($lansia['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan'; ?>
                            </strong>
                        </div>
                        <div class="col-6 mb-2">
                            <small class="text-muted">Gol. Darah</small><br>
                            <strong><?php echo $lansia['golongan_darah'] ?: '-'; ?></strong>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistik -->
            <div class="card card-posyandu">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Statistik</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="stat-number text-primary"><?php echo $total_pemeriksaan; ?></div>
                            <small class="text-muted">Pemeriksaan</small>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-number text-success"><?php echo $total_senam; ?></div>
                            <small class="text-muted">Kehadiran Senam</small>
                        </div>
                    </div>
                    
                    <?php if ($last_checkup): ?>
                    <hr>
                    <h6>Pemeriksaan Terakhir:</h6>
                    <small class="text-muted"><?php echo date('d/m/Y', strtotime($last_checkup['tanggal'])); ?></small>
                    <div class="row mt-2">
                        <div class="col-4">
                            <small>TD</small><br>
                            <strong><?php echo $last_checkup['tekanan_darah'] ?: '-'; ?></strong>
                        </div>
                        <div class="col-4">
                            <small>Gula Darah</small><br>
                            <strong><?php echo $last_checkup['gula_darah'] ? $last_checkup['gula_darah'] . ' mg/dL' : '-'; ?></strong>
                        </div>
                        <div class="col-4">
                            <small>Berat</small><br>
                            <strong><?php echo $last_checkup['berat_badan'] ? $last_checkup['berat_badan'] . ' kg' : '-'; ?></strong>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Kolom Kanan: Tabs -->
        <div class="col-md-8">
            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs" id="detailTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="data-tab" data-bs-toggle="tab" data-bs-target="#data" type="button" role="tab">
                        <i class="bi bi-person-lines-fill"></i> Data Pribadi
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pemeriksaan-tab" data-bs-toggle="tab" data-bs-target="#pemeriksaan" type="button" role="tab">
                        <i class="bi bi-clipboard2-pulse"></i> Riwayat Pemeriksaan
                        <?php if ($total_pemeriksaan > 0): ?>
                        <span class="badge bg-primary ms-1"><?php echo $total_pemeriksaan; ?></span>
                        <?php endif; ?>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="senam-tab" data-bs-toggle="tab" data-bs-target="#senam" type="button" role="tab">
                        <i class="bi bi-people-fill"></i> Kehadiran Senam
                        <?php if ($total_senam > 0): ?>
                        <span class="badge bg-success ms-1"><?php echo $total_senam; ?></span>
                        <?php endif; ?>
                    </button>
                </li>
            </ul>
            
            <!-- Tabs Content -->
            <div class="tab-content card card-posyandu border-top-0 rounded-top-0" id="detailTabContent">
                <!-- Tab 1: Data Pribadi -->
                <div class="tab-pane fade show active p-4" id="data" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="bi bi-house"></i> Alamat</h6>
                            <p><?php echo nl2br($lansia['alamat']) ?: '-'; ?></p>
                            
                            <h6 class="mt-4"><i class="bi bi-telephone"></i> Kontak</h6>
                            <p><?php echo $lansia['no_telepon'] ?: '-'; ?></p>
                            
                            <h6 class="mt-4"><i class="bi bi-calendar-event"></i> Tanggal Lahir</h6>
                            <p><?php echo date('d F Y', strtotime($lansia['tanggal_lahir'])); ?></p>
                        </div>
                        
                        <div class="col-md-6">
                            <h6><i class="bi bi-heart"></i> Keluarga</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="120">Pasangan</td>
                                    <td><?php echo $lansia['nama_pasangan'] ?: '-'; ?></td>
                                </tr>
                                <tr>
                                    <td>Jumlah Anak</td>
                                    <td><?php echo $lansia['jumlah_anak'] ?: '0'; ?> orang</td>
                                </tr>
                            </table>
                            
                            <h6 class="mt-4"><i class="bi bi-clipboard2-pulse"></i> Riwayat Penyakit</h6>
                            <p><?php echo nl2br($lansia['riwayat_penyakit']) ?: 'Tidak ada riwayat penyakit'; ?></p>
                            
                            <h6 class="mt-4"><i class="bi bi-clock-history"></i> Terdaftar Sejak</h6>
                            <p><?php echo date('d F Y', strtotime($lansia['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Tab 2: Riwayat Pemeriksaan -->
                <div class="tab-pane fade p-4" id="pemeriksaan" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Riwayat Pemeriksaan Kesehatan</h5>
                        <a href="pemeriksaan_create.php?lansia_id=<?php echo $lansia['id']; ?>" class="btn btn-sm btn-posyandu">
                            <i class="bi bi-plus-circle"></i> Tambah Pemeriksaan
                        </a>
                    </div>
                    
                    <?php if ($total_pemeriksaan > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Tekanan Darah</th>
                                    <th>Gula Darah</th>
                                    <th>Kolesterol</th>
                                    <th>Berat Badan</th>
                                    <th>Pemeriksa</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($pemeriksaan = mysqli_fetch_assoc($result_pemeriksaan)): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($pemeriksaan['tanggal'])); ?></td>
                                    <td>
                                        <?php if ($pemeriksaan['tekanan_darah']): ?>
                                            <span class="badge <?php 
                                                // Warna berdasarkan tekanan darah
                                                if (strpos($pemeriksaan['tekanan_darah'], '/')) {
                                                    $parts = explode('/', $pemeriksaan['tekanan_darah']);
                                                    $sistol = (int)$parts[0];
                                                    if ($sistol > 140) echo 'bg-danger';
                                                    elseif ($sistol > 120) echo 'bg-warning';
                                                    else echo 'bg-success';
                                                }
                                            ?>">
                                                <?php echo $pemeriksaan['tekanan_darah']; ?>
                                            </span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($pemeriksaan['gula_darah']): ?>
                                            <span class="badge <?php 
                                                // Warna berdasarkan gula darah
                                                if ($pemeriksaan['gula_darah'] > 200) echo 'bg-danger';
                                                elseif ($pemeriksaan['gula_darah'] > 140) echo 'bg-warning';
                                                else echo 'bg-success';
                                            ?>">
                                                <?php echo $pemeriksaan['gula_darah']; ?> mg/dL
                                            </span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($pemeriksaan['kolesterol']): ?>
                                            <span class="badge <?php 
                                                // Warna berdasarkan kolesterol
                                                if ($pemeriksaan['kolesterol'] > 240) echo 'bg-danger';
                                                elseif ($pemeriksaan['kolesterol'] > 200) echo 'bg-warning';
                                                else echo 'bg-success';
                                            ?>">
                                                <?php echo $pemeriksaan['kolesterol']; ?> mg/dL
                                            </span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $pemeriksaan['berat_badan'] ? $pemeriksaan['berat_badan'] . ' kg' : '-'; ?></td>
                                    <td><?php echo $pemeriksaan['pemeriksa'] ?: '-'; ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="pemeriksaan_detail.php?id=<?php echo $pemeriksaan['id']; ?>" 
                                               class="btn btn-info" title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="pemeriksaan_edit.php?id=<?php echo $pemeriksaan['id']; ?>" 
                                               class="btn btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($total_pemeriksaan > 10): ?>
                    <div class="text-center mt-3">
                        <a href="#" class="btn btn-sm btn-outline-primary">Lihat Semua Riwayat</a>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard2-x display-1 text-muted"></i>
                        <h5 class="mt-3">Belum Ada Pemeriksaan</h5>
                        <p class="text-muted">Lansia ini belum pernah dilakukan pemeriksaan kesehatan.</p>
                        <a href="pemeriksaan_create.php?lansia_id=<?php echo $lansia['id']; ?>" class="btn btn-posyandu">
                            <i class="bi bi-plus-circle"></i> Tambah Pemeriksaan Pertama
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Tab 3: Kehadiran Senam -->
                <div class="tab-pane fade p-4" id="senam" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Jadwal Senam Lansia Terlaksana</h5>
                        <span class="badge bg-success"><?php echo $total_senam; ?> Jadwal</span>
                    </div>
                    
                    <?php if ($total_senam > 0 && $result_senam): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Hari</th>
                                    <th>Waktu</th>
                                    <th>Lokasi</th>
                                    <th>Kegiatan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($senam = mysqli_fetch_assoc($result_senam)): 
                                    // Dapatkan nama hari dari tanggal
                                    $hari = date('N', strtotime($senam['tanggal']));
                                    $nama_hari = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$hari];
                                    
                                    // Tentukan status berdasarkan tanggal
                                    $tanggal_senam = strtotime($senam['tanggal']);
                                    $hari_ini = strtotime('today');
                                    $status = ($tanggal_senam < $hari_ini) ? 'Selesai' : 'Akan Datang';
                                ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($senam['tanggal'])); ?></td>
                                    <td><?php echo $nama_hari; ?></td>
                                    <td><?php echo date('H:i', strtotime($senam['waktu'])); ?></td>
                                    <td><?php echo htmlspecialchars($senam['lokasi']); ?></td>
                                    <td><?php echo htmlspecialchars($senam['judul']); ?></td>
                                    <td>
                                        <?php if ($status == 'Selesai'): ?>
                                            <span class="badge bg-secondary">Selesai</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Akan Datang</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($total_senam > 10): ?>
                    <div class="text-center mt-3">
                        <a href="#" class="btn btn-sm btn-outline-primary">Lihat Semua Jadwal</a>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-calendar-x display-1 text-muted"></i>
                        <h5 class="mt-3">Belum Ada Jadwal Senam</h5>
                        <p class="text-muted">Belum ada jadwal senam lansia yang terlaksana.</p>
                        <a href="../jadwal/index.php" class="btn btn-posyandu">
                            <i class="bi bi-calendar-plus"></i> Lihat Jadwal Mendatang
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

<!-- CSS Tambahan -->
<style>
.avatar-lg {
    font-weight: bold;
}
.stat-number {
    font-size: 2rem;
    font-weight: bold;
}
.nav-tabs .nav-link.active {
    background-color: var(--bs-posyandu-light);
    border-bottom-color: transparent;
}
</style>

<?php include '../../includes/footer.php'; ?>