<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Hanya admin yang boleh akses
checkRole(['admin']);

// Cek akses - hanya admin yang bisa akses (beda dengan lansia!)
if ($_SESSION['role'] != 'admin') {
    $_SESSION['error'] = "Akses ditolak! Hanya admin yang dapat mengelola data kader.";
    header('Location: ../../dashboard.php');
    exit();
}

$page_title = "Tambah User Baru";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username']);
    $password = clean_input($_POST['password']);
    $confirm_password = clean_input($_POST['confirm_password']);
    $nama_lengkap = clean_input($_POST['nama_lengkap']);
    $role = clean_input($_POST['role']);
    $telepon = clean_input($_POST['telepon']);
    $alamat = clean_input($_POST['alamat']);
    
    $errors = [];
    
    // Validasi
    if (empty($username)) $errors[] = "Username harus diisi";
    if (empty($password)) $errors[] = "Password harus diisi";
    if ($password != $confirm_password) $errors[] = "Password tidak cocok";
    if (empty($nama_lengkap)) $errors[] = "Nama lengkap harus diisi";
    if (!in_array($role, ['admin', 'kader', 'orangtua'])) $errors[] = "Role tidak valid";
    
    // Cek username sudah ada
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        $errors[] = "Username sudah digunakan";
    }
    
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert ke database
        $query = "INSERT INTO users (username, password, nama_lengkap, role, telepon, alamat) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ssssss', $username, $hashed_password, $nama_lengkap, $role, $telepon, $alamat);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "User berhasil ditambahkan!";
        } else {
            $errors[] = "Gagal menambahkan user: " . mysqli_error($conn);
        }
    }
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-plus"></i> Tambah User Baru</h2>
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

    <div class="card card-posyandu">
        <div class="card-header">
            <h5 class="mb-0">Form Tambah User</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" required
                                   value="<?php echo isset($_POST['username']) ? $_POST['username'] : ''; ?>">
                            <small class="text-muted">Untuk login, harus unik</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_lengkap" required
                                   value="<?php echo isset($_POST['nama_lengkap']) ? $_POST['nama_lengkap'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" name="role" required>
                                <option value="">Pilih Role</option>
                                <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                <option value="kader" <?php echo (isset($_POST['role']) && $_POST['role'] == 'kader') ? 'selected' : ''; ?>>Kader</option>
                                <option value="orangtua" <?php echo (isset($_POST['role']) && $_POST['role'] == 'orangtua') ? 'selected' : ''; ?>>Orang Tua</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Telepon</label>
                            <input type="text" class="form-control" name="telepon"
                                   value="<?php echo isset($_POST['telepon']) ? $_POST['telepon'] : ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" rows="3"><?php echo isset($_POST['alamat']) ? $_POST['alamat'] : ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Informasi:</label>
                            <div class="alert alert-info small">
                                <strong>Keterangan Role:</strong><br>
                                • <strong>Admin</strong>: Akses penuh ke semua fitur<br>
                                • <strong>Kader</strong>: Bisa input data dan kelola jadwal<br>
                                • <strong>Orang Tua</strong>: Hanya bisa lihat data anak sendiri
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-end mt-4">
                    <button type="reset" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </button>
                    <button type="submit" class="btn btn-posyandu">
                        <i class="bi bi-save"></i> Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>