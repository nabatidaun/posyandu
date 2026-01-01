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

// Ambil data jadwal
$query = "SELECT * FROM jadwal WHERE id = $id";
$result = mysqli_query($conn, $query);
$jadwal = mysqli_fetch_assoc($result);

if (!$jadwal) {
    $_SESSION['error'] = "Jadwal tidak ditemukan!";
    header('Location: index.php');
    exit();
}

$page_title = "Edit Jadwal";
$dashboard_page = true;

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = clean_input($_POST['judul']);
    $deskripsi = clean_input($_POST['deskripsi']);
    $tipe = clean_input($_POST['tipe']);
    $tanggal = clean_input($_POST['tanggal']);
    $waktu = clean_input($_POST['waktu']);
    $lokasi = clean_input($_POST['lokasi']);
    $peserta = clean_input($_POST['peserta']);
    
    // Validasi
    $errors = [];
    
    if (empty($judul)) {
        $errors[] = "Judul harus diisi";
    }
    
    if (empty($tanggal)) {
        $errors[] = "Tanggal harus diisi";
    }
    
    if (empty($tipe) || !in_array($tipe, ['penimbangan', 'senam_lansia', 'imunisasi', 'kegiatan', 'lainnya'])) {
        $errors[] = "Tipe jadwal tidak valid";
    }
    
    if (empty($peserta) || !in_array($peserta, ['balita', 'lansia', 'semua', 'kader'])) {
        $errors[] = "Peserta tidak valid";
    }
    
    // Jika tidak ada error, update database
    if (empty($errors)) {
        $query = "UPDATE jadwal SET 
                  judul = ?, 
                  deskripsi = ?, 
                  tipe = ?, 
                  tanggal = ?, 
                  waktu = ?, 
                  lokasi = ?, 
                  peserta = ? 
                  WHERE id = ?";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'sssssssi', $judul, $deskripsi, $tipe, $tanggal, $waktu, $lokasi, $peserta, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Jadwal berhasil diperbarui!";
        } else {
            $errors[] = "Gagal memperbarui jadwal: " . mysqli_error($conn);
        }
    }
}
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-calendar-check"></i> Edit Jadwal</h2>
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Pesan Error -->
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h5><i class="bi bi-exclamation-triangle"></i> Terjadi Kesalahan:</h5>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
            <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- Form -->
    <div class="card card-posyandu">
        <div class="card-header">
            <h5 class="mb-0">Form Edit Jadwal</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Jadwal <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="judul" name="judul" 
                                   value="<?php echo isset($_POST['judul']) ? $_POST['judul'] : $jadwal['judul']; ?>" 
                                   placeholder="Contoh: Penimbangan Rutin Bulan Januari" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" 
                                      placeholder="Deskripsi lengkap tentang jadwal ini..."><?php echo isset($_POST['deskripsi']) ? $_POST['deskripsi'] : $jadwal['deskripsi']; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="lokasi" class="form-label">Lokasi</label>
                            <input type="text" class="form-control" id="lokasi" name="lokasi" 
                                   value="<?php echo isset($_POST['lokasi']) ? $_POST['lokasi'] : $jadwal['lokasi']; ?>" 
                                   placeholder="Contoh: Posyandu Melati, Lapangan Kelurahan, dll">
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="tipe" class="form-label">Tipe Jadwal <span class="text-danger">*</span></label>
                            <select class="form-select" id="tipe" name="tipe" required>
                                <option value="">Pilih Tipe</option>
                                <option value="penimbangan" <?php echo ((isset($_POST['tipe']) && $_POST['tipe'] == 'penimbangan') || $jadwal['tipe'] == 'penimbangan') ? 'selected' : ''; ?>>Penimbangan</option>
                                <option value="senam_lansia" <?php echo ((isset($_POST['tipe']) && $_POST['tipe'] == 'senam_lansia') || $jadwal['tipe'] == 'senam_lansia') ? 'selected' : ''; ?>>Senam Lansia</option>
                                <option value="imunisasi" <?php echo ((isset($_POST['tipe']) && $_POST['tipe'] == 'imunisasi') || $jadwal['tipe'] == 'imunisasi') ? 'selected' : ''; ?>>Imunisasi</option>
                                <option value="kegiatan" <?php echo ((isset($_POST['tipe']) && $_POST['tipe'] == 'kegiatan') || $jadwal['tipe'] == 'kegiatan') ? 'selected' : ''; ?>>Kegiatan Lainnya</option>
                                <option value="lainnya" <?php echo ((isset($_POST['tipe']) && $_POST['tipe'] == 'lainnya') || $jadwal['tipe'] == 'lainnya') ? 'selected' : ''; ?>>Lainnya</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="tanggal" class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tanggal" name="tanggal" 
                                   value="<?php echo isset($_POST['tanggal']) ? $_POST['tanggal'] : $jadwal['tanggal']; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="waktu" class="form-label">Waktu</label>
                            <input type="time" class="form-control" id="waktu" name="waktu" 
                                   value="<?php echo isset($_POST['waktu']) ? $_POST['waktu'] : $jadwal['waktu']; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="peserta" class="form-label">Peserta <span class="text-danger">*</span></label>
                            <select class="form-select" id="peserta" name="peserta" required>
                                <option value="">Pilih Peserta</option>
                                <option value="balita" <?php echo ((isset($_POST['peserta']) && $_POST['peserta'] == 'balita') || $jadwal['peserta'] == 'balita') ? 'selected' : ''; ?>>Balita</option>
                                <option value="lansia" <?php echo ((isset($_POST['peserta']) && $_POST['peserta'] == 'lansia') || $jadwal['peserta'] == 'lansia') ? 'selected' : ''; ?>>Lansia</option>
                                <option value="semua" <?php echo ((isset($_POST['peserta']) && $_POST['peserta'] == 'semua') || $jadwal['peserta'] == 'semua') ? 'selected' : ''; ?>>Semua</option>
                                <option value="kader" <?php echo ((isset($_POST['peserta']) && $_POST['peserta'] == 'kader') || $jadwal['peserta'] == 'kader') ? 'selected' : ''; ?>>Kader</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="text-end mt-4">
                    <a href="index.php" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-posyandu">
                        <i class="bi bi-save"></i> Update Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php';?>