<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Ambil data balita
$query = "SELECT * FROM balita WHERE id = $id";
$result = mysqli_query($conn, $query);
$balita = mysqli_fetch_assoc($result);

if (!$balita) {
    header('Location: index.php');
    exit();
}

// Hitung umur
$birthDate = new DateTime($balita['tanggal_lahir']);
$today = new DateTime();
$diff = $today->diff($birthDate);
$usia = $diff->y . ' tahun ' . $diff->m . ' bulan ' . $diff->d . ' hari';

// Ambil riwayat penimbangan
$query_timbang = "SELECT * FROM penimbangan WHERE balita_id = $id ORDER BY tanggal DESC LIMIT 5";
$result_timbang = mysqli_query($conn, $query_timbang);

// Ambil riwayat imunisasi
$query_imunisasi = "SELECT * FROM imunisasi WHERE balita_id = $id ORDER BY tanggal DESC LIMIT 5";
$result_imunisasi = mysqli_query($conn, $query_imunisasi);

$page_title = "Detail Balita - " . $balita['nama'];
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-4">
            <!-- Profil Card -->
            <div class="card card-posyandu mb-4">
                <div class="card-body text-center">
                    <div class="avatar-lg bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 100px; height: 100px;">
                        <h2 class="mb-0"><?php echo substr($balita['nama'], 0, 1); ?></h2>
                    </div>
                    
                    <h4><?php echo $balita['nama']; ?></h4>
                    <p class="text-muted">ID: <?php echo $balita['id']; ?> | NIK: <?php echo $balita['nik']; ?></p>
                    
                    <div class="row mt-4">
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <small class="text-muted">Jenis Kelamin</small>
                                <p class="mb-0">
                                    <?php if ($balita['jenis_kelamin'] == 'L'): ?>
                                        <i class="bi bi-gender-male text-info"></i> Laki-laki
                                    <?php else: ?>
                                        <i class="bi bi-gender-female text-warning"></i> Perempuan
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <small class="text-muted">Umur</small>
                                <p class="mb-0"><?php echo $usia; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer">
                    <div class="d-grid gap-2">
                        <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-warning">
                            <i class="bi bi-pencil"></i> Edit Data
                        </a>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Info Kontak -->
            <div class="card card-posyandu">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-telephone"></i> Kontak & Alamat</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <i class="bi bi-person-badge"></i> 
                        <strong>Ibu:</strong> <?php echo $balita['nama_ibu']; ?>
                    </p>
                    <p class="mb-2">
                        <i class="bi bi-person-badge"></i> 
                        <strong>Ayah:</strong> <?php echo $balita['nama_ayah'] ?: '-'; ?>
                    </p>
                    <p class="mb-2">
                        <i class="bi bi-telephone"></i> 
                        <strong>Telepon:</strong> <?php echo $balita['no_telepon'] ?: '-'; ?>
                    </p>
                    <hr>
                    <p class="mb-0">
                        <i class="bi bi-geo-alt"></i> 
                        <strong>Alamat:</strong><br>
                        <?php echo nl2br($balita['alamat']); ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <!-- Riwayat Penimbangan -->
            <div class="card card-posyandu mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-clipboard-data"></i> Riwayat Penimbangan Terbaru</h6>
                    <a href="../penimbangan/create.php?balita_id=<?php echo $id; ?>" class="btn btn-sm btn-success">
                        <i class="bi bi-plus"></i> Tambah
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Berat (kg)</th>
                                    <th>Tinggi (cm)</th>
                                    <th>Lingkar Kepala</th>
                                    <th>Catatan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result_timbang) > 0): ?>
                                    <?php while ($timbang = mysqli_fetch_assoc($result_timbang)): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($timbang['tanggal'])); ?></td>
                                        <td><strong><?php echo $timbang['berat']; ?></strong> kg</td>
                                        <td><?php echo $timbang['tinggi']; ?> cm</td>
                                        <td><?php echo $timbang['lingkar_kepala']; ?> cm</td>
                                        <td><small><?php echo substr($timbang['catatan'], 0, 30); ?>...</small></td>
                                        <td>
                                            <a href="../penimbangan/edit.php?id=<?php echo $timbang['id']; ?>" class="btn btn-sm btn-outline-warning">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted">
                                            Belum ada data penimbangan
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="../penimbangan/index.php?balita_id=<?php echo $id; ?>" class="btn btn-sm btn-outline-primary">
                        Lihat Semua <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
            
            <!-- Riwayat Imunisasi -->
            <div class="card card-posyandu">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-heart-pulse"></i> Riwayat Imunisasi</h6>
                    <a href="../imunisasi/create.php?balita_id=<?php echo $id; ?>" class="btn btn-sm btn-success">
                        <i class="bi bi-plus"></i> Tambah
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis Imunisasi</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result_imunisasi) > 0): ?>
                                    <?php while ($imunisasi = mysqli_fetch_assoc($result_imunisasi)): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($imunisasi['tanggal'])); ?></td>
                                        <td><strong><?php echo $imunisasi['jenis']; ?></strong></td>
                                        <td><small><?php echo substr($imunisasi['keterangan'], 0, 40); ?>...</small></td>
                                        <td>
                                            <a href="../imunisasi/edit.php?id=<?php echo $imunisasi['id']; ?>" class="btn btn-sm btn-outline-warning">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">
                                            Belum ada data imunisasi
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="../imunisasi/index.php?balita_id=<?php echo $id; ?>" class="btn btn-sm btn-outline-primary">
                        Lihat Semua <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
            
            <!-- Grafik Pertumbuhan -->
            <div class="card card-posyandu mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Grafik Pertumbuhan Berat Badan</h6>
                </div>
                <div class="card-body">
                    <canvas id="growthChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Grafik pertumbuhan
const ctx = document.getElementById('growthChart').getContext('2d');
const growthChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'],
        datasets: [{
            label: 'Berat Badan (kg)',
            data: [<?php 
                // Data dummy untuk contoh
                echo '8.5, 8.7, 9.0, 9.2, 9.5, 9.8';
            ?>],
            borderColor: '#4e73df',
            backgroundColor: 'rgba(78, 115, 223, 0.1)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: true,
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                title: {
                    display: true,
                    text: 'Berat (kg)'
                }
            }
        }
    }
});
</script>

<?php include '../../includes/footer.php'; ?>