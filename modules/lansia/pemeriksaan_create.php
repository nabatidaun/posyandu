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

// Cek parameter lansia_id
if (!isset($_GET['lansia_id']) || !is_numeric($_GET['lansia_id'])) {
    $_SESSION['error'] = "ID lansia tidak valid!";
    header('Location: ../lansia/index.php');
    exit();
}

$lansia_id = (int)$_GET['lansia_id'];

// Ambil data lansia untuk informasi
$query_lansia = "SELECT id, nama, nik FROM lansia WHERE id = $lansia_id";
$result_lansia = mysqli_query($conn, $query_lansia);

if (mysqli_num_rows($result_lansia) == 0) {
    $_SESSION['error'] = "Data lansia tidak ditemukan!";
    header('Location: ../lansia/index.php');
    exit();
}

$lansia = mysqli_fetch_assoc($result_lansia);

$page_title = "Tambah Pemeriksaan Lansia";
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
    
    // Validasi format tekanan darah (contoh: 120/80)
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
    
    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        // Gunakan NULL jika nilai kosong
        $gula_darah_db = $gula_darah !== null ? $gula_darah : 'NULL';
        $kolesterol_db = $kolesterol !== null ? $kolesterol : 'NULL';
        $berat_badan_db = $berat_badan !== null ? $berat_badan : 'NULL';
        
        $query = "INSERT INTO pemeriksaan_lansia 
                  (lansia_id, tanggal, tekanan_darah, gula_darah, kolesterol, berat_badan, keluhan, tindakan, pemeriksa) 
                  VALUES ($lansia_id, '$tanggal', " . 
                  ($tekanan_darah ? "'$tekanan_darah'" : "NULL") . ", " .
                  ($gula_darah !== null ? "$gula_darah" : "NULL") . ", " .
                  ($kolesterol !== null ? "$kolesterol" : "NULL") . ", " .
                  ($berat_badan !== null ? "$berat_badan" : "NULL") . ", " .
                  ($keluhan ? "'$keluhan'" : "NULL") . ", " .
                  ($tindakan ? "'$tindakan'" : "NULL") . ", " .
                  ($pemeriksa ? "'$pemeriksa'" : "NULL") . ")";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Data pemeriksaan berhasil ditambahkan!";
            header("Location: ../lansia/detail.php?id=$lansia_id");
            exit();
        } else {
            $errors[] = "Gagal menyimpan data: " . mysqli_error($conn);
        }
    }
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
                    <li class="breadcrumb-item active">Tambah Pemeriksaan</li>
                </ol>
            </nav>
            
            <div class="card card-posyandu">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="bi bi-clipboard2-plus"></i> Tambah Pemeriksaan Kesehatan
                    </h4>
                </div>
                
                <div class="card-body">
                    <!-- Info Lansia -->
                    <div class="card bg-primary text-white mb-4">
                        <div class="card-body py-3">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1"><?php echo $lansia['nama']; ?></h5>
                                    <p class="mb-0">
                                        <i class="bi bi-person-badge"></i> NIK: <?php echo $lansia['nik']; ?> | 
                                        <i class="bi bi-person"></i> ID: <?php echo $lansia['id']; ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <a href="../lansia/detail.php?id=<?php echo $lansia_id; ?>" class="btn btn-light btn-sm">
                                        <i class="bi bi-arrow-left"></i> Kembali ke Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notifikasi Error -->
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
                    <form method="POST" action="" id="pemeriksaanForm">
                        <div class="row">
                            <!-- Kolom Kiri -->
                            <div class="col-md-6">
                                <!-- Tanggal Pemeriksaan -->
                                <div class="mb-3">
                                    <label class="form-label">Tanggal Pemeriksaan <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="tanggal" 
                                           value="<?php echo $_POST['tanggal'] ?? date('Y-m-d'); ?>" 
                                           required max="<?php echo date('Y-m-d'); ?>">
                                    <small class="text-muted">Tanggal saat pemeriksaan dilakukan</small>
                                </div>
                                
                                <!-- Tekanan Darah -->
                                <div class="mb-3">
                                    <label class="form-label">Tekanan Darah</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="tekanan_darah" 
                                               value="<?php echo $_POST['tekanan_darah'] ?? ''; ?>" 
                                               placeholder="120/80" pattern="\d{2,3}/\d{2,3}"
                                               title="Format: sistol/diastol (contoh: 120/80)">
                                        <span class="input-group-text">mmHg</span>
                                    </div>
                                    <small class="text-muted">
                                        Format: Sistol/Diastol. Normal: 120/80 mmHg
                                        <span id="tekananDarahInfo" class="ms-2"></span>
                                    </small>
                                </div>
                                
                                <!-- Gula Darah -->
                                <div class="mb-3">
                                    <label class="form-label">Gula Darah</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" name="gula_darah" 
                                               value="<?php echo $_POST['gula_darah'] ?? ''; ?>" 
                                               step="0.1" min="20" max="1000"
                                               placeholder="Contoh: 100">
                                        <span class="input-group-text">mg/dL</span>
                                    </div>
                                    <small class="text-muted">
                                        Kadar gula darah puasa. Normal: 70-100 mg/dL
                                        <span id="gulaDarahInfo" class="ms-2"></span>
                                    </small>
                                </div>
                                
                                <!-- Kolesterol -->
                                <div class="mb-3">
                                    <label class="form-label">Kolesterol Total</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" name="kolesterol" 
                                               value="<?php echo $_POST['kolesterol'] ?? ''; ?>" 
                                               step="0.1" min="50" max="500"
                                               placeholder="Contoh: 180">
                                        <span class="input-group-text">mg/dL</span>
                                    </div>
                                    <small class="text-muted">
                                        Kadar kolesterol total. Normal: <200 mg/dL
                                        <span id="kolesterolInfo" class="ms-2"></span>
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
                                               value="<?php echo $_POST['berat_badan'] ?? ''; ?>" 
                                               step="0.1" min="20" max="200"
                                               placeholder="Contoh: 60.5">
                                        <span class="input-group-text">kg</span>
                                    </div>
                                    <small class="text-muted">
                                        Berat badan saat pemeriksaan
                                        <span id="beratBadanInfo" class="ms-2"></span>
                                    </small>
                                </div>
                                
                                <!-- Pemeriksa -->
                                <div class="mb-3">
                                    <label class="form-label">Pemeriksa <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="pemeriksa" 
                                           value="<?php echo $_POST['pemeriksa'] ?? $_SESSION['nama_lengkap'] ?? ''; ?>" 
                                           required placeholder="Nama dokter/bidan/perawat">
                                    <small class="text-muted">Nama tenaga kesehatan yang memeriksa</small>
                                </div>
                                
                                <!-- Keluhan -->
                                <div class="mb-3">
                                    <label class="form-label">Keluhan</label>
                                    <textarea class="form-control" name="keluhan" rows="3" 
                                              placeholder="Keluhan yang disampaikan lansia"><?php echo $_POST['keluhan'] ?? ''; ?></textarea>
                                    <small class="text-muted">Keluhan subjektif dari lansia</small>
                                </div>
                                
                                <!-- Tindakan -->
                                <div class="mb-3">
                                    <label class="form-label">Tindakan & Rekomendasi</label>
                                    <textarea class="form-control" name="tindakan" rows="3" 
                                              placeholder="Tindakan medis, resep obat, atau saran kesehatan"><?php echo $_POST['tindakan'] ?? ''; ?></textarea>
                                    <small class="text-muted">Tindakan yang dilakukan atau direkomendasikan</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tombol Aksi -->
                        <div class="d-flex justify-content-between mt-4">
                            <a href="../lansia/detail.php?id=<?php echo $lansia_id; ?>" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                            <div>
                                <button type="reset" class="btn btn-outline-secondary me-2">
                                    <i class="bi bi-arrow-clockwise"></i> Reset Form
                                </button>
                                <button type="submit" class="btn btn-posyandu">
                                    <i class="bi bi-save"></i> Simpan Pemeriksaan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> Data yang ditandai <span class="text-danger">*</span> wajib diisi
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <small class="text-muted">
                                <i class="bi bi-clock"></i> Waktu saat ini: <?php echo date('d/m/Y H:i'); ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Panduan Nilai Normal -->
            <div class="card card-posyandu mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-clipboard2-check"></i> Panduan Nilai Normal</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <h6>Tekanan Darah</h6>
                            <ul class="list-unstyled small">
                                <li><span class="badge bg-success">Normal</span>: <120/80 mmHg</li>
                                <li><span class="badge bg-warning">Pra-Hipertensi</span>: 120-139/80-89</li>
                                <li><span class="badge bg-danger">Hipertensi</span>: ≥140/90 mmHg</li>
                            </ul>
                        </div>
                        <div class="col-md-3">
                            <h6>Gula Darah Puasa</h6>
                            <ul class="list-unstyled small">
                                <li><span class="badge bg-success">Normal</span>: 70-100 mg/dL</li>
                                <li><span class="badge bg-warning">Pra-Diabetes</span>: 100-125 mg/dL</li>
                                <li><span class="badge bg-danger">Diabetes</span>: ≥126 mg/dL</li>
                            </ul>
                        </div>
                        <div class="col-md-3">
                            <h6>Kolesterol Total</h6>
                            <ul class="list-unstyled small">
                                <li><span class="badge bg-success">Normal</span>: <200 mg/dL</li>
                                <li><span class="badge bg-warning">Batas Tinggi</span>: 200-239 mg/dL</li>
                                <li><span class="badge bg-danger">Tinggi</span>: ≥240 mg/dL</li>
                            </ul>
                        </div>
                        <div class="col-md-3">
                            <h6>Berat Badan Lansia</h6>
                            <ul class="list-unstyled small">
                                <li><span class="badge bg-success">Normal</span>: IMT 18.5-25</li>
                                <li><span class="badge bg-warning">Kurang</span>: IMT < 18.5</li>
                                <li><span class="badge bg-danger">Obesitas</span>: IMT ≥ 30</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript untuk Real-time Validation -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Validasi Tekanan Darah
    const tekananDarahInput = document.querySelector('input[name="tekanan_darah"]');
    const tekananDarahInfo = document.getElementById('tekananDarahInfo');
    
    if (tekananDarahInput) {
        tekananDarahInput.addEventListener('input', function() {
            const value = this.value.trim();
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
            } else {
                tekananDarahInfo.innerHTML = '';
            }
        });
    }
    
    // Validasi Gula Darah
    const gulaDarahInput = document.querySelector('input[name="gula_darah"]');
    const gulaDarahInfo = document.getElementById('gulaDarahInfo');
    
    if (gulaDarahInput) {
        gulaDarahInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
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
            } else {
                gulaDarahInfo.innerHTML = '';
            }
        });
    }
    
    // Validasi Kolesterol
    const kolesterolInput = document.querySelector('input[name="kolesterol"]');
    const kolesterolInfo = document.getElementById('kolesterolInfo');
    
    if (kolesterolInput) {
        kolesterolInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            if (!isNaN(value)) {
                if (value < 200) {
                    kolesterolInfo.innerHTML = '<span class="text-success">Normal</span>';
                } else if (value >= 200 && value < 240) {
                    kolesterolInfo.innerHTML = '<span class="text-warning">Batas Tinggi</span>';
                } else {
                    kolesterolInfo.innerHTML = '<span class="text-danger">Tinggi</span>';
                }
            } else {
                kolesterolInfo.innerHTML = '';
            }
        });
    }
    
    // Validasi Berat Badan
    const beratBadanInput = document.querySelector('input[name="berat_badan"]');
    const beratBadanInfo = document.getElementById('beratBadanInfo');
    
    if (beratBadanInput) {
        beratBadanInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            if (!isNaN(value)) {
                // Asumsi tinggi badan rata-rata 160cm untuk hitungan IMT
                const tinggi = 1.60; // meter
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
            } else {
                beratBadanInfo.innerHTML = '';
            }
        });
    }
    
    // Auto-format tekanan darah
    if (tekananDarahInput) {
        tekananDarahInput.addEventListener('blur', function() {
            let value = this.value.replace(/[^\d/]/g, '');
            if (value && !value.includes('/') && value.length >= 3) {
                value = value.slice(0, 3) + '/' + value.slice(3, 5);
                this.value = value;
            }
        });
    }
    
    // Set tanggal default ke hari ini
    const tanggalInput = document.querySelector('input[name="tanggal"]');
    if (tanggalInput && !tanggalInput.value) {
        tanggalInput.value = '<?php echo date("Y-m-d"); ?>';
    }
});

// Validasi form sebelum submit
document.getElementById('pemeriksaanForm').addEventListener('submit', function(e) {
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
</style>

<?php include '../../includes/footer.php'; ?>