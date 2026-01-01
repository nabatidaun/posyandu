<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

// Check role access
$allowed_roles = ['admin', 'kader']; // Sesuaikan per module
checkRole($allowed_roles);

$page_title = "Edit Penimbangan";
$dashboard_page = false; // Bukan halaman dashboard

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';

$id = (int)$_GET['id'];

// Ambil data imunisasi
$query = "SELECT i.*, b.nama as nama_balita, b.tanggal_lahir, 
          j.nama as nama_jenis, j.kode as kode_jenis
          FROM imunisasi i 
          JOIN balita b ON i.balita_id = b.id 
          LEFT JOIN jenis_imunisasi j ON i.jenis_imunisasi_id = j.id 
          WHERE i.id = $id";
$result = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header('Location: index.php');
    exit();
}

// Ambil data jenis imunisasi
$query_jenis = "SELECT * FROM jenis_imunisasi ORDER BY usia_min";
$result_jenis = mysqli_query($conn, $query_jenis);

$page_title = "Edit Data Imunisasi";
$dashboard_page = true;

// Proses form submit
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $jenis_imunisasi_id = !empty($_POST['jenis_imunisasi_id']) ? (int)clean_input($_POST['jenis_imunisasi_id']) : null;
    $jenis_custom = !empty($_POST['jenis_custom']) ? clean_input($_POST['jenis_custom']) : null;
    $tanggal = clean_input($_POST['tanggal']);
    $dosis = clean_input($_POST['dosis']);
    $batch_number = clean_input($_POST['batch_number']);
    $dokter = clean_input($_POST['dokter']);
    $lokasi = clean_input($_POST['lokasi']);
    $keterangan = clean_input($_POST['keterangan']);
    
    // Validasi
    if (empty($tanggal)) {
        $error = "Tanggal wajib diisi!";
    } elseif (empty($jenis_imunisasi_id) && empty($jenis_custom)) {
        $error = "Pilih jenis imunisasi atau isi jenis custom!";
    } else {
        // Tentukan jenis imunisasi
        if ($jenis_imunisasi_id) {
            $query = "UPDATE imunisasi SET 
                     jenis_imunisasi_id = $jenis_imunisasi_id,
                     jenis = NULL,
                     tanggal = '$tanggal',
                     dosis = '$dosis',
                     batch_number = '$batch_number',
                     dokter = '$dokter',
                     lokasi = '$lokasi',
                     keterangan = '$keterangan'
                     WHERE id = $id";
        } else {
            $query = "UPDATE imunisasi SET 
                     jenis_imunisasi_id = NULL,
                     jenis = '$jenis_custom',
                     tanggal = '$tanggal',
                     dosis = '$dosis',
                     batch_number = '$batch_number',
                     dokter = '$dokter',
                     lokasi = '$lokasi',
                     keterangan = '$keterangan'
                     WHERE id = $id";
        }
        
        if (mysqli_query($conn, $query)) {
            $success = "Data imunisasi berhasil diperbarui!";
            
            // Refresh data
            $query = "SELECT i.*, b.nama as nama_balita, b.tanggal_lahir, 
                     j.nama as nama_jenis, j.kode as kode_jenis
                     FROM imunisasi i 
                     JOIN balita b ON i.balita_id = b.id 
                     LEFT JOIN jenis_imunisasi j ON i.jenis_imunisasi_id = j.id 
                     WHERE i.id = $id";
            $result = mysqli_query($conn, $query);
            $data = mysqli_fetch_assoc($result);
        } else {
            $error = "Gagal memperbarui data: " . mysqli_error($conn);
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
                        <i class="bi bi-pencil-square"></i> Edit Data Imunisasi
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
                                <div class="col-md-6">
                                    <small class="text-muted">Balita:</small>
                                    <h6>
                                        <a href="../balita/detail.php?id=<?php echo $data['balita_id']; ?>" class="text-decoration-none">
                                            <?php echo $data['nama_balita']; ?>
                                        </a>
                                    </h6>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Usia Saat Vaksin:</small>
                                    <h6>
                                        <?php
                                        if ($data['tanggal_lahir'] && $data['tanggal']) {
                                            $lahir = new DateTime($data['tanggal_lahir']);
                                            $vaksin = new DateTime($data['tanggal']);
                                            $usia = $lahir->diff($vaksin);
                                            
                                            if ($usia->y > 0) {
                                                echo $usia->y . ' thn ' . $usia->m . ' bln';
                                            } else {
                                                echo $usia->m . ' bln ' . $usia->d . ' hr';
                                            }
                                        }
                                        ?>
                                    </h6>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form -->
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Imunisasi <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" name="tanggal" 
                                    value="<?php echo $tanggal_formatted; ?>" required>
                            </div>
                            
                            <!-- Jenis Imunisasi -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Imunisasi Standar</label>
                                <select class="form-select" name="jenis_imunisasi_id" id="jenisSelect">
                                    <option value="">Pilih Jenis Standar...</option>
                                    <?php 
                                    mysqli_data_seek($result_jenis, 0);
                                    while ($jenis = mysqli_fetch_assoc($result_jenis)): 
                                    ?>
                                    <option value="<?php echo $jenis['id']; ?>" 
                                        <?php echo ($data['jenis_imunisasi_id'] == $jenis['id']) ? 'selected' : ''; ?>>
                                        <?php echo $jenis['kode']; ?> - <?php echo $jenis['nama']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Atau Jenis Custom</label>
                                <input type="text" class="form-control" name="jenis_custom" 
                                    value="<?php echo ($data['jenis_imunisasi_id']) ? '' : $data['jenis']; ?>"
                                    placeholder="Kosongkan jika menggunakan jenis standar">
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Dosis</label>
                                <input type="text" class="form-control" name="dosis" 
                                    value="<?php echo $data['dosis']; ?>"
                                    placeholder="Contoh: 0.5 ml">
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Nomor Batch</label>
                                <input type="text" class="form-control" name="batch_number" 
                                    value="<?php echo $data['batch_number']; ?>">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Dokter/Bidan</label>
                                <input type="text" class="form-control" name="dokter" 
                                    value="<?php echo $data['dokter']; ?>">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Lokasi</label>
                                <input type="text" class="form-control" name="lokasi" 
                                    value="<?php echo $data['lokasi']; ?>">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Reaksi / Efek Samping</label>
                                <input type="text" class="form-control" name="efek_samping" 
                                    value="<?php echo $data['efek_samping'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Keterangan Tambahan</label>
                                <textarea class="form-control" name="keterangan" rows="3"><?php echo $data['keterangan']; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <div>
                                <a href="delete.php?id=<?php echo $id; ?>" class="btn btn-danger btn-delete" 
                                   onclick="return confirm('Yakin hapus data imunisasi ini?')">
                                    <i class="bi bi-trash"></i> Hapus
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
                        <?php echo date('d/m/Y H:i', strtotime($data['created_at'] ?? 'now')); ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php';?>