<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Cek akses - admin dan kader bisa input balita
checkRole(['admin', 'kader']);

$page_title = "Tambah Data Balita";
include '../../includes/header.php';
include '../../includes/navbar.php';

// Ambil daftar orangtua untuk dropdown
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
    
    // Cek NIK sudah ada
    $check = mysqli_query($conn, "SELECT id FROM balita WHERE nik = '$nik'");
    if (mysqli_num_rows($check) > 0) {
        $errors[] = "NIK sudah terdaftar";
    }
    
    if (empty($errors)) {
        // Insert ke database
        $query = "INSERT INTO balita (nik, nama, tanggal_lahir, jenis_kelamin, nama_ibu, nama_ayah, alamat, no_telepon, orangtua_id) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ssssssssi', 
            $nik, $nama, $tanggal_lahir, $jenis_kelamin, $nama_ibu, $nama_ayah, $alamat, $no_telepon, $orangtua_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Data balita berhasil ditambahkan!";
        } else {
            $errors[] = "Gagal menambahkan data: " . mysqli_error($conn);
        }
    }
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-plus"></i> Tambah Data Balita</h2>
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
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Form Tambah Data Balita</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <!-- Kolom 1 -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">NIK Balita <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nik" required 
                                   value="<?php echo isset($_POST['nik']) ? $_POST['nik'] : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Balita <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama" required 
                                   value="<?php echo isset($_POST['nama']) ? $_POST['nama'] : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tanggal_lahir" required 
                                   value="<?php echo isset($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select class="form-select" name="jenis_kelamin" required>
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="L" <?php echo (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="P" <?php echo (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Kolom 2 -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Nama Ibu</label>
                            <input type="text" class="form-control" name="nama_ibu"
                                   value="<?php echo isset($_POST['nama_ibu']) ? $_POST['nama_ibu'] : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Ayah</label>
                            <input type="text" class="form-control" name="nama_ayah"
                                   value="<?php echo isset($_POST['nama_ayah']) ? $_POST['nama_ayah'] : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" rows="2"><?php echo isset($_POST['alamat']) ? $_POST['alamat'] : ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" name="no_telepon"
                                   value="<?php echo isset($_POST['no_telepon']) ? $_POST['no_telepon'] : ''; ?>">
                        </div>
                        
                        <!-- DROPDOWN ORANGTUA -->
                        <div class="mb-3">
                            <label class="form-label">Orang Tua <span class="text-danger">*</span></label>
                            <select class="form-select" name="orangtua_id" required>
                                <option value="">Pilih Orang Tua</option>
                                <?php if (!empty($orangtua_list)): ?>
                                    <?php foreach ($orangtua_list as $orangtua): ?>
                                    <option value="<?php echo $orangtua['id']; ?>" 
                                        <?php echo (isset($_POST['orangtua_id']) && $_POST['orangtua_id'] == $orangtua['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($orangtua['nama_lengkap'] . ' (' . $orangtua['username'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>Tidak ada data orangtua</option>
                                <?php endif; ?>
                            </select>
                            <?php if (empty($orangtua_list)): ?>
                            <small class="text-danger">
                                <i class="bi bi-exclamation-triangle"></i> 
                                Belum ada user dengan role "orangtua". 
                                <a href="../users/create.php" target="_blank">Buat user orangtua terlebih dahulu</a>
                            </small>
                            <?php else: ?>
                            <small class="text-muted">Pilih akun orangtua yang akan dikaitkan dengan balita ini</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Info Penting -->
                <div class="alert alert-info mt-3">
                    <h6><i class="bi bi-info-circle"></i> Informasi Penting:</h6>
                    <ul class="mb-0">
                        <li>Data yang ditandai <span class="text-danger">*</span> wajib diisi</li>
                        <li>Pemilihan <strong>Orang Tua</strong> sangat penting untuk mengaktifkan dashboard orangtua</li>
                        <li>Pastikan user orangtua sudah dibuat terlebih dahulu</li>
                    </ul>
                </div>
                
                <div class="text-end mt-4">
                    <button type="reset" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan Data Balita
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>