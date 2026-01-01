<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$page_title = "Pengingat Imunisasi";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Ambil balita yang perlu imunisasi
$today = date('Y-m-d');
$next_month = date('Y-m-d', strtotime('+1 month'));

// Query untuk balita yang belum lengkap imunisasinya
$query = "SELECT 
            b.id as balita_id,
            b.nama as nama_balita,
            b.tanggal_lahir,
            TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) as usia_bulan,
            GROUP_CONCAT(DISTINCT i.jenis_imunisasi_id) as sudah_diberikan,
            COUNT(i.id) as total_imunisasi
          FROM balita b
          LEFT JOIN imunisasi i ON b.id = i.balita_id
          WHERE TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) <= 24
          GROUP BY b.id
          ORDER BY b.tanggal_lahir";

$result = mysqli_query($conn, $query);

// Ambil semua jenis imunisasi
$query_jenis = "SELECT * FROM jenis_imunisasi ORDER BY usia_min";
$result_jenis = mysqli_query($conn, $query_jenis);
$jenis_imunisasi = [];
while ($jenis = mysqli_fetch_assoc($result_jenis)) {
    $jenis_imunisasi[$jenis['id']] = $jenis;
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-bell"></i> Pengingat Imunisasi</h2>
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Statistik -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card bg-warning text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Belum Lengkap</h6>
                    <h4 class="mb-0" id="countBelumLengkap">0</h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6">
            <div class="card bg-danger text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Terlambat</h6>
                    <h4 class="mb-0" id="countTerlambat">0</h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6">
            <div class="card bg-info text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Bulan Ini</h6>
                    <h4 class="mb-0" id="countBulanIni">0</h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6">
            <div class="card bg-success text-white">
                <div class="card-body text-center py-3">
                    <h6 class="mb-1">Sudah Lengkap</h6>
                    <h4 class="mb-0" id="countLengkap">0</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card card-posyandu mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Filter Status</label>
                    <select class="form-select" id="filterStatus">
                        <option value="all">Semua Status</option>
                        <option value="belum">Belum Lengkap</option>
                        <option value="terlambat">Terlambat</option>
                        <option value="bulanini">Bulan Ini</option>
                        <option value="lengkap">Sudah Lengkap</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Cari Balita</label>
                    <input type="text" class="form-control" id="searchBalita" placeholder="Cari nama balita...">
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Balita -->
    <div class="card card-posyandu">
        <div class="card-header">
            <h5 class="mb-0">Daftar Balita dan Status Imunisasi</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-posyandu mb-0" id="reminderTable">
                    <thead>
                        <tr>
                            <th>Balita</th>
                            <th>Usia</th>
                            <th>Status Imunisasi</th>
                            <th>Yang Belum</th>
                            <th>Rekomendasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $count_belum = 0;
                        $count_terlambat = 0;
                        $count_bulan_ini = 0;
                        $count_lengkap = 0;
                        
                        while ($balita = mysqli_fetch_assoc($result)): 
                            $usia_bulan = $balita['usia_bulan'];
                            $sudah_diberikan = $balita['sudah_diberikan'] ? explode(',', $balita['sudah_diberikan']) : [];
                            
                            // Tentukan imunisasi yang seharusnya sudah diberikan
                            $seharusnya_sudah = [];
                            $belum_diberikan = [];
                            $terlambat = [];
                            $bulan_ini = [];
                            
                            foreach ($jenis_imunisasi as $id => $jenis) {
                                if ($usia_bulan >= $jenis['usia_min'] && $usia_bulan <= $jenis['usia_max']) {
                                    $seharusnya_sudah[] = $jenis['kode'];
                                    
                                    if (!in_array($id, $sudah_diberikan)) {
                                        $belum_diberikan[] = $jenis['kode'];
                                        
                                        // Cek apakah terlambat
                                        if ($usia_bulan > $jenis['usia_max']) {
                                            $terlambat[] = $jenis['kode'];
                                        }
                                        // Cek apakah harus bulan ini
                                        elseif ($usia_bulan >= $jenis['usia_min'] && $usia_bulan <= $jenis['usia_max']) {
                                            $bulan_ini[] = $jenis['kode'];
                                        }
                                    }
                                }
                            }
                            
                            // Tentukan status
                            if (count($belum_diberikan) == 0) {
                                $status = 'lengkap';
                                $status_text = '<span class="badge bg-success">Lengkap</span>';
                                $count_lengkap++;
                            } elseif (count($terlambat) > 0) {
                                $status = 'terlambat';
                                $status_text = '<span class="badge bg-danger">Terlambat</span>';
                                $count_terlambat++;
                            } elseif (count($bulan_ini) > 0) {
                                $status = 'bulanini';
                                $status_text = '<span class="badge bg-warning">Bulan Ini</span>';
                                $count_bulan_ini++;
                            } else {
                                $status = 'belum';
                                $status_text = '<span class="badge bg-info">Belum Lengkap</span>';
                                $count_belum++;
                            }
                        ?>
                        <tr class="reminder-row" data-status="<?php echo $status; ?>">
                            <td>
                                <strong><?php echo $balita['nama_balita']; ?></strong><br>
                                <small class="text-muted">ID: <?php echo $balita['balita_id']; ?></small>
                            </td>
                            <td>
                                <?php echo $usia_bulan; ?> bulan<br>
                                <small class="text-muted">Lahir: <?php echo date('d/m/Y', strtotime($balita['tanggal_lahir'])); ?></small>
                            </td>
                            <td>
                                <?php echo $status_text; ?><br>
                                <small><?php echo $balita['total_imunisasi']; ?> kali imunisasi</small>
                            </td>
                            <td>
                                <?php if (count($belum_diberikan) > 0): ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($belum_diberikan as $kode): ?>
                                            <span class="badge bg-danger"><?php echo $kode; ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-success">Sudah lengkap</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php 
                                    $rekomendasi = array_slice($belum_diberikan, 0, 3);
                                    foreach ($rekomendasi as $kode): 
                                        $jenis_info = null;
                                        foreach ($jenis_imunisasi as $jenis) {
                                            if ($jenis['kode'] == $kode) {
                                                $jenis_info = $jenis;
                                                break;
                                            }
                                        }
                                    ?>
                                        <span class="badge bg-primary" 
                                              title="<?php echo $jenis_info['nama'] ?? $kode; ?>">
                                            <?php echo $kode; ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count($belum_diberikan) > 3): ?>
                                        <span class="badge bg-secondary">+<?php echo count($belum_diberikan) - 3; ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="../balita/detail.php?id=<?php echo $balita['balita_id']; ?>" 
                                       class="btn btn-info" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="create.php?balita_id=<?php echo $balita['balita_id']; ?>" 
                                       class="btn btn-success" title="Input Imunisasi">
                                        <i class="bi bi-plus-circle"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Update counter
document.getElementById('countBelumLengkap').textContent = <?php echo $count_belum; ?>;
document.getElementById('countTerlambat').textContent = <?php echo $count_terlambat; ?>;
document.getElementById('countBulanIni').textContent = <?php echo $count_bulan_ini; ?>;
document.getElementById('countLengkap').textContent = <?php echo $count_lengkap; ?>;

// Filter functionality
document.getElementById('filterStatus').addEventListener('change', function() {
    const status = this.value;
    const rows = document.querySelectorAll('.reminder-row');
    
    rows.forEach(row => {
        if (status === 'all' || row.getAttribute('data-status') === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Search functionality
document.getElementById('searchBalita').addEventListener('input', function() {
    const search = this.value.toLowerCase();
    const rows = document.querySelectorAll('.reminder-row');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(search)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Auto refresh setiap 30 detik (opsional)
setTimeout(function() {
    window.location.reload();
}, 30000); // 30 detik
</script>

<?php include '../../includes/footer.php'; ?>