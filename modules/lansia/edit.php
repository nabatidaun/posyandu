<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek akses
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    $_SESSION['error'] = "Akses ditolak!";
    header('Location: ../../dashboard.php');
    exit();
}

// Cek parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Ambil data lansia
$query = "SELECT * FROM lansia WHERE id = $id";
$result = mysqli_query($conn, $query);
$lansia = mysqli_fetch_assoc($result);

if (!$lansia) {
    header('Location: index.php');
    exit();
}

$page_title = "Edit Data Lansia";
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
        // Cek NIK duplikat (kecuali untuk data ini sendiri)
        $check_query = "SELECT id FROM lansia WHERE nik = '$nik' AND id != $id";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "NIK sudah terdaftar untuk lansia lain!";
        } else {
            // Validasi usia
            $birth_date = new DateTime($tanggal_lahir);
            $today = new DateTime();
            $age = $today->diff($birth_date)->y;
            
            if ($age < 45) {
                $error = "Usia minimal untuk lansia adalah 45 tahun!";
            } else {
                // Update ke database
                $query = "UPDATE lansia SET 
                         nik = '$nik',
                         nama = '$nama',
                         tanggal_lahir = '$tanggal_lahir',
                         jenis_kelamin = '$jenis_kelamin',
                         alamat = '$alamat',
                         no_telepon = '$no_telepon',
                         nama_pasangan = '$nama_pasangan',
                         jumlah_anak = $jumlah_anak,
                         riwayat_penyakit = '$riwayat_penyakit',
                         golongan_darah = '$golongan_darah',
                         status = '$status'
                         WHERE id = $id";
                
                if (mysqli_query($conn, $query)) {
                    $success = "Data lansia berhasil diperbarui!";
                    
                    // Refresh data
                    $query = "SELECT * FROM lansia WHERE id = $id";
                    $result = mysqli_query($conn, $query);
                    $lansia = mysqli_fetch_assoc($result);
                } else {
                    $error = "Gagal memperbarui data: " . mysqli_error($conn);
                }
            }
        }
    }
}

// Hitung usia
$tgl_lahir = new DateTime($lansia['tanggal_lahir']);
$today = new DateTime();
$usia = $today->diff($tgl_lahir);
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card card-posyandu">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="bi bi-pencil-square"></i> Edit Data Lansia
                        <small class="text-muted">ID: <?php echo $lansia['id']; ?></small>
                    </h4>
                </div>
                
                <div class="card-body">
                    <!-- Info Lansia -->
                    <div class="card bg-light mb-4">
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-4">
                                    <small class="text-muted">Usia Saat Ini:</small>
                                    <div><strong><?php echo $usia->y; ?> tahun <?php echo $usia->m; ?> bulan</strong></div>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted">Terdaftar Sejak:</small>
                                    <div><?php echo date('d/m/Y', strtotime($lansia['created_at'])); ?></div>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted">Status Saat Ini:</small>
                                    <div>
                                        <?php
                                        $status_badge = [
                                            'Sehat' => 'success',
                                            'Rentan' => 'warning', 
                                            'Sakit' => 'danger'
                                        ];
                                        $badge_class = $status_badge[$lansia['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $badge_class; ?>">
                                            <?php echo $lansia['status']; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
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
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">NIK <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nik" 
                                       value="<?php echo $lansia['nik']; ?>" 
                                       required maxlength="20" pattern="[0-9]{16}">
                                <small class="text-muted">16 digit angka</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama" 
                                       value="<?php echo $lansia['nama']; ?>" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="tanggal_lahir" 
                                       value="<?php echo $lansia['tanggal_lahir']; ?>" 
                                       required max="<?php echo date('Y-m-d', strtotime('-45 years')); ?>"
                                       onchange="calculateAge(this.value)">
                                <small class="text-muted">Minimal 45 tahun</small>
                                <div id="ageResult" class="small text-info mt-1">
                                    Usia: <?php echo $usia->y; ?> tahun <?php echo $usia->m; ?> bulan
                                </div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select" name="jenis_kelamin" required>
                                    <option value="L" <?php echo ($lansia['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="P" <?php echo ($lansia['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Golongan Darah</label>
                                <select class="form-select" name="golongan_darah">
                                    <option value="">Tidak Diketahui</option>
                                    <?php
                                    $golongan_darah_options = ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                    foreach ($golongan_darah_options as $gol) {
                                        $selected = ($lansia['golongan_darah'] == $gol) ? 'selected' : '';
                                        echo "<option value=\"$gol\" $selected>$gol</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Pasangan</label>
                                <input type="text" class="form-control" name="nama_pasangan" 
                                       value="<?php echo $lansia['nama_pasangan']; ?>">
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Jumlah Anak</label>
                                <input type="number" class="form-control" name="jumlah_anak" 
                                       value="<?php echo $lansia['jumlah_anak']; ?>" min="0" max="20">
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">No. Telepon/HP <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" name="no_telepon" 
                                       value="<?php echo $lansia['no_telepon']; ?>" required maxlength="15">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="alamat" rows="3" required><?php echo $lansia['alamat']; ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Riwayat Penyakit</label>
                                <textarea class="form-control" name="riwayat_penyakit" rows="3"><?php echo $lansia['riwayat_penyakit']; ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status Kesehatan <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="Sehat" <?php echo ($lansia['status'] == 'Sehat') ? 'selected' : ''; ?>>Sehat</option>
                                    <option value="Rentan" <?php echo ($lansia['status'] == 'Rentan') ? 'selected' : ''; ?>>Rentan</option>
                                    <option value="Sakit" <?php echo ($lansia['status'] == 'Sakit') ? 'selected' : ''; ?>>Sakit</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <div>
                                <a href="detail.php?id=<?php echo $id; ?>" class="btn btn-info">
                                    <i class="bi bi-eye"></i> Lihat Detail
                                </a>
                                <button type="submit" class="btn btn-posyandu">
                                    <i class="bi bi-save"></i> Update Data
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="card-footer">
                    <small class="text-muted">
                        <i class="bi bi-clock-history"></i> Terakhir diperbarui: 
                        <?php echo date('d/m/Y H:i', strtotime($lansia['created_at'])); ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Hitung usia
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
        ageResult.innerHTML = `<span class="text-success">Usia: ${age} tahun</span>`;
    }
}

// Format input
document.addEventListener('DOMContentLoaded', function() {
    const telInput = document.querySelector('input[name="no_telepon"]');
    telInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9+]/g, '');
    });
    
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