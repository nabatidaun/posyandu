<?php
// File ini di root, bukan di modules/users/
require_once 'config/database.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Ambil data user
$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

$page_title = "Edit Profil";
include 'includes/header.php';
include 'includes/navbar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = clean_input($_POST['nama_lengkap']);
    $telepon = clean_input($_POST['telepon']);
    $alamat = clean_input($_POST['alamat']);
    
    $errors = [];
    
    if (empty($nama_lengkap)) $errors[] = "Nama lengkap harus diisi";
    
    if (empty($errors)) {
        $query = "UPDATE users SET 
                  nama_lengkap = ?, 
                  telepon = ?, 
                  alamat = ? 
                  WHERE id = ?";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'sssi', $nama_lengkap, $telepon, $alamat, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Update session
            $_SESSION['nama_lengkap'] = $nama_lengkap;
            
            $_SESSION['success'] = "Profil berhasil diperbarui!";
            header('Location: profile.php');
            exit();
        } else {
            $errors[] = "Gagal memperbarui profil: " . mysqli_error($conn);
        }
    }
}
?>

<div class="container-fluid mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-person-bounding-box"></i> Edit Profil</h2>
                <a href="profile.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali ke Profil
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
                    <h5 class="mb-0">Form Edit Profil</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" value="<?php echo $user['username']; ?>" disabled>
                                    <small class="text-muted">Username tidak bisa diubah</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Role</label>
                                    <input type="text" class="form-control" value="<?php echo getRoleText($user['role']); ?>" disabled>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="nama_lengkap" required
                                           value="<?php echo isset($_POST['nama_lengkap']) ? $_POST['nama_lengkap'] : $user['nama_lengkap']; ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Telepon</label>
                                    <input type="text" class="form-control" name="telepon"
                                           value="<?php echo isset($_POST['telepon']) ? $_POST['telepon'] : $user['telepon']; ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Alamat</label>
                                    <textarea class="form-control" name="alamat" rows="4"><?php echo isset($_POST['alamat']) ? $_POST['alamat'] : $user['alamat']; ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info small mt-3">
                            <i class="bi bi-info-circle"></i>
                            Data yang diupdate akan langsung tersimpan di sistem. Untuk mengganti password, silakan gunakan menu <a href="change_password.php">Ganti Password</a>.
                        </div>
                        
                        <div class="text-end mt-4">
                            <button type="reset" class="btn btn-outline-secondary me-2">
                                <i class="bi bi-arrow-clockwise"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-posyandu">
                                <i class="bi bi-save"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>