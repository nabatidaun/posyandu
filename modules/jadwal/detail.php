<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek ID parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Ambil data jadwal dengan informasi pembuat
$query = "SELECT j.*, u.nama_lengkap, u.role 
          FROM jadwal j 
          JOIN users u ON j.created_by = u.id 
          WHERE j.id = $id";
$result = mysqli_query($conn, $query);
$jadwal = mysqli_fetch_assoc($result);

if (!$jadwal) {
    header('Location: index.php');
    exit();
}

$page_title = "Detail Jadwal: " . $jadwal['judul'];
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Mapping untuk tampilan
$tipe_text = [
    'penimbangan' => 'Penimbangan',
    'senam_lansia' => 'Senam Lansia',
    'imunisasi' => 'Imunisasi',
    'kegiatan' => 'Kegiatan',
    'lainnya' => 'Lainnya'
];

$peserta_text = [
    'balita' => 'Balita',
    'lansia' => 'Lansia',
    'semua' => 'Semua',
    'kader' => 'Kader'
];

$badge_class = [
    'penimbangan' => 'bg-info',
    'senam_lansia' => 'bg-success',
    'imunisasi' => 'bg-warning',
    'kegiatan' => 'bg-primary',
    'lainnya' => 'bg-secondary'
];
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-calendar-event"></i> Detail Jadwal</h2>
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Card Detail -->
    <div class="row">
        <div class="col-md-8">
            <div class="card card-posyandu mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Informasi Jadwal</h5>
                </div>
                <div class="card-body">
                    <h3 class="card-title mb-4"><?php echo $jadwal['judul']; ?></h3>
                    
                    <?php if ($jadwal['deskripsi']): ?>
                    <div class="mb-4">
                        <h6 class="text-muted">Deskripsi:</h6>
                        <p class="lead"><?php echo nl2br($jadwal['deskripsi']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%"><i class="bi bi-tag"></i> Tipe Jadwal:</th>
                                    <td>
                                        <span class="badge <?php echo $badge_class[$jadwal['tipe']] ?? 'bg-secondary'; ?>">
                                            <?php echo $tipe_text[$jadwal['tipe']] ?? ucfirst($jadwal['tipe']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th><i class="bi bi-calendar-date"></i> Tanggal:</th>
                                    <td>
                                        <strong><?php echo date('d F Y', strtotime($jadwal['tanggal'])); ?></strong>
                                    </td>
                                </tr>
                                <tr>
                                    <th><i class="bi bi-clock"></i> Waktu:</th>
                                    <td>
                                        <?php if ($jadwal['waktu']): ?>
                                            <strong><?php echo date('H:i', strtotime($jadwal['waktu'])); ?> WIB</strong>
                                        <?php else: ?>
                                            <span class="text-muted">Waktu belum ditentukan</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%"><i class="bi bi-geo-alt"></i> Lokasi:</th>
                                    <td>
                                        <?php if ($jadwal['lokasi']): ?>
                                            <strong><?php echo $jadwal['lokasi']; ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">Lokasi belum ditentukan</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th><i class="bi bi-people"></i> Peserta:</th>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo $peserta_text[$jadwal['peserta']] ?? ucfirst($jadwal['peserta']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th><i class="bi bi-person-circle"></i> Dibuat Oleh:</th>
                                    <td>
                                        <?php echo $jadwal['nama_lengkap']; ?>
                                        <small class="text-muted">(<?php echo $jadwal['role']; ?>)</small>
                                    </td>
                                </tr>
                                <tr>
                                    <th><i class="bi bi-calendar-plus"></i> Dibuat Pada:</th>
                                    <td><?php echo date('d/m/Y H:i', strtotime($jadwal['created_at'])); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <?php if (in_array($_SESSION['role'], ['admin', 'kader'])): ?>
                    <a href="edit.php?id=<?php echo $jadwal['id']; ?>" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                    <a href="delete.php?id=<?php echo $jadwal['id']; ?>" 
                       class="btn btn-danger" 
                       onclick="return confirm('Yakin ingin menghapus jadwal ini?')">
                        <i class="bi bi-trash"></i> Hapus
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Informasi Tambahan -->
            <div class="card card-posyandu mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Informasi</h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        Jadwal ini akan tampil di dashboard sesuai dengan tipe dan pesertanya.
                    </p>
                    <p class="small text-muted">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        Orang tua dapat melihat jadwal yang relevan dengan data balita mereka.
                    </p>
                    <p class="small text-muted">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        Kader dapat mengelola semua jadwal kecuali yang dibuat oleh admin.
                    </p>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card card-posyandu">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-lightning-charge"></i> Aksi Cepat</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="create.php" class="btn btn-outline-primary">
                            <i class="bi bi-plus-circle"></i> Buat Jadwal Baru
                        </a>
                        <a href="index.php?tipe=<?php echo $jadwal['tipe']; ?>" class="btn btn-outline-info">
                            <i class="bi bi-filter"></i> Lihat Semua <?php echo $tipe_text[$jadwal['tipe']] ?? $jadwal['tipe']; ?>
                        </a>
                        <a href="index.php?bulan=<?php echo date('Y-m', strtotime($jadwal['tanggal'])); ?>" class="btn btn-outline-success">
                            <i class="bi bi-calendar-month"></i> Lihat Jadwal Bulan Ini
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>