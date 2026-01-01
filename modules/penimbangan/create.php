<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Check role access
$allowed_roles = ['admin', 'kader']; // Sesuaikan per module
checkRole($allowed_roles);

$page_title = "Data Penimbangan";
$dashboard_page = false; // Bukan halaman dashboard

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';

// Ambil data balita untuk dropdown
$query_balita = "SELECT id, nama, nik, tanggal_lahir FROM balita ORDER BY nama";
$result_balita = mysqli_query($conn, $query_balita);

// Jika ada parameter balita_id (dari halaman detail balita)
$selected_balita = isset($_GET['balita_id']) ? (int)$_GET['balita_id'] : 0;

// Proses form submit
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $balita_id = (int)clean_input($_POST['balita_id']);
    $tanggal = clean_input($_POST['tanggal']);
    $berat = (float)clean_input($_POST['berat']);
    $tinggi = (float)clean_input($_POST['tinggi']);
    $lingkar_kepala = !empty($_POST['lingkar_kepala']) ? (float)clean_input($_POST['lingkar_kepala']) : null;
    $catatan = clean_input($_POST['catatan']);
    
    // Validasi
    if ($balita_id <= 0) {
        $error = "Pilih balita terlebih dahulu!";
    } elseif (empty($tanggal)) {
        $error = "Tanggal wajib diisi!";
    } elseif ($berat <= 0 || $berat > 50) {
        $error = "Berat badan tidak valid!";
    } elseif ($tinggi <= 0 || $tinggi > 150) {
        $error = "Tinggi badan tidak valid!";
    } else {
        // Cek apakah sudah ada penimbangan di tanggal yang sama
        $check_query = "SELECT id FROM penimbangan WHERE balita_id = $balita_id AND tanggal = '$tanggal'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Sudah ada data penimbangan untuk balita ini pada tanggal tersebut!";
        } else {
            // Insert ke database
            $query = "INSERT INTO penimbangan (balita_id, tanggal, berat, tinggi, lingkar_kepala, catatan) 
                     VALUES ($balita_id, '$tanggal', $berat, $tinggi, " . ($lingkar_kepala ? "'$lingkar_kepala'" : "NULL") . ", '$catatan')";
            
            if (mysqli_query($conn, $query)) {
                $success = "Data penimbangan berhasil disimpan!";
                
                // Jika sukses, reset form kecuali balita_id jika dari parameter
                if (!isset($_GET['balita_id'])) {
                    $_POST = array();
                } else {
                    $_POST['balita_id'] = $selected_balita;
                }
            } else {
                $error = "Gagal menyimpan data: " . mysqli_error($conn);
            }
        }
    }
}
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card card-posyandu">
                <div class="card-header">
                    <h4 class="mb-0"><i class="bi bi-clipboard-plus"></i> Input Data Penimbangan</h4>
                </div>
                
                <div class="card-body">
                    <!-- Notifikasi -->
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Form -->
                    <form method="POST" action="" id="formPenimbangan">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Pilih Balita <span class="text-danger">*</span></label>
                                <select class="form-select" name="balita_id" id="balitaSelect" required 
                                    onchange="loadBalitaInfo(this.value)" <?php echo ($selected_balita > 0) ? 'disabled' : ''; ?>>
                                    <option value="">Pilih Balita...</option>
                                    <?php while ($balita = mysqli_fetch_assoc($result_balita)): 
                                        // Hitung umur
                                        $tgl_lahir = new DateTime($balita['tanggal_lahir']);
                                        $today = new DateTime();
                                        $usia = $tgl_lahir->diff($today);
                                        $usia_bulan = ($usia->y * 12) + $usia->m;
                                    ?>
                                    <option value="<?php echo $balita['id']; ?>" 
                                        data-usia="<?php echo $usia_bulan; ?>"
                                        data-lahir="<?php echo $balita['tanggal_lahir']; ?>"
                                        <?php echo ($balita['id'] == $selected_balita || (isset($_POST['balita_id']) && $_POST['balita_id'] == $balita['id'])) ? 'selected' : ''; ?>>
                                        <?php echo $balita['nama']; ?> (NIK: <?php echo $balita['nik']; ?>) - <?php echo $usia_bulan; ?> bln
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                                
                                <?php if ($selected_balita > 0): ?>
                                <input type="hidden" name="balita_id" value="<?php echo $selected_balita; ?>">
                                <?php endif; ?>
                                
                                <small class="text-muted">Jika balita tidak ada, tambah dulu di menu Data Balita</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Penimbangan <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" name="tanggal" 
                                    value="<?php echo $_POST['tanggal'] ?? date('Y-m-d\TH:i'); ?>" required>
                            </div>
                            
                            <!-- Info Balita -->
                            <div class="col-12 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body py-2">
                                        <div class="row" id="balitaInfo">
                                            <div class="col-md-4">
                                                <small class="text-muted">Nama:</small>
                                                <div id="infoNama">-</div>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Usia:</small>
                                                <div id="infoUsia">-</div>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">TTL:</small>
                                                <div id="infoTTL">-</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Berat Badan (kg) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="berat" 
                                        value="<?php echo $_POST['berat'] ?? ''; ?>" step="0.01" min="1" max="50" required>
                                    <span class="input-group-text">kg</span>
                                </div>
                                <small class="text-muted">Contoh: 8.5</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="tinggi" 
                                        value="<?php echo $_POST['tinggi'] ?? ''; ?>" step="0.1" min="30" max="150" required>
                                    <span class="input-group-text">cm</span>
                                </div>
                                <small class="text-muted">Contoh: 72.5</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Lingkar Kepala (cm)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="lingkar_kepala" 
                                        value="<?php echo $_POST['lingkar_kepala'] ?? ''; ?>" step="0.1" min="20" max="60">
                                    <span class="input-group-text">cm</span>
                                </div>
                                <small class="text-muted">Opsional</small>
                            </div>
                            
                            <!-- Perhitungan BMI/IMT -->
                            <div class="col-12 mb-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body py-2">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <small>Indeks Massa Tubuh (IMT):</small>
                                                <h5 id="imtResult">-</h5>
                                            </div>
                                            <div class="col-md-6">
                                                <small>Status Gizi:</small>
                                                <h5 id="giziResult">-</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Catatan / Kondisi Kesehatan</label>
                                <textarea class="form-control" name="catatan" rows="3" 
                                    placeholder="Contoh: Sedang flu, nafsu makan baik, dll."><?php echo $_POST['catatan'] ?? ''; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-posyandu">
                                <i class="bi bi-save"></i> Simpan Data
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Panduan -->
            <div class="card card-posyandu mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Panduan Pengukuran</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h6><i class="bi bi-arrow-up-right"></i> Berat Badan</h6>
                            <ul class="small">
                                <li>Timbang tanpa sepatu dan baju tebal</li>
                                <li>Pastikan timbangan dikalibrasi</li>
                                <li>Baca pada posisi stabil</li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <h6><i class="bi bi-arrow-up"></i> Tinggi Badan</h6>
                            <ul class="small">
                                <li>Ukur tanpa alas kaki</li>
                                <li>Posisi tegak lurus</li>
                                <li>Baca dengan mata sejajar</li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <h6><i class="bi bi-circle"></i> Lingkar Kepala</h6>
                            <ul class="small">
                                <li>Ukur di atas alis</li>
                                <li>Tepat di tengah dahi</li>
                                <li>Pita tidak terlalu kencang</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Load info balita saat dipilih
function loadBalitaInfo(balitaId) {
    if (!balitaId) {
        document.getElementById('balitaInfo').innerHTML = `
            <div class="col-12 text-center text-muted">
                Pilih balita terlebih dahulu
            </div>`;
        return;
    }
    
    const select = document.getElementById('balitaSelect');
    const selectedOption = select.options[select.selectedIndex];
    const usia = selectedOption.getAttribute('data-usia');
    const tglLahir = selectedOption.getAttribute('data-lahir');
    
    // Format tanggal lahir
    const tgl = new Date(tglLahir);
    const formattedDate = tgl.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
    
    document.getElementById('infoNama').textContent = selectedOption.text.split('(')[0].trim();
    document.getElementById('infoUsia').textContent = usia + ' bulan';
    document.getElementById('infoTTL').textContent = formattedDate;
}

// Hitung IMT saat input berat/tinggi berubah
document.querySelectorAll('input[name="berat"], input[name="tinggi"]').forEach(input => {
    input.addEventListener('input', calculateIMT);
});

function calculateIMT() {
    const berat = parseFloat(document.querySelector('input[name="berat"]').value) || 0;
    const tinggi = parseFloat(document.querySelector('input[name="tinggi"]').value) || 0;
    
    if (berat > 0 && tinggi > 0) {
        // Konversi tinggi dari cm ke m
        const tinggiM = tinggi / 100;
        // Hitung IMT = berat(kg) / (tinggi(m) * tinggi(m))
        const imt = berat / (tinggiM * tinggiM);
        
        // Tampilkan hasil
        document.getElementById('imtResult').textContent = imt.toFixed(2);
        
        // Tentukan status gizi berdasarkan IMT (standar anak sederhana)
        let status = '';
        if (imt < 14) {
            status = '<span class="badge bg-danger">Sangat Kurus</span>';
        } else if (imt < 16) {
            status = '<span class="badge bg-warning">Kurus</span>';
        } else if (imt < 18) {
            status = '<span class="badge bg-success">Normal</span>';
        } else if (imt < 20) {
            status = '<span class="badge bg-warning">Berlebih</span>';
        } else {
            status = '<span class="badge bg-danger">Obesitas</span>';
        }
        
        document.getElementById('giziResult').innerHTML = status;
    }
}

// Auto load info jika sudah ada balita terpilih
document.addEventListener('DOMContentLoaded', function() {
    const select = document.getElementById('balitaSelect');
    if (select.value) {
        loadBalitaInfo(select.value);
        calculateIMT();
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php';?>