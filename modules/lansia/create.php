<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek akses - hanya admin & kader
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    $_SESSION['error'] = "Akses ditolak!";
    header('Location: ../../dashboard.php');
    exit();
}

$page_title = "Tambah Data Lansia";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Proses form submit
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $nik = clean_input($_POST['nik']);
    $nama = clean_input($_POST['nama']);
    $tanggal_lahir = clean_input($_POST['tanggal_lahir']);
    $jenis_kelamin = clean_input($_POST['jenis_kelamin']);
    $alamat = clean_input($_POST['alamat']);
    $no_telepon = clean_input($_POST['no_telepon']);
    $nama_pasangan = clean_input($_POST['nama_pasangan']);
    $jumlah_anak = !empty($_POST['jumlah_anak']) ? (int)clean_input($_POST['jumlah_anak']) : 0;
    $riwayat_penyakit = clean_input($_POST['riwayat_penyakit']);
    $golongan_darah = clean_input($_POST['golongan_darah']);
    $status = clean_input($_POST['status']);
    
    // Validasi
    if (empty($nik) || empty($nama) || empty($tanggal_lahir)) {
        $error = "NIK, Nama, dan Tanggal Lahir wajib diisi!";
    } else {
        // Cek NIK duplikat
        $check_query = "SELECT id FROM lansia WHERE nik = '$nik'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "NIK sudah terdaftar!";
        } else {
            // Validasi usia minimal 45 tahun untuk lansia
            $birth_date = new DateTime($tanggal_lahir);
            $today = new DateTime();
            $age = $today->diff($birth_date)->y;
            
            if ($age < 45) {
                $error = "Usia minimal untuk lansia adalah 45 tahun!";
            } else {
                // Insert ke database
                $query = "INSERT INTO lansia (nik, nama, tanggal_lahir, jenis_kelamin, alamat, no_telepon, 
                         nama_pasangan, jumlah_anak, riwayat_penyakit, golongan_darah, status) 
                         VALUES ('$nik', '$nama', '$tanggal_lahir', '$jenis_kelamin', '$alamat', '$no_telepon', 
                         '$nama_pasangan', $jumlah_anak, '$riwayat_penyakit', '$golongan_darah', '$status')";
                
                if (mysqli_query($conn, $query)) {
                    $success = "Data lansia berhasil ditambahkan!";
                    
                    // Reset form jika sukses
                    $_POST = array();
                } else {
                    $error = "Gagal menambahkan data: " . mysqli_error($conn);
                }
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
                    <h4 class="mb-0"><i class="bi bi-person-plus"></i> Tambah Data Lansia Baru</h4>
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
                    <form method="POST" action="" id="formLansia">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nik" 
                                       value="<?php echo $_POST['nik'] ?? ''; ?>" 
                                       required maxlength="20" pattern="[0-9]{16}" 
                                       title="NIK harus 16 digit angka">
                                <small class="text-muted">16 digit angka</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama" 
                                       value="<?php echo $_POST['nama'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="tanggal_lahir" 
                                       value="<?php echo $_POST['tanggal_lahir'] ?? ''; ?>" 
                                       required max="<?php echo date('Y-m-d', strtotime('-45 years')); ?>"
                                       onchange="calculateAge(this.value)">
                                <small class="text-muted">Minimal 45 tahun</small>
                                <div id="ageResult" class="small text-info mt-1"></div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select" name="jenis_kelamin" required>
                                    <option value="">Pilih...</option>
                                    <option value="L" <?php echo (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="P" <?php echo (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Golongan Darah</label>
                                <select class="form-select" name="golongan_darah">
                                    <option value="">Tidak Diketahui</option>
                                    <option value="A" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'A') ? 'selected' : ''; ?>>A</option>
                                    <option value="B" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'B') ? 'selected' : ''; ?>>B</option>
                                    <option value="AB" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'AB') ? 'selected' : ''; ?>>AB</option>
                                    <option value="O" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'O') ? 'selected' : ''; ?>>O</option>
                                    <option value="A+" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'A+') ? 'selected' : ''; ?>>A+</option>
                                    <option value="A-" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'A-') ? 'selected' : ''; ?>>A-</option>
                                    <option value="B+" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'B+') ? 'selected' : ''; ?>>B+</option>
                                    <option value="B-" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'B-') ? 'selected' : ''; ?>>B-</option>
                                    <option value="AB+" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                                    <option value="AB-" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                                    <option value="O+" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'O+') ? 'selected' : ''; ?>>O+</option>
                                    <option value="O-" <?php echo (isset($_POST['golongan_darah']) && $_POST['golongan_darah'] == 'O-') ? 'selected' : ''; ?>>O-</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Pasangan</label>
                                <input type="text" class="form-control" name="nama_pasangan" 
                                       value="<?php echo $_POST['nama_pasangan'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Jumlah Anak</label>
                                <input type="number" class="form-control" name="jumlah_anak" 
                                       value="<?php echo $_POST['jumlah_anak'] ?? ''; ?>" min="0" max="20">
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">No. Telepon/HP <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" name="no_telepon" 
                                       value="<?php echo $_POST['no_telepon'] ?? ''; ?>" required maxlength="15">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="alamat" rows="3" required><?php echo $_POST['alamat'] ?? ''; ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Riwayat Penyakit</label>
                                <textarea class="form-control" name="riwayat_penyakit" rows="3" 
                                          placeholder="Contoh: Hipertensi, Diabetes, Asam Urat, Jantung, dll."><?php echo $_POST['riwayat_penyakit'] ?? ''; ?></textarea>
                                <small class="text-muted">Pisahkan dengan koma</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status Kesehatan <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="">Pilih Status...</option>
                                    <option value="Sehat" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Sehat') ? 'selected' : ''; ?>>Sehat</option>
                                    <option value="Rentan" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Rentan') ? 'selected' : ''; ?>>Rentan</option>
                                    <option value="Sakit" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Sakit') ? 'selected' : ''; ?>>Sakit</option>
                                </select>
                                <small class="text-muted">
                                    <strong>Sehat:</strong> Tidak ada keluhan<br>
                                    <strong>Rentan:</strong> Memiliki penyakit tapi terkontrol<br>
                                    <strong>Sakit:</strong> Memerlukan perawatan
                                </small>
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
                
                <div class="card-footer text-muted">
                    <small>
                        <i class="bi bi-info-circle"></i> Data yang ditandai <span class="text-danger">*</span> wajib diisi
                    </small>
                </div>
            </div>
            
            <!-- Panduan -->
            <div class="card card-posyandu mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-lightbulb"></i> Panduan Pengisian Data Lansia</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="bi bi-check-circle text-success"></i> Yang perlu diperhatikan:</h6>
                            <ul class="small">
                                <li>Usia minimal lansia adalah <strong>45 tahun</strong></li>
                                <li>NIK harus <strong>16 digit angka</strong> dan unik</li>
                                <li>Status kesehatan berdasarkan kondisi terkini</li>
                                <li>Riwayat penyakit diisi selengkap mungkin</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="bi bi-exclamation-triangle text-warning"></i> Penting:</h6>
                            <ul class="small">
                                <li>Data akan digunakan untuk program kesehatan lansia</li>
                                <li>Pastikan data kontak aktif untuk komunikasi</li>
                                <li>Verifikasi data dengan kartu identitas</li>
                                <li>Data bisa diperbarui kapan saja</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Hitung usia saat tanggal lahir diubah
function calculateAge(birthDate) {
    if (!birthDate) return;
    
    const birth = new Date(birthDate);
    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const monthDiff = today.getMonth() - birth.getMonth();
    
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    
    const ageResult = document.getElementById('ageResult');
    if (age < 45) {
        ageResult.innerHTML = `<span class="text-danger">Usia: ${age} tahun (Minimal 45 tahun)</span>`;
    } else {
        ageResult.innerHTML = `<span class="text-success">Usia: ${age} tahun (✓ Memenuhi syarat)</span>`;
    }
}

// Auto calculate usia jika sudah ada nilai
document.addEventListener('DOMContentLoaded', function() {
    const birthDateInput = document.querySelector('input[name="tanggal_lahir"]');
    if (birthDateInput.value) {
        calculateAge(birthDateInput.value);
    }
    
    // Format telepon input
    const telInput = document.querySelector('input[name="no_telepon"]');
    telInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9+]/g, '');
    });
    
    // Format NIK input
    const nikInput = document.querySelector('input[name="nik"]');
    nikInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length > 16) {
            this.value = this.value.slice(0, 16);
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>