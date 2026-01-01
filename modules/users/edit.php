<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Hanya admin yang boleh akses
checkRole(['admin']);

// Cek ID parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Ambil data user
$query = "SELECT * FROM users WHERE id = $id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    $_SESSION['error'] = "User tidak ditemukan!";
    header('Location: index.php');
    exit();
}

$page_title = "Edit User: " . $user['username'];
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username']);
    $nama_lengkap = clean_input($_POST['nama_lengkap']);
    $role = clean_input($_POST['role']);
    $telepon = clean_input($_POST['telepon']);
    $alamat = clean_input($_POST['alamat']);
    $status = isset($_POST['status']) ? 1 : 0;
    
    $errors = [];
    
    // Validasi
    if (empty($username)) $errors[] = "Username harus diisi";
    if (empty($nama_lengkap)) $errors[] = "Nama lengkap harus diisi";
    if (!in_array($role, ['admin', 'kader', 'orangtua'])) $errors[] = "Role tidak valid";
    
    // Cek username sudah ada (kecuali untuk user ini sendiri)
    $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username' AND id != $id");
    if (mysqli_num_rows($check) > 0) {
        $errors[] = "Username sudah digunakan";
    }
    
    // Cek apakah mengedit role sendiri
    if ($id == $_SESSION['user_id'] && $role != 'admin') {
        $errors[] = "Anda tidak bisa mengubah role akun sendiri!";
    }
    
    if (empty($errors)) {
        // Update database
        $query = "UPDATE users SET 
                  username = ?, 
                  nama_lengkap = ?, 
                  role = ?, 
                  telepon = ?, 
                  alamat = ?
                  WHERE id = ?";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'sssssi', $username, $nama_lengkap, $role, $telepon, $alamat, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "User berhasil diperbarui!";
            
            // Jika mengedit profil sendiri, update session
            if ($id == $_SESSION['user_id']) {
                $_SESSION['username'] = $username;
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['role'] = $role;
            }
            
        } else {
            $errors[] = "Gagal memperbarui user: " . mysqli_error($conn);
        }
    }
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-gear"></i> Edit User</h2>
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
            <h5 class="mb-0">Edit User: <?php echo $user['username']; ?></h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" required
                                   value="<?php echo isset($_POST['username']) ? $_POST['username'] : $user['username']; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_lengkap" required
                                   value="<?php echo isset($_POST['nama_lengkap']) ? $_POST['nama_lengkap'] : $user['nama_lengkap']; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" name="role" required <?php echo ($id == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                <option value="">Pilih Role</option>
                                <option value="admin" <?php echo ((isset($_POST['role']) && $_POST['role'] == 'admin') || $user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                <option value="kader" <?php echo ((isset($_POST['role']) && $_POST['role'] == 'kader') || $user['role'] == 'kader') ? 'selected' : ''; ?>>Kader</option>
                                <option value="orangtua" <?php echo ((isset($_POST['role']) && $_POST['role'] == 'orangtua') || $user['role'] == 'orangtua') ? 'selected' : ''; ?>>Orang Tua</option>
                            </select>
                            <?php if ($id == $_SESSION['user_id']): ?>
                            <input type="hidden" name="role" value="<?php echo $user['role']; ?>">
                            <small class="text-muted">Anda tidak bisa mengubah role akun sendiri</small>
                            <?php endif; ?>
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
                            <textarea class="form-control" name="alamat" rows="3"><?php echo isset($_POST['alamat']) ? $_POST['alamat'] : $user['alamat']; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Informasi Akun</label>
                            <div class="alert alert-info small">
                                <p class="mb-1"><strong>ID:</strong> <?php echo $user['id']; ?></p>
                                <p class="mb-1"><strong>Tanggal Daftar:</strong> <?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></p>
                                <p class="mb-1"><strong>Terakhir Login:</strong> <?php echo '-'; ?></p>
                                <?php if ($id == $_SESSION['user_id']): ?>
                                <p class="mb-0 text-danger"><i class="bi bi-exclamation-triangle"></i> Ini adalah akun Anda sendiri</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-end mt-4">
                    <a href="index.php" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-posyandu">
                        <i class="bi bi-save"></i> Update User
                    </button>
                </div>
            </form>
            
            <?php if ($id != $_SESSION['user_id']): ?>
            <hr>
            <div class="mt-3">
                <h6><i class="bi bi-shield-exclamation"></i> Action Berbahaya</h6>
                <div class="d-flex gap-2">
                    <a href="change_password.php?id=<?php echo $id; ?>" class="btn btn-outline-warning btn-sm">
                        <i class="bi bi-key"></i> Reset Password
                    </a>
                    <a href="delete.php?id=<?php echo $id; ?>" 
                       class="btn btn-outline-danger btn-sm"
                       onclick="return confirm('Yakin hapus user <?php echo $user['username']; ?>? Tindakan ini tidak bisa dibatalkan!')">
                        <i class="bi bi-trash"></i> Hapus User
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>