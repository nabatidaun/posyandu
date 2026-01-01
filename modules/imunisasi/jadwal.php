<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$page_title = "Jadwal Imunisasi";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Ambil semua jenis imunisasi
$query = "SELECT * FROM jenis_imunisasi ORDER BY usia_min, kode";
$result = mysqli_query($conn, $query);
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-calendar-check"></i> Jadwal Imunisasi Standar</h2>
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Informasi -->
    <div class="alert alert-info mb-4">
        <h5><i class="bi bi-info-circle"></i> Panduan Jadwal Imunisasi</h5>
        <p class="mb-0">
            Jadwal imunisasi mengikuti rekomendasi Kementerian Kesehatan RI. 
            Imunisasi wajib diberikan sesuai usia minimal dan maksimal yang direkomendasikan.
        </p>
    </div>

    <!-- Timeline Jadwal -->
    <div class="card card-posyandu mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-timeline"></i> Timeline Imunisasi 0-24 Bulan</h5>
        </div>
        <div class="card-body">
            <div class="timeline">
                <?php
                // Buat timeline per bulan (0-24 bulan)
                for ($bulan = 0; $bulan <= 24; $bulan++):
                    // Cari imunisasi yang sesuai bulan ini
                    $query_bulan = "SELECT * FROM jenis_imunisasi 
                                   WHERE usia_min <= $bulan AND usia_max >= $bulan 
                                   ORDER BY usia_min";
                    $result_bulan = mysqli_query($conn, $query_bulan);
                    $count = mysqli_num_rows($result_bulan);
                    
                    if ($count > 0):
                ?>
                <div class="timeline-item mb-4">
                    <div class="timeline-badge bg-primary"><?php echo $bulan; ?></div>
                    <div class="timeline-content">
                        <h6>Bulan ke-<?php echo $bulan; ?></h6>
                        <div class="row">
                            <?php while ($jenis = mysqli_fetch_assoc($result_bulan)): ?>
                            <div class="col-md-4 mb-2">
                                <div class="card border border-<?php echo $jenis['booster'] ? 'success' : 'primary'; ?>">
                                    <div class="card-body py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong class="text-<?php echo $jenis['booster'] ? 'success' : 'primary'; ?>">
                                                    <?php echo $jenis['kode']; ?>
                                                </strong>
                                                <br>
                                                <small><?php echo $jenis['nama']; ?></small>
                                            </div>
                                            <span class="badge bg-<?php echo $jenis['booster'] ? 'success' : 'primary'; ?>">
                                                <?php echo $jenis['dosis']; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
                <?php endif; endfor; ?>
            </div>
        </div>
    </div>

    <!-- Tabel Detail -->
    <div class="card card-posyandu">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-table"></i> Detail Jenis Imunisasi</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-posyandu mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Imunisasi</th>
                            <th>Usia Minimal</th>
                            <th>Usia Maksimal</th>
                            <th>Dosis</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($result, 0);
                        while ($jenis = mysqli_fetch_assoc($result)): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge <?php echo $jenis['booster'] ? 'bg-success' : 'bg-primary'; ?>">
                                    <?php echo $jenis['kode']; ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo $jenis['nama']; ?></strong>
                            </td>
                            <td><?php echo $jenis['usia_min']; ?> bulan</td>
                            <td><?php echo $jenis['usia_max']; ?> bulan</td>
                            <td><?php echo $jenis['dosis']; ?></td>
                            <td><small><?php echo $jenis['deskripsi']; ?></small></td>
                            <td>
                                <?php if ($jenis['booster']): ?>
                                <span class="badge bg-success">Booster</span>
                                <?php else: ?>
                                <span class="badge bg-primary">Wajib</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Catatan Penting -->
    <div class="card card-posyandu mt-4">
        <div class="card-header bg-warning">
            <h5 class="mb-0 text-white"><i class="bi bi-exclamation-triangle"></i> Catatan Penting</h5>
        </div>
        <div class="card-body">
            <ul>
                <li>Imunisasi <strong>HB-0</strong> harus diberikan dalam waktu 12 jam setelah lahir</li>
                <li>Imunisasi <strong>BCG</strong> diberikan sebelum usia 2 bulan</li>
                <li>Jarak minimal antar dosis DPT-HB-Hib adalah 4 minggu</li>
                <li>Imunisasi <strong>Campak</strong> diberikan pada usia 9 bulan</li>
                <li>Booster diberikan untuk mempertahankan kekebalan tubuh</li>
                <li>Jika jadwal terlewat, segera konsultasi dengan petugas kesehatan</li>
            </ul>
        </div>
    </div>
</div>

<style>
/* Timeline styling */
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}

.timeline-item {
    position: relative;
}

.timeline-badge {
    position: absolute;
    left: -30px;
    top: 0;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
}

.timeline-content {
    padding: 10px 15px;
    background: #f8f9fa;
    border-radius: 5px;
    margin-left: 20px;
}
</style>

<?php include '../../includes/footer.php'; ?>