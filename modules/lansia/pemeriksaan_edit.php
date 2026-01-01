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
    header('Location: ../../dashboard_admin.php');
    exit();
}

// Cek parameter id pemeriksaan
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID pemeriksaan tidak valid!";
    header('Location: ../lansia/index.php');
    exit();
}

$pemeriksaan_id = (int)$_GET['id'];

// Ambil data pemeriksaan beserta data lansia
$query_pemeriksaan = "SELECT pl.*, l.nama as nama_lansia, l.nik as nik_lansia, l.id as lansia_id 
                      FROM pemeriksaan_lansia pl
                      JOIN lansia l ON pl.lansia_id = l.id
                      WHERE pl.id = $pemeriksaan_id";
$result_pemeriksaan = mysqli_query($conn, $query_pemeriksaan);

if (mysqli_num_rows($result_pemeriksaan) == 0) {
    $_SESSION['error'] = "Data pemeriksaan tidak ditemukan!";
    header('Location: ../lansia/index.php');
    exit();
}

$pemeriksaan = mysqli_fetch_assoc($result_pemeriksaan);
$lansia_id = $pemeriksaan['lansia_id'];

$page_title = "Edit Pemeriksaan Lansia";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Proses form submit
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil dan sanitize data
    $tanggal = clean_input($_POST['tanggal'] ?? '');
    $tekanan_darah = clean_input($_POST['tekanan_darah'] ?? '');
    $gula_darah = !empty($_POST['gula_darah']) ? (float)clean_input($_POST['gula_darah']) : null;
    $kolesterol = !empty($_POST['kolesterol']) ? (float)clean_input($_POST['kolesterol']) : null;
    $berat_badan = !empty($_POST['berat_badan']) ? (float)clean_input($_POST['berat_badan']) : null;
    $keluhan = clean_input($_POST['keluhan'] ?? '');
    $tindakan = clean_input($_POST['tindakan'] ?? '');
    $pemeriksa = clean_input($_POST['pemeriksa'] ?? '');
    
    // Validasi
    if (empty($tanggal)) {
        $errors[] = "Tanggal pemeriksaan wajib diisi!";
    }
    
    if (empty($pemeriksa)) {
        $errors[] = "Nama pemeriksa wajib diisi!";
    }
    
    // Validasi format tekanan darah
    if (!empty($tekanan_darah) && !preg_match('/^\d{2,3}\/\d{2,3}$/', $tekanan_darah)) {
        $errors[] = "Format tekanan darah tidak valid! Gunakan format: 120/80";
    }
    
    // Validasi nilai medis
    if ($gula_darah !== null && ($gula_darah < 20 || $gula_darah > 1000)) {
        $errors[] = "Nilai gula darah tidak valid (20-1000 mg/dL)!";
    }
    
    if ($kolesterol !== null && ($kolesterol < 50 || $kolesterol > 500)) {
        $errors[] = "Nilai kolesterol tidak valid (50-500 mg/dL)!";
    }
    
    if ($berat_badan !== null && ($berat_badan < 20 || $berat_badan > 200)) {
        $errors[] = "Nilai berat badan tidak valid (20-200 kg)!";
    }
    
    // Jika tidak ada error, update ke database
    if (empty($errors)) {
        // Gunakan NULL jika nilai kosong
        $tekanan_darah_db = !empty($tekanan_darah) ? "'$tekanan_darah'" : "NULL";
        $gula_darah_db = $gula_darah !== null ? $gula_darah : "NULL";
        $kolesterol_db = $kolesterol !== null ? $kolesterol : "NULL";
        $berat_badan_db = $berat_badan !== null ? $berat_badan : "NULL";
        $keluhan_db = !empty($keluhan) ? "'$keluhan'" : "NULL";
        $tindakan_db = !empty($tindakan) ? "'$tindakan'" : "NULL";
        
        $query = "UPDATE pemeriksaan_lansia SET 
                  tanggal = '$tanggal',
                  tekanan_darah = $tekanan_darah_db,
                  gula_darah = $gula_darah_db,
                  kolesterol = $kolesterol_db,
                  berat_badan = $berat_badan_db,
                  keluhan = $keluhan_db,
                  tindakan = $tindakan_db,
                  pemeriksa = '$pemeriksa'
                  WHERE id = $pemeriksaan_id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Data pemeriksaan berhasil diperbarui!";
            
            // Refresh data
            $query_pemeriksaan = "SELECT pl.*, l.nama as nama_lansia, l.nik as nik_lansia 
                                  FROM pemeriksaan_lansia pl
                                  JOIN lansia l ON pl.lansia_id = l.id
                                  WHERE pl.id = $pemeriksaan_id";
            $result_pemeriksaan = mysqli_query($conn, $query_pemeriksaan);
            $pemeriksaan = mysqli_fetch_assoc($result_pemeriksaan);
            
            $success = true;
        } else {
            $errors[] = "Gagal memperbarui data: " . mysqli_error($conn);
        }
    }
}

// Format nilai untuk form (NULL menjadi empty string)
function formatForForm($value) {
    return $value !== null ? $value : '';
}
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../../dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="../lansia/index.php">Data Lansia</a></li>
                    <li class="breadcrumb-item"><a href="../lansia/detail.php?id=<?php echo $lansia_id; ?>">Detail Lansia</a></li>
                    <li class="breadcrumb-item"><a href="pemeriksaan_detail.php?id=<?php echo $pemeriksaan_id; ?>">Detail Pemeriksaan</a></li>
                    <li class="breadcrumb-item active">Edit Pemeriksaan</li>
                </ol>
            </nav>
            
            <div class="card card-posyandu">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="bi bi-clipboard2-check"></i> Edit Data Pemeriksaan
                    </h4>
                </div>
                
                <div class="card-body">
                    <!-- Info Lansia & Pemeriksaan -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card bg-primary text-white">
                                <div class="card-body py-2">
                                    <h6 class="mb-1">Data Lansia</h6>
                                    <p class="mb-0">
                                        <i class="bi bi-person"></i> <?php echo $pemeriksaan['nama_lansia']; ?> |
                                        <i class="bi bi-person-badge"></i> <?php echo $pemeriksaan['nik_lansia']; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-info text-white">
                                <div class="card-body py-2">
                                    <h6 class="mb-1">Data Pemeriksaan</h6>
                                    <p class="mb-0">
                                        <i class="bi bi-calendar"></i> <?php echo date('d/m/Y', strtotime($pemeriksaan['tanggal'])); ?> |
                                        ID: <?php echo $pemeriksaan['id']; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notifikasi -->
                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <h6><i class="bi bi-exclamation-triangle"></i> Terjadi Kesalahan:</h6>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Form Pemeriksaan -->
                    <form method="POST" action="" id="editPemeriksaanForm">
                        <div class="row">
                            <!-- Kolom Kiri -->
                            <div class="col-md-6">
                                <!-- Tanggal Pemeriksaan -->
                                <div class="mb-3">
                                    <label class="form-label">Tanggal Pemeriksaan <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="tanggal" 
                                           value="<?php echo htmlspecialchars($_POST['tanggal'] ?? $pemeriksaan['tanggal']); ?>" 
                                           required max="<?php echo date('Y-m-d'); ?>">
                                    <small class="text-muted">Tanggal saat pemeriksaan dilakukan</small>
                                </div>
                                
                                <!-- Tekanan Darah -->
                                <div class="mb-3">
                                    <label class="form-label">Tekanan Darah</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="tekanan_darah" 
                                               value="<?php echo htmlspecialchars($_POST['tekanan_darah'] ?? $pemeriksaan['tekanan_darah'] ?? ''); ?>" 
                                               placeholder="120/80" pattern="\d{2,3}/\d{2,3}"
                                               title="Format: sistol/diastol (contoh: 120/80)">
                                        <span class="input-group-text">mmHg</span>
                                    </div>
                                    <small class="text-muted">
                                        Format: Sistol/Diastol. Normal: 120/80 mmHg
                                        <span id="tekananDarahInfo" class="ms-2">
                                            <?php if (!empty($pemeriksaan['tekanan_darah'])): 
                                                $parts = explode('/', $pemeriksaan['tekanan_darah']);
                                                if (count($parts) == 2):
                                                    $sistol = (int)$parts[0];
                                                    $diastol = (int)$parts[1];
                                                    if ($sistol < 120 && $diastol < 80):
                                                        echo '<span class="text-success">Normal</span>';
                                                    elseif ($sistol >= 140 || $diastol >= 90):
                                                        echo '<span class="text-danger">Hipertensi</span>';
                                                    else:
                                                        echo '<span class="text-warning">Batas Normal</span>';
                                                    endif;
                                                endif;
                                            endif; ?>
                                        </span>
                                    </small>
                                </div>
                                
                                <!-- Gula Darah -->
                                <div class="mb-3">
                                    <label class="form-label">Gula Darah</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" name="gula_darah" 
                                               value="<?php echo htmlspecialchars($_POST['gula_darah'] ?? formatForForm($pemeriksaan['gula_darah'])); ?>" 
                                               step="0.1" min="20" max="1000"
                                               placeholder="Contoh: 100">
                                        <span class="input-group-text">mg/dL</span>
                                    </div>
                                    <small class="text-muted">
                                        Kadar gula darah puasa. Normal: 70-100 mg/dL
                                        <span id="gulaDarahInfo" class="ms-2">
                                            <?php if ($pemeriksaan['gula_darah'] !== null): 
                                                $value = (float)$pemeriksaan['gula_darah'];
                                                if ($value < 70):
                                                    echo '<span class="text-danger">Hipoglikemia</span>';
                                                elseif ($value >= 70 && $value <= 100):
                                                    echo '<span class="text-success">Normal</span>';
                                                elseif ($value > 100 && $value < 126):
                                                    echo '<span class="text-warning">Pra-Diabetes</span>';
                                                else:
                                                    echo '<span class="text-danger">Diabetes</span>';
                                                endif;
                                            endif; ?>
                                        </span>
                                    </small>
                                </div>
                                
                                <!-- Kolesterol -->
                                <div class="mb-3">
                                    <label class="form-label">Kolesterol Total</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" name="kolesterol" 
                                               value="<?php echo htmlspecialchars($_POST['kolesterol'] ?? formatForForm($pemeriksaan['kolesterol'])); ?>" 
                                               step="0.1" min="50" max="500"
                                               placeholder="Contoh: 180">
                                        <span class="input-group-text">mg/dL</span>
                                    </div>
                                    <small class="text-muted">
                                        Kadar kolesterol total. Normal: <200 mg/dL
                                        <span id="kolesterolInfo" class="ms-2">
                                            <?php if ($pemeriksaan['kolesterol'] !== null): 
                                                $value = (float)$pemeriksaan['kolesterol'];
                                                if ($value < 200):
                                                    echo '<span class="text-success">Normal</span>';
                                                elseif ($value >= 200 && $value < 240):
                                                    echo '<span class="text-warning">Batas Tinggi</span>';
                                                else:
                                                    echo '<span class="text-danger">Tinggi</span>';
                                                endif;
                                            endif; ?>
                                        </span>
                                    </small>
                                </div>
                            </div>
                            
                            <!-- Kolom Kanan -->
                            <div class="col-md-6">
                                <!-- Berat Badan -->
                                <div class="mb-3">
                                    <label class="form-label">Berat Badan</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" name="berat_badan" 
                                               value="<?php echo htmlspecialchars($_POST['berat_badan'] ?? formatForForm($pemeriksaan['berat_badan'])); ?>" 
                                               step="0.1" min="20" max="200"
                                               placeholder="Contoh: 60.5">
                                        <span class="input-group-text">kg</span>
                                    </div>
                                    <small class="text-muted">
                                        Berat badan saat pemeriksaan
                                        <span id="beratBadanInfo" class="ms-2">
                                            <?php if ($pemeriksaan['berat_badan'] !== null): 
                                                $value = (float)$pemeriksaan['berat_badan'];
                                                $tinggi = 1.60; // asumsi tinggi rata-rata
                                                $imt = $value / ($tinggi * $tinggi);
                                                
                                                if ($imt < 18.5):
                                                    echo '<span class="text-warning">Kurus (IMT: ' . number_format($imt, 1) . ')</span>';
                                                elseif ($imt >= 18.5 && $imt < 25):
                                                    echo '<span class="text-success">Normal (IMT: ' . number_format($imt, 1) . ')</span>';
                                                elseif ($imt >= 25 && $imt < 30):
                                                    echo '<span class="text-warning">Gemuk (IMT: ' . number_format($imt, 1) . ')</span>';
                                                else:
                                                    echo '<span class="text-danger">Obesitas (IMT: ' . number_format($imt, 1) . ')</span>';
                                                endif;
                                            endif; ?>
                                        </span>
                                    </small>
                                </div>
                                
                                <!-- Pemeriksa -->
                                <div class="mb-3">
                                    <label class="form-label">Pemeriksa <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="pemeriksa" 
                                           value="<?php echo htmlspecialchars($_POST['pemeriksa'] ?? $pemeriksaan['pemeriksa']); ?>" 
                                           required placeholder="Nama dokter/bidan/perawat">
                                    <small class="text-muted">Nama tenaga kesehatan yang memeriksa</small>
                                </div>
                                
                                <!-- Keluhan -->
                                <div class="mb-3">
                                    <label class="form-label">Keluhan</label>
                                    <textarea class="form-control" name="keluhan" rows="3" 
                                              placeholder="Keluhan yang disampaikan lansia"><?php echo htmlspecialchars($_POST['keluhan'] ?? $pemeriksaan['keluhan'] ?? ''); ?></textarea>
                                    <small class="text-muted">Keluhan subjektif dari lansia</small>
                                </div>
                                
                                <!-- Tindakan -->
                                <div class="mb-3">
                                    <label class="form-label">Tindakan & Rekomendasi</label>
                                    <textarea class="form-control" name="tindakan" rows="3" 
                                              placeholder="Tindakan medis, resep obat, atau saran kesehatan"><?php echo htmlspecialchars($_POST['tindakan'] ?? $pemeriksaan['tindakan'] ?? ''); ?></textarea>
                                    <small class="text-muted">Tindakan yang dilakukan atau direkomendasikan</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Metadata -->
                        <div class="card bg-light mt-3">
                            <div class="card-body py-2">
                                <div class="row">
                                    <div class="col-md-4">
                                        <small class="text-muted">Dibuat:</small>
                                        <div><?php echo date('d/m/Y H:i', strtotime($pemeriksaan['created_at'])); ?></div>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">Terakhir Diperbarui:</small>
                                        <div><?php echo date('d/m/Y H:i'); ?></div>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">ID Pemeriksaan:</small>
                                        <div><strong><?php echo $pemeriksaan['id']; ?></strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tombol Aksi -->
                        <div class="d-flex justify-content-between mt-4">
                            <div>
                                <a href="pemeriksaan_detail.php?id=<?php echo $pemeriksaan_id; ?>" class="btn btn-info">
                                    <i class="bi bi-eye"></i> Lihat Detail
                                </a>
                                <a href="../lansia/detail.php?id=<?php echo $lansia_id; ?>" class="btn btn-secondary ms-2">
                                    <i class="bi bi-arrow-left"></i> Kembali ke Lansia
                                </a>
                            </div>
                            <div>
                                <button type="reset" class="btn btn-outline-warning me-2">
                                    <i class="bi bi-arrow-clockwise"></i> Reset
                                </button>
                                <button type="submit" class="btn btn-posyandu">
                                    <i class="bi bi-save"></i> Update Pemeriksaan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="card-footer">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i> 
                        Perubahan data pemeriksaan akan tercatat dalam riwayat.
                    </small>
                </div>
            </div>
            
            <!-- Informasi Nilai Normal -->
            <div class="card card-posyandu mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-clipboard2-data"></i> Interpretasi Nilai</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Parameter</th>
                                    <th>Normal</th>
                                    <th>Batas Tinggi</th>
                                    <th>Tinggi/Berisiko</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Tekanan Darah (mmHg)</td>
                                    <td><span class="badge bg-success"><120/80</span></td>
                                    <td><span class="badge bg-warning">120-139/80-89</span></td>
                                    <td><span class="badge bg-danger">≥140/90</span></td>
                                </tr>
                                <tr>
                                    <td>Gula Darah Puasa (mg/dL)</td>
                                    <td><span class="badge bg-success">70-100</span></td>
                                    <td><span class="badge bg-warning">100-125</span></td>
                                    <td><span class="badge bg-danger">≥126</span></td>
                                </tr>
                                <tr>
                                    <td>Kolesterol Total (mg/dL)</td>
                                    <td><span class="badge bg-success"><200</span></td>
                                    <td><span class="badge bg-warning">200-239</span></td>
                                    <td><span class="badge bg-danger">≥240</span></td>
                                </tr>
                                <tr>
                                    <td>IMT (kg/m²)</td>
                                    <td><span class="badge bg-success">18.5-25</span></td>
                                    <td><span class="badge bg-warning">25-30</span></td>
                                    <td><span class="badge bg-danger">≥30</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript untuk Real-time Validation -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Real-time validation sama seperti di create.php
    const tekananDarahInput = document.querySelector('input[name="tekanan_darah"]');
    const tekananDarahInfo = document.getElementById('tekananDarahInfo');
    const gulaDarahInput = document.querySelector('input[name="gula_darah"]');
    const gulaDarahInfo = document.getElementById('gulaDarahInfo');
    const kolesterolInput = document.querySelector('input[name="kolesterol"]');
    const kolesterolInfo = document.getElementById('kolesterolInfo');
    const beratBadanInput = document.querySelector('input[name="berat_badan"]');
    const beratBadanInfo = document.getElementById('beratBadanInfo');
    
    // Fungsi validasi tekanan darah
    if (tekananDarahInput && tekananDarahInfo) {
        tekananDarahInput.addEventListener('input', function() {
            const value = this.value.trim();
            updateTekananDarahInfo(value);
        });
        
        function updateTekananDarahInfo(value) {
            if (value && value.includes('/')) {
                const parts = value.split('/');
                const sistol = parseInt(parts[0]);
                const diastol = parseInt(parts[1]);
                
                if (!isNaN(sistol) && !isNaN(diastol)) {
                    if (sistol < 120 && diastol < 80) {
                        tekananDarahInfo.innerHTML = '<span class="text-success">Normal</span>';
                    } else if (sistol >= 140 || diastol >= 90) {
                        tekananDarahInfo.innerHTML = '<span class="text-danger">Hipertensi</span>';
                    } else {
                        tekananDarahInfo.innerHTML = '<span class="text-warning">Batas Normal</span>';
                    }
                }
            } else if (!value) {
                tekananDarahInfo.innerHTML = '';
            }
        }
    }
    
    // Fungsi validasi gula darah
    if (gulaDarahInput && gulaDarahInfo) {
        gulaDarahInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            updateGulaDarahInfo(value);
        });
        
        function updateGulaDarahInfo(value) {
            if (!isNaN(value)) {
                if (value < 70) {
                    gulaDarahInfo.innerHTML = '<span class="text-danger">Hipoglikemia</span>';
                } else if (value >= 70 && value <= 100) {
                    gulaDarahInfo.innerHTML = '<span class="text-success">Normal</span>';
                } else if (value > 100 && value < 126) {
                    gulaDarahInfo.innerHTML = '<span class="text-warning">Pra-Diabetes</span>';
                } else {
                    gulaDarahInfo.innerHTML = '<span class="text-danger">Diabetes</span>';
                }
            } else if (this.value === '') {
                gulaDarahInfo.innerHTML = '';
            }
        }
    }
    
    // Fungsi validasi kolesterol
    if (kolesterolInput && kolesterolInfo) {
        kolesterolInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            updateKolesterolInfo(value);
        });
        
        function updateKolesterolInfo(value) {
            if (!isNaN(value)) {
                if (value < 200) {
                    kolesterolInfo.innerHTML = '<span class="text-success">Normal</span>';
                } else if (value >= 200 && value < 240) {
                    kolesterolInfo.innerHTML = '<span class="text-warning">Batas Tinggi</span>';
                } else {
                    kolesterolInfo.innerHTML = '<span class="text-danger">Tinggi</span>';
                }
            } else if (this.value === '') {
                kolesterolInfo.innerHTML = '';
            }
        }
    }
    
    // Fungsi validasi berat badan
    if (beratBadanInput && beratBadanInfo) {
        beratBadanInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            updateBeratBadanInfo(value);
        });
        
        function updateBeratBadanInfo(value) {
            if (!isNaN(value)) {
                const tinggi = 1.60;
                const imt = value / (tinggi * tinggi);
                
                if (imt < 18.5) {
                    beratBadanInfo.innerHTML = `<span class="text-warning">Kurus (IMT: ${imt.toFixed(1)})</span>`;
                } else if (imt >= 18.5 && imt < 25) {
                    beratBadanInfo.innerHTML = `<span class="text-success">Normal (IMT: ${imt.toFixed(1)})</span>`;
                } else if (imt >= 25 && imt < 30) {
                    beratBadanInfo.innerHTML = `<span class="text-warning">Gemuk (IMT: ${imt.toFixed(1)})</span>`;
                } else {
                    beratBadanInfo.innerHTML = `<span class="text-danger">Obesitas (IMT: ${imt.toFixed(1)})</span>`;
                }
            } else if (this.value === '') {
                beratBadanInfo.innerHTML = '';
            }
        }
    }
    
    // Auto-format tekanan darah
    if (tekananDarahInput) {
        tekananDarahInput.addEventListener('blur', function() {
            let value = this.value.replace(/[^\d/]/g, '');
            if (value && !value.includes('/') && value.length >= 3) {
                value = value.slice(0, 3) + '/' + value.slice(3, 5);
                this.value = value;
                updateTekananDarahInfo(value);
            }
        });
    }
});

// Validasi form sebelum submit
document.getElementById('editPemeriksaanForm').addEventListener('submit', function(e) {
    const tanggal = document.querySelector('input[name="tanggal"]').value;
    const pemeriksa = document.querySelector('input[name="pemeriksa"]').value;
    
    if (!tanggal || !pemeriksa.trim()) {
        e.preventDefault();
        alert('Mohon lengkapi semua field yang wajib diisi!');
        return false;
    }
    
    const tekananDarah = document.querySelector('input[name="tekanan_darah"]').value;
    if (tekananDarah && !/^\d{2,3}\/\d{2,3}$/.test(tekananDarah)) {
        e.preventDefault();
        alert('Format tekanan darah tidak valid! Gunakan format: 120/80');
        return false;
    }
    
    return true;
});
</script>

<style>
.input-group-text {
    min-width: 80px;
}
.badge {
    font-size: 0.75em;
}
.table th {
    font-size: 0.9em;
}
</style>

<?php include '../../includes/footer.php'; ?>