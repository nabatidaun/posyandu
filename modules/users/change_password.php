<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Cek ID parameter (jika ada = admin reset password user lain)
$reset_other = isset($_GET['id']) && is_numeric($_GET['id']);
$target_id = $reset_other ? (int)$_GET['id'] : $_SESSION['user_id'];

// Jika reset password user lain, harus admin
if ($reset_other && !isAdmin()) {
    header('Location: ../../dashboard.php');
    exit();
}

// Ambil data user
$query = "SELECT * FROM users WHERE id = $target_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    header('Location: index.php');
    exit();
}

$page_title = $reset_other ? "Reset Password User" : "Ganti Password";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($reset_other) {
        // Admin reset password user lain
        $new_password = clean_input($_POST['new_password']);
        $confirm_password = clean_input($_POST['confirm_password']);
        
        $errors = [];
        
        if (empty($new_password)) $errors[] = "Password baru harus diisi";
        if ($new_password != $confirm_password) $errors[] = "Password tidak cocok";
        
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'si', $hashed_password, $target_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = "Password untuk user '" . $user['username'] . "' berhasil direset!";
                
            } else {
                $errors[] = "Gagal reset password: " . mysqli_error($conn);
            }
        }
    } else {
        // User ganti password sendiri
        $current_password = clean_input($_POST['current_password']);
        $new_password = clean_input($_POST['new_password']);
        $confirm_password = clean_input($_POST['confirm_password']);
        
        $errors = [];
        
        if (empty($current_password)) $errors[] = "Password saat ini harus diisi";
        if (empty($new_password)) $errors[] = "Password baru harus diisi";
        if ($new_password != $confirm_password) $errors[] = "Password baru tidak cocok";
        
        // Verifikasi password saat ini
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = "Password saat ini salah!";
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'si', $hashed_password, $target_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = "Password berhasil diubah!";
                header('Location: ../../profile.php');
                exit();
            } else {
                $errors[] = "Gagal mengubah password: " . mysqli_error($conn);
            }
        }
    }
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-key"></i> <?php echo $page_title; ?></h2>
        <a href="<?php echo $reset_other ? 'detail.php?id=' . $target_id : '../../profile.php'; ?>" class="btn btn-outline-secondary">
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

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card card-posyandu">
                <div class="card-header">
                    <h5 class="mb-0">
                        <?php if ($reset_other): ?>
                        <i class="bi bi-person-gear"></i> Reset Password: <?php echo $user['username']; ?>
                        <?php else: ?>
                        <i class="bi bi-shield-lock"></i> Ganti Password Akun Anda
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($reset_other): ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        Anda akan mereset password untuk user <strong><?php echo $user['nama_lengkap']; ?></strong> (<?php echo $user['username']; ?>)
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <?php if (!$reset_other): ?>
                        <div class="mb-3">
                            <label class="form-label">Password Saat Ini <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="new_password" required>
                            <small class="text-muted">Minimal 6 karakter</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        
                        <div class="alert alert-info small">
                            <i class="bi bi-info-circle"></i>
                            <strong>Tips Password Aman:</strong>
                            <ul class="mb-0">
                                <li>Gunakan kombinasi huruf besar, kecil, angka, dan simbol</li>
                                <li>Minimal 8 karakter</li>
                                <li>Jangan gunakan informasi pribadi</li>
                                <li>Gunakan password yang berbeda dari akun lain</li>
                            </ul>
                        </div>
                        
                        <div class="text-end mt-4">
                            <button type="reset" class="btn btn-outline-secondary me-2">
                                <i class="bi bi-arrow-clockwise"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-posyandu">
                                <i class="bi bi-check-circle"></i> <?php echo $reset_other ? 'Reset Password' : 'Ganti Password'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>