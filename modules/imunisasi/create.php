<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Check role access
$allowed_roles = ['admin', 'kader']; // Sesuaikan per module
checkRole($allowed_roles);

$page_title = "Input Imunisasi";
$dashboard_page = false; // Bukan halaman dashboard

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';

// Ambil data balita untuk dropdown
$query_balita = "SELECT id, nama, nik, tanggal_lahir FROM balita ORDER BY nama";
$result_balita = mysqli_query($conn, $query_balita);

// Ambil data jenis imunisasi
$query_jenis = "SELECT * FROM jenis_imunisasi ORDER BY usia_min";
$result_jenis = mysqli_query($conn, $query_jenis);

// Jika ada parameter balita_id (dari halaman detail balita)
$selected_balita = isset($_GET['balita_id']) ? (int)$_GET['balita_id'] : 0;

// Proses form submit
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $balita_id = (int)clean_input($_POST['balita_id']);
    $jenis_imunisasi_id = !empty($_POST['jenis_imunisasi_id']) ? (int)clean_input($_POST['jenis_imunisasi_id']) : null;
    $jenis_custom = !empty($_POST['jenis_custom']) ? clean_input($_POST['jenis_custom']) : null;
    $tanggal = clean_input($_POST['tanggal']);
    $dosis = clean_input($_POST['dosis']);
    $batch_number = clean_input($_POST['batch_number']);
    $dokter = clean_input($_POST['dokter']);
    $lokasi = clean_input($_POST['lokasi']);
    $keterangan = clean_input($_POST['keterangan']);
    
    // Validasi
    if ($balita_id <= 0) {
        $error = "Pilih balita terlebih dahulu!";
    } elseif (empty($tanggal)) {
        $error = "Tanggal wajib diisi!";
    } elseif (empty($jenis_imunisasi_id) && empty($jenis_custom)) {
        $error = "Pilih jenis imunisasi atau isi jenis custom!";
    } else {
        // Tentukan jenis imunisasi
        $jenis = $jenis_imunisasi_id ? null : $jenis_custom;
        
        // Insert ke database
        if ($jenis_imunisasi_id) {
            $query = "INSERT INTO imunisasi (balita_id, jenis_imunisasi_id, tanggal, dosis, batch_number, dokter, lokasi, keterangan) 
                     VALUES ($balita_id, $jenis_imunisasi_id, '$tanggal', '$dosis', '$batch_number', '$dokter', '$lokasi', '$keterangan')";
        } else {
            $query = "INSERT INTO imunisasi (balita_id, jenis, tanggal, dosis, batch_number, dokter, lokasi, keterangan) 
                     VALUES ($balita_id, '$jenis_custom', '$tanggal', '$dosis', '$batch_number', '$dokter', '$lokasi', '$keterangan')";
        }
        
        if (mysqli_query($conn, $query)) {
            $success = "Data imunisasi berhasil disimpan!";
            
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
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card card-posyandu">
                <div class="card-header">
                    <h4 class="mb-0"><i class="bi bi-heart-pulse"></i> Input Data Imunisasi</h4>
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
                    <form method="POST" action="" id="formImunisasi">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Pilih Balita <span class="text-danger">*</span></label>
                                <select class="form-select" name="balita_id" id="balitaSelect" required 
                                    onchange="loadBalitaInfo(this.value)" <?php echo ($selected_balita > 0) ? 'disabled' : ''; ?>>
                                    <option value="">Pilih Balita...</option>
                                    <?php while ($balita = mysqli_fetch_assoc($result_balita)): ?>
                                    <option value="<?php echo $balita['id']; ?>" 
                                        data-lahir="<?php echo $balita['tanggal_lahir']; ?>"
                                        <?php echo ($balita['id'] == $selected_balita || (isset($_POST['balita_id']) && $_POST['balita_id'] == $balita['id'])) ? 'selected' : ''; ?>>
                                        <?php echo $balita['nama']; ?> (NIK: <?php echo $balita['nik']; ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                                
                                <?php if ($selected_balita > 0): ?>
                                <input type="hidden" name="balita_id" value="<?php echo $selected_balita; ?>">
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Imunisasi <span class="text-danger">*</span></label>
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
                                                <small class="text-muted">Usia Saat Ini:</small>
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
                            
                            <!-- Jenis Imunisasi -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Imunisasi Standar</label>
                                <select class="form-select" name="jenis_imunisasi_id" id="jenisSelect" onchange="loadJenisInfo(this.value)">
                                    <option value="">Pilih Jenis Standar...</option>
                                    <?php while ($jenis = mysqli_fetch_assoc($result_jenis)): ?>
                                    <option value="<?php echo $jenis['id']; ?>" 
                                        data-usia-min="<?php echo $jenis['usia_min']; ?>"
                                        data-usia-max="<?php echo $jenis['usia_max']; ?>"
                                        data-dosis="<?php echo $jenis['dosis']; ?>"
                                        data-deskripsi="<?php echo htmlspecialchars($jenis['deskripsi']); ?>">
                                        <?php echo $jenis['kode']; ?> - <?php echo $jenis['nama']; ?> 
                                        (<?php echo $jenis['usia_min']; ?>-<?php echo $jenis['usia_max']; ?> bln)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                                <small class="text-muted">Rekomendasi usia akan ditampilkan otomatis</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Atau Jenis Custom</label>
                                <input type="text" class="form-control" name="jenis_custom" 
                                    value="<?php echo $_POST['jenis_custom'] ?? ''; ?>" 
                                    placeholder="Contoh: Influenza, Rotavirus, dll">
                                <small class="text-muted">Kosongkan jika menggunakan jenis standar</small>
                            </div>
                            
                            <!-- Info Jenis Imunisasi -->
                            <div class="col-12 mb-3">
                                <div class="card bg-info text-white" id="jenisInfoCard" style="display: none;">
                                    <div class="card-body py-2">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <small>Rekomendasi Usia:</small>
                                                <h6 id="infoUsiaRekomendasi">-</h6>
                                            </div>
                                            <div class="col-md-4">
                                                <small>Dosis Standar:</small>
                                                <h6 id="infoDosis">-</h6>
                                            </div>
                                            <div class="col-md-4">
                                                <small>Status:</small>
                                                <h6 id="infoStatus">-</h6>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-12">
                                                <small>Deskripsi:</small>
                                                <p id="infoDeskripsi" class="mb-0 small">-</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Dosis</label>
                                <input type="text" class="form-control" name="dosis" 
                                    value="<?php echo $_POST['dosis'] ?? ''; ?>" id="dosisInput"
                                    placeholder="Contoh: 0.5 ml, 2 tetes">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Nomor Batch</label>
                                <input type="text" class="form-control" name="batch_number" 
                                    value="<?php echo $_POST['batch_number'] ?? ''; ?>"
                                    placeholder="Contoh: B12345XYZ">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Dokter/Bidan</label>
                                <input type="text" class="form-control" name="dokter" 
                                    value="<?php echo $_POST['dokter'] ?? 'Bidan'; ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lokasi</label>
                                <input type="text" class="form-control" name="lokasi" 
                                    value="<?php echo $_POST['lokasi'] ?? 'Posyandu Melati'; ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Reaksi / Efek Samping</label>
                                <input type="text" class="form-control" name="efek_samping" 
                                    value="<?php echo $_POST['efek_samping'] ?? ''; ?>"
                                    placeholder="Contoh: Demam ringan, bengkak lokal">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Keterangan Tambahan</label>
                                <textarea class="form-control" name="keterangan" rows="3" 
                                    placeholder="Catatan khusus, kondisi balita saat imunisasi, dll."><?php echo $_POST['keterangan'] ?? ''; ?></textarea>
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
    const tglLahir = selectedOption.getAttribute('data-lahir');
    
    // Format tanggal lahir
    const tgl = new Date(tglLahir);
    const today = new Date();
    const formattedDate = tgl.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
    
    // Hitung usia
    const usia = calculateAge(tglLahir, today);
    
    document.getElementById('infoNama').textContent = selectedOption.text.split('(')[0].trim();
    document.getElementById('infoUsia').textContent = usia;
    document.getElementById('infoTTL').textContent = formattedDate;
}

// Load info jenis imunisasi
function loadJenisInfo(jenisId) {
    if (!jenisId) {
        document.getElementById('jenisInfoCard').style.display = 'none';
        return;
    }
    
    const select = document.getElementById('jenisSelect');
    const selectedOption = select.options[select.selectedIndex];
    
    const usiaMin = selectedOption.getAttribute('data-usia-min');
    const usiaMax = selectedOption.getAttribute('data-usia-max');
    const dosis = selectedOption.getAttribute('data-dosis');
    const deskripsi = selectedOption.getAttribute('data-deskripsi');
    
    // Tampilkan info
    document.getElementById('jenisInfoCard').style.display = 'block';
    document.getElementById('infoUsiaRekomendasi').textContent = usiaMin + ' - ' + usiaMax + ' bulan';
    document.getElementById('infoDosis').textContent = dosis;
    document.getElementById('infoDeskripsi').textContent = deskripsi;
    
    // Auto-fill dosis jika kosong
    if (!document.getElementById('dosisInput').value && dosis) {
        document.getElementById('dosisInput').value = dosis;
    }
    
    // Cek apakah usia balita sesuai rekomendasi
    const balitaSelect = document.getElementById('balitaSelect');
    if (balitaSelect.value) {
        const tglLahir = balitaSelect.options[balitaSelect.selectedIndex].getAttribute('data-lahir');
        const today = new Date();
        const usiaBulan = calculateAgeInMonths(tglLahir, today);
        
        let status = '';
        if (usiaBulan < usiaMin) {
            status = '<span class="badge bg-warning">Terlalu Dini</span>';
        } else if (usiaBulan > usiaMax) {
            status = '<span class="badge bg-danger">Terlambat</span>';
        } else {
            status = '<span class="badge bg-success">Tepat Waktu</span>';
        }
        
        document.getElementById('infoStatus').innerHTML = status;
    }
}

// Fungsi hitung usia dalam bulan
function calculateAgeInMonths(birthDate, currentDate) {
    const birth = new Date(birthDate);
    const current = new Date(currentDate);
    
    const yearDiff = current.getFullYear() - birth.getFullYear();
    const monthDiff = current.getMonth() - birth.getMonth();
    
    return (yearDiff * 12) + monthDiff;
}

// Fungsi hitung usia dalam format string
function calculateAge(birthDate, currentDate) {
    const birth = new Date(birthDate);
    const current = new Date(currentDate);
    
    let years = current.getFullYear() - birth.getFullYear();
    let months = current.getMonth() - birth.getMonth();
    let days = current.getDate() - birth.getDate();
    
    if (days < 0) {
        months--;
        // Hitung hari di bulan sebelumnya
        const prevMonth = new Date(current.getFullYear(), current.getMonth(), 0);
        days += prevMonth.getDate();
    }
    
    if (months < 0) {
        years--;
        months += 12;
    }
    
    if (years > 0) {
        return years + ' tahun ' + months + ' bulan';
    } else if (months > 0) {
        return months + ' bulan ' + days + ' hari';
    } else {
        return days + ' hari';
    }
}

// Auto load info jika sudah ada balita terpilih
document.addEventListener('DOMContentLoaded', function() {
    const balitaSelect = document.getElementById('balitaSelect');
    if (balitaSelect.value) {
        loadBalitaInfo(balitaSelect.value);
    }
    
    const jenisSelect = document.getElementById('jenisSelect');
    if (jenisSelect.value) {
        loadJenisInfo(jenisSelect.value);
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php';?>