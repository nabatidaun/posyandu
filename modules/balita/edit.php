<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

checkRole(['admin', 'kader']);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header('Location: index.php');
    exit();
}

// Ambil data balita
$query = "SELECT * FROM balita WHERE id = $id";
$result = mysqli_query($conn, $query);
$balita = mysqli_fetch_assoc($result);

if (!$balita) {
    $_SESSION['error'] = "Data balita tidak ditemukan";
    header('Location: index.php');
    exit();
}

// Ambil daftar orangtua
$orangtua_list = [];
$query_orangtua = "SELECT id, nama_lengkap, username FROM users WHERE role = 'orangtua' ORDER BY nama_lengkap";
$result_orangtua = mysqli_query($conn, $query_orangtua);
if ($result_orangtua) {
    while ($row = mysqli_fetch_assoc($result_orangtua)) {
        $orangtua_list[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nik = clean_input($_POST['nik']);
    $nama = clean_input($_POST['nama']);
    $tanggal_lahir = clean_input($_POST['tanggal_lahir']);
    $jenis_kelamin = clean_input($_POST['jenis_kelamin']);
    $nama_ibu = clean_input($_POST['nama_ibu']);
    $nama_ayah = clean_input($_POST['nama_ayah']);
    $alamat = clean_input($_POST['alamat']);
    $no_telepon = clean_input($_POST['no_telepon']);
    $orangtua_id = clean_input($_POST['orangtua_id']);
    
    $errors = [];
    
    // Validasi
    if (empty($nik)) $errors[] = "NIK harus diisi";
    if (empty($nama)) $errors[] = "Nama balita harus diisi";
    if (empty($tanggal_lahir)) $errors[] = "Tanggal lahir harus diisi";
    if (!in_array($jenis_kelamin, ['L', 'P'])) $errors[] = "Jenis kelamin tidak valid";
    
    // Cek NIK sudah ada (kecuali untuk data ini sendiri)
    $check = mysqli_query($conn, "SELECT id FROM balita WHERE nik = '$nik' AND id != $id");
    if (mysqli_num_rows($check) > 0) {
        $errors[] = "NIK sudah digunakan oleh balita lain";
    }
    
    if (empty($errors)) {
        // Update database
        $query = "UPDATE balita SET 
                  nik = ?, nama = ?, tanggal_lahir = ?, jenis_kelamin = ?, 
                  nama_ibu = ?, nama_ayah = ?, alamat = ?, no_telepon = ?, orangtua_id = ?
                  WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ssssssssii', 
            $nik, $nama, $tanggal_lahir, $jenis_kelamin, $nama_ibu, $nama_ayah, 
            $alamat, $no_telepon, $orangtua_id, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Data balita berhasil diperbarui!";
        } else {
            $errors[] = "Gagal memperbarui data: " . mysqli_error($conn);
        }
    }
}

$page_title = "Edit Data Balita";
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-gear"></i> Edit Data Balita</h2>
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h5><i class="bi bi-exclamation-triangle"></i> Error:</h5>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
            <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">Form Edit Data Balita</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <!-- Kolom 1 -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">NIK Balita <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nik" required 
                                   value="<?php echo htmlspecialchars($balita['nik']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Balita <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama" required 
                                   value="<?php echo htmlspecialchars($balita['nama']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tanggal_lahir" required 
                                   value="<?php echo $balita['tanggal_lahir']; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select class="form-select" name="jenis_kelamin" required>
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="L" <?php echo ($balita['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="P" <?php echo ($balita['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Kolom 2 -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Nama Ibu</label>
                            <input type="text" class="form-control" name="nama_ibu"
                                   value="<?php echo htmlspecialchars($balita['nama_ibu']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Ayah</label>
                            <input type="text" class="form-control" name="nama_ayah"
                                   value="<?php echo htmlspecialchars($balita['nama_ayah']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" rows="2"><?php echo htmlspecialchars($balita['alamat']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" name="no_telepon"
                                   value="<?php echo htmlspecialchars($balita['no_telepon']); ?>">
                        </div>
                        
                        <!-- DROPDOWN ORANGTUA -->
                        <div class="mb-3">
                            <label class="form-label">Orang Tua <span class="text-danger">*</span></label>
                            <select class="form-select" name="orangtua_id" required>
                                <option value="">Pilih Orang Tua</option>
                                <?php if (!empty($orangtua_list)): ?>
                                    <?php foreach ($orangtua_list as $orangtua): ?>
                                    <option value="<?php echo $orangtua['id']; ?>" 
                                        <?php echo ($balita['orangtua_id'] == $orangtua['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($orangtua['nama_lengkap'] . ' (' . $orangtua['username'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>Tidak ada data orangtua</option>
                                <?php endif; ?>
                            </select>
                            <small class="text-muted">Pilih akun orangtua untuk balita ini</small>
                        </div>
                    </div>
                </div>
                
                <div class="text-end mt-4">
                    <button type="reset" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save"></i> Update Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>