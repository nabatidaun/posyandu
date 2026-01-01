<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$page_title = "Grafik Pertumbuhan";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Filter
$filter_balita = isset($_GET['balita_id']) ? (int)$_GET['balita_id'] : 0;

// Ambil data balita untuk dropdown
$query_balita = "SELECT id, nama FROM balita ORDER BY nama";
$result_balita = mysqli_query($conn, $query_balita);

// Ambil data untuk grafik
$data_grafik = [];
$labels = [];
$data_berat = [];
$data_tinggi = [];

if ($filter_balita > 0) {
    $query = "SELECT * FROM penimbangan 
              WHERE balita_id = $filter_balita 
              ORDER BY tanggal ASC";
    $result = mysqli_query($conn, $query);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $labels[] = date('d/m/Y', strtotime($row['tanggal']));
        $data_berat[] = $row['berat'];
        $data_tinggi[] = $row['tinggi'];
    }
    
    // Ambil info balita
    $query_balita_info = "SELECT * FROM balita WHERE id = $filter_balita";
    $result_balita_info = mysqli_query($conn, $query_balita_info);
    $balita_info = mysqli_fetch_assoc($result_balita_info);
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-graph-up"></i> Grafik Pertumbuhan</h2>
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Filter -->
    <div class="card card-posyandu mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Pilih Balita</label>
                    <select class="form-select" name="balita_id" required onchange="this.form.submit()">
                        <option value="">Pilih Balita...</option>
                        <?php while ($balita = mysqli_fetch_assoc($result_balita)): ?>
                        <option value="<?php echo $balita['id']; ?>" 
                            <?php echo ($filter_balita == $balita['id']) ? 'selected' : ''; ?>>
                            <?php echo $balita['nama']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if ($filter_balita > 0 && count($labels) > 0): ?>
        <!-- Info Balita -->
        <?php if ($balita_info): ?>
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="card-title">Nama Balita</h6>
                        <h4><?php echo $balita_info['nama']; ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6 class="card-title">Total Pengukuran</h6>
                        <h4><?php echo count($labels); ?> Kali</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6 class="card-title">Periode</h6>
                        <h4>
                            <?php echo count($labels) > 0 ? $labels[0] : '-'; ?> 
                            s/d 
                            <?php echo count($labels) > 0 ? $labels[count($labels)-1] : '-'; ?>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Grafik Berat Badan -->
        <div class="card card-posyandu mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-speedometer2"></i> Grafik Perkembangan Berat Badan</h5>
            </div>
            <div class="card-body">
                <canvas id="chartBerat" height="100"></canvas>
            </div>
        </div>

        <!-- Grafik Tinggi Badan -->
        <div class="card card-posyandu">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-arrow-up"></i> Grafik Perkembangan Tinggi Badan</h5>
            </div>
            <div class="card-body">
                <canvas id="chartTinggi" height="100"></canvas>
            </div>
        </div>

        <!-- Tabel Data -->
        <div class="card card-posyandu mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-table"></i> Data Detail Pengukuran</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>Berat (kg)</th>
                                <th>Tinggi (cm)</th>
                                <th>Lingkar Kepala</th>
                                <th>IMT</th>
                                <th>Status Gizi</th>
                                <th>Periode (hari)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $prev_date = null;
                            for ($i = 0; $i < count($labels); $i++): 
                                // Ambil data lengkap
                                $query_row = "SELECT * FROM penimbangan 
                                            WHERE balita_id = $filter_balita 
                                            ORDER BY tanggal ASC 
                                            LIMIT 1 OFFSET $i";
                                $result_row = mysqli_query($conn, $query_row);
                                $row = mysqli_fetch_assoc($result_row);
                                
                                // Hitung IMT
                                $tinggi_m = $row['tinggi'] / 100;
                                $imt = $row['berat'] / ($tinggi_m * $tinggi_m);
                                
                                // Hitung selisih hari
                                $current_date = new DateTime($row['tanggal']);
                                $hari = 0;
                                if ($prev_date) {
                                    $interval = $prev_date->diff($current_date);
                                    $hari = $interval->days;
                                }
                                $prev_date = $current_date;
                            ?>
                            <tr>
                                <td><?php echo $i+1; ?></td>
                                <td><?php echo $labels[$i]; ?></td>
                                <td><strong><?php echo $data_berat[$i]; ?> kg</strong></td>
                                <td><?php echo $data_tinggi[$i]; ?> cm</td>
                                <td><?php echo $row['lingkar_kepala'] ? $row['lingkar_kepala'].' cm' : '-'; ?></td>
                                <td><?php echo number_format($imt, 2); ?></td>
                                <td>
                                    <?php
                                    if ($imt < 14) echo '<span class="badge bg-danger">Sangat Kurus</span>';
                                    elseif ($imt < 16) echo '<span class="badge bg-warning">Kurus</span>';
                                    elseif ($imt < 18) echo '<span class="badge bg-success">Normal</span>';
                                    elseif ($imt < 20) echo '<span class="badge bg-warning">Berlebih</span>';
                                    else echo '<span class="badge bg-danger">Obesitas</span>';
                                    ?>
                                </td>
                                <td><?php echo $hari > 0 ? $hari.' hari' : '-'; ?></td>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <script>
        // Grafik Berat Badan
        const ctxBerat = document.getElementById('chartBerat').getContext('2d');
        const chartBerat = new Chart(ctxBerat, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Berat Badan (kg)',
                    data: <?php echo json_encode($data_berat); ?>,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#4e73df'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Berat: ' + context.parsed.y + ' kg';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        title: {
                            display: true,
                            text: 'Berat (kg)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Tanggal Pengukuran'
                        }
                    }
                }
            }
        });

        // Grafik Tinggi Badan
        const ctxTinggi = document.getElementById('chartTinggi').getContext('2d');
        const chartTinggi = new Chart(ctxTinggi, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Tinggi Badan (cm)',
                    data: <?php echo json_encode($data_tinggi); ?>,
                    borderColor: '#1cc88a',
                    backgroundColor: 'rgba(28, 200, 138, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#1cc88a'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Tinggi: ' + context.parsed.y + ' cm';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        title: {
                            display: true,
                            text: 'Tinggi (cm)'
                        }
                    }
                }
            }
        });
        </script>

    <?php elseif ($filter_balita > 0): ?>
        <!-- Tidak ada data -->
        <div class="text-center py-5">
            <div class="text-muted">
                <i class="bi bi-bar-chart display-1"></i>
                <h4>Belum ada data penimbangan</h4>
                <p>Untuk balita ini belum ada data penimbangan yang dapat ditampilkan dalam grafik.</p>
                <a href="create.php?balita_id=<?php echo $filter_balita; ?>" class="btn btn-posyandu">
                    <i class="bi bi-plus-circle"></i> Input Data Penimbangan
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Pilih balita dulu -->
        <div class="text-center py-5">
            <div class="text-muted">
                <i class="bi bi-person-badge display-1"></i>
                <h4>Pilih Balita Terlebih Dahulu</h4>
                <p>Silakan pilih balita dari dropdown di atas untuk melihat grafik pertumbuhannya.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>