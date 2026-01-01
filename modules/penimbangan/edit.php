<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Check role access
$allowed_roles = ['admin', 'kader']; // Sesuaikan per module
checkRole($allowed_roles);

$page_title = "Data Balita";
$dashboard_page = false; // Bukan halaman dashboard

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';

$id = (int)$_GET['id'];

// Ambil data penimbangan
$query = "SELECT p.*, b.nama as nama_balita, b.tanggal_lahir, b.jenis_kelamin 
          FROM penimbangan p 
          JOIN balita b ON p.balita_id = b.id 
          WHERE p.id = $id";
$result = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header('Location: index.php');
    exit();
}

$page_title = "Edit Data Penimbangan";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Proses form submit
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $tanggal = clean_input($_POST['tanggal']);
    $berat = (float)clean_input($_POST['berat']);
    $tinggi = (float)clean_input($_POST['tinggi']);
    $lingkar_kepala = !empty($_POST['lingkar_kepala']) ? (float)clean_input($_POST['lingkar_kepala']) : null;
    $catatan = clean_input($_POST['catatan']);
    
    // Validasi
    if (empty($tanggal)) {
        $error = "Tanggal wajib diisi!";
    } elseif ($berat <= 0 || $berat > 50) {
        $error = "Berat badan tidak valid!";
    } elseif ($tinggi <= 0 || $tinggi > 150) {
        $error = "Tinggi badan tidak valid!";
    } else {
        // Cek apakah sudah ada penimbangan lain di tanggal yang sama (kecuali data ini)
        $check_query = "SELECT id FROM penimbangan 
                       WHERE balita_id = {$data['balita_id']} 
                       AND tanggal = '$tanggal' 
                       AND id != $id";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Sudah ada data penimbangan untuk balita ini pada tanggal tersebut!";
        } else {
            // Update ke database
            $query = "UPDATE penimbangan SET 
                     tanggal = '$tanggal',
                     berat = $berat,
                     tinggi = $tinggi,
                     lingkar_kepala = " . ($lingkar_kepala ? "'$lingkar_kepala'" : "NULL") . ",
                     catatan = '$catatan'
                     WHERE id = $id";
            
            if (mysqli_query($conn, $query)) {
                $success = "Data penimbangan berhasil diperbarui!";
                
                // Refresh data
                $query = "SELECT p.*, b.nama as nama_balita, b.tanggal_lahir, b.jenis_kelamin 
                         FROM penimbangan p 
                         JOIN balita b ON p.balita_id = b.id 
                         WHERE p.id = $id";
                $result = mysqli_query($conn, $query);
                $data = mysqli_fetch_assoc($result);
            } else {
                $error = "Gagal memperbarui data: " . mysqli_error($conn);
            }
        }
    }
}

// Format datetime untuk input
$tanggal_formatted = date('Y-m-d\TH:i', strtotime($data['tanggal']));
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card card-posyandu">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="bi bi-pencil-square"></i> Edit Data Penimbangan
                        <small class="text-muted">ID: <?php echo $data['id']; ?></small>
                    </h4>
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
                    
                    <!-- Info Balita -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <small class="text-muted">Balita:</small>
                                    <h6><?php echo $data['nama_balita']; ?></h6>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted">Tanggal Lahir:</small>
                                    <h6><?php echo date('d/m/Y', strtotime($data['tanggal_lahir'])); ?></h6>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted">Jenis Kelamin:</small>
                                    <h6><?php echo ($data['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan'; ?></h6>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form -->
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Penimbangan <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" name="tanggal" 
                                    value="<?php echo $tanggal_formatted; ?>" required>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Berat Badan (kg) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="berat" 
                                        value="<?php echo $data['berat']; ?>" step="0.01" min="1" max="50" required>
                                    <span class="input-group-text">kg</span>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="tinggi" 
                                        value="<?php echo $data['tinggi']; ?>" step="0.1" min="30" max="150" required>
                                    <span class="input-group-text">cm</span>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lingkar Kepala (cm)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="lingkar_kepala" 
                                        value="<?php echo $data['lingkar_kepala']; ?>" step="0.1" min="20" max="60">
                                    <span class="input-group-text">cm</span>
                                </div>
                            </div>
                            
                            <!-- Perhitungan BMI/IMT -->
                            <div class="col-md-6 mb-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body py-2">
                                        <small>Indeks Massa Tubuh (IMT):</small>
                                        <?php
                                        // Hitung IMT
                                        $tinggi_m = $data['tinggi'] / 100;
                                        $imt = $data['berat'] / ($tinggi_m * $tinggi_m);
                                        
                                        // Tentukan status
                                        if ($imt < 14) $status = '<span class="badge bg-danger">Sangat Kurus</span>';
                                        elseif ($imt < 16) $status = '<span class="badge bg-warning">Kurus</span>';
                                        elseif ($imt < 18) $status = '<span class="badge bg-success">Normal</span>';
                                        elseif ($imt < 20) $status = '<span class="badge bg-warning">Berlebih</span>';
                                        else $status = '<span class="badge bg-danger">Obesitas</span>';
                                        ?>
                                        <h5 class="mb-0"><?php echo number_format($imt, 2); ?> <?php echo $status; ?></h5>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Catatan / Kondisi Kesehatan</label>
                                <textarea class="form-control" name="catatan" rows="3"><?php echo $data['catatan']; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <div>
                                <a href="../balita/detail.php?id=<?php echo $data['balita_id']; ?>" class="btn btn-info">
                                    <i class="bi bi-person"></i> Lihat Profil Balita
                                </a>
                                <button type="submit" class="btn btn-posyandu">
                                    <i class="bi bi-save"></i> Update Data
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php';?>