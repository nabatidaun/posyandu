<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Hanya admin yang bisa akses backup
if ($_SESSION['role'] != 'admin') {
    header('Location: ../../login.php');
    exit();
}

$page_title = "Backup Database";
include '../../includes/header.php';
include '../../includes/navbar.php';

// Fungsi untuk membuat backup
function createBackup($conn, $user_id) {
    $backup_dir = '../../backups/';
    
    // Buat folder backups jika belum ada
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backup_dir . $filename;
    
    // Dapatkan semua tabel
    $tables = array();
    $result = mysqli_query($conn, 'SHOW TABLES');
    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }
    
    $sql = "-- Backup Database Posyandu\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $sql .= "-- User: " . $_SESSION['nama_lengkap'] . "\n\n";
    
    foreach ($tables as $table) {
        // Dapatkan struktur tabel
        $result = mysqli_query($conn, "SHOW CREATE TABLE `$table`");
        $row = mysqli_fetch_row($result);
        $sql .= "\n-- Table structure for table `$table`\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql .= $row[1] . ";\n\n";
        
        // Dapatkan data
        $result = mysqli_query($conn, "SELECT * FROM `$table`");
        $num_fields = mysqli_num_fields($result);
        
        if ($num_fields > 0) {
            $sql .= "-- Dumping data for table `$table`\n";
            $sql .= "INSERT INTO `$table` VALUES\n";
            
            $first = true;
            while ($row = mysqli_fetch_row($result)) {
                if (!$first) {
                    $sql .= ",\n";
                }
                $first = false;
                
                $values = array();
                foreach ($row as $value) {
                    $values[] = "'" . mysqli_real_escape_string($conn, $value) . "'";
                }
                $sql .= "(" . implode(', ', $values) . ")";
            }
            $sql .= ";\n\n";
        }
    }
    
    // Simpan ke file
    if (file_put_contents($filepath, $sql)) {
        // Log backup ke database
        $log_query = "INSERT INTO backup_log (filename, filepath, filesize, user_id) 
                      VALUES ('$filename', '$filepath', " . filesize($filepath) . ", $user_id)";
        mysqli_query($conn, $log_query);
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'filesize' => formatSize(filesize($filepath))
        ];
    } else {
        return ['success' => false, 'message' => 'Gagal membuat file backup'];
    }
}

// Fungsi format size
function formatSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

// Proses backup jika ada request
if (isset($_POST['action'])) {
    if ($_POST['action'] == 'backup') {
        $result = createBackup($conn, $_SESSION['user_id']);
        if ($result['success']) {
            $success_message = "Backup berhasil dibuat: " . $result['filename'] . " (" . $result['filesize'] . ")";
        } else {
            $error_message = $result['message'];
        }
    } elseif ($_POST['action'] == 'restore' && isset($_FILES['backup_file'])) {
        // Proses restore
        $file = $_FILES['backup_file'];
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $file['tmp_name'];
            $content = file_get_contents($tmp_name);
            
            // Eksekusi SQL
            $queries = explode(';', $content);
            $success_count = 0;
            
            mysqli_begin_transaction($conn);
            
            try {
                foreach ($queries as $query) {
                    $query = trim($query);
                    if (!empty($query)) {
                        mysqli_query($conn, $query);
                        $success_count++;
                    }
                }
                mysqli_commit($conn);
                $success_message = "Restore berhasil! " . $success_count . " query dieksekusi.";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error_message = "Restore gagal: " . $e->getMessage();
            }
        } else {
            $error_message = "Upload file gagal. Error code: " . $file['error'];
        }
    }
}

// Ambil daftar backup
$backup_list = array();
$backup_dir = '../../backups/';
if (is_dir($backup_dir)) {
    $files = scandir($backup_dir, SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..' && pathinfo($file, PATHINFO_EXTENSION) == 'sql') {
            $filepath = $backup_dir . $file;
            $backup_list[] = [
                'filename' => $file,
                'filepath' => $filepath,
                'filesize' => formatSize(filesize($filepath)),
                'modified' => date('d/m/Y H:i:s', filemtime($filepath))
            ];
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
            <?php include '../../includes/sidebar.php'; ?>
        </div>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="bi bi-database-check"></i> Backup Database
                </h1>
            </div>
            
            <!-- Alert Messages -->
            <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <!-- Backup & Restore Cards -->
            <div class="row mb-4">
                <!-- Backup Database -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-database-add"></i> Buat Backup</h5>
                        </div>
                        <div class="card-body">
                            <p>Buat backup lengkap database Posyandu. Backup akan disimpan dalam format SQL.</p>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                <strong>Informasi Database:</strong><br>
                                <small>
                                    <?php
                                    $db_size = 0;
                                    $result = mysqli_query($conn, "SHOW TABLE STATUS");
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $db_size += $row['Data_length'] + $row['Index_length'];
                                    }
                                    ?>
                                    Total Tables: <?php echo mysqli_num_rows(mysqli_query($conn, "SHOW TABLES")); ?><br>
                                    Total Size: <?php echo formatSize($db_size); ?><br>
                                    Last Backup: <?php echo count($backup_list) > 0 ? $backup_list[0]['modified'] : 'Belum ada backup'; ?>
                                </small>
                            </div>
                            
                            <form method="POST" id="backupForm">
                                <input type="hidden" name="action" value="backup">
                                
                                <div class="mb-3">
                                    <label class="form-label">Nama File:</label>
                                    <input type="text" class="form-control" 
                                           value="backup_<?php echo date('Y-m-d_H-i-s'); ?>.sql" readonly>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Include Data:</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="include_data" checked>
                                        <label class="form-check-label" for="include_data">
                                            Termasuk data lengkap
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="compress" checked>
                                        <label class="form-check-label" for="compress">
                                            Kompresi file (zip)
                                        </label>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-download"></i> Buat Backup Sekarang
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Restore Database -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bi bi-database-gear"></i> Restore Database</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> 
                                <strong>PERINGATAN!</strong> Restore database akan mengganti semua data yang ada. 
                                Pastikan Anda sudah membuat backup terlebih dahulu.
                            </div>
                            
                            <form method="POST" enctype="multipart/form-data" id="restoreForm">
                                <input type="hidden" name="action" value="restore">
                                
                                <div class="mb-3">
                                    <label class="form-label">Pilih File Backup (.sql):</label>
                                    <input type="file" class="form-control" name="backup_file" 
                                           accept=".sql,.txt" required>
                                    <small class="text-muted">Hanya file SQL yang didukung</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Opsi Restore:</label>
                                    <select class="form-select" name="restore_option">
                                        <option value="full">Full Restore (Ganti semua data)</option>
                                        <option value="merge">Merge Data (Tambahkan data baru saja)</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="confirm_restore" required>
                                        <label class="form-check-label" for="confirm_restore">
                                            Saya mengerti bahwa semua data saat ini akan diganti
                                        </label>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-warning w-100" id="restoreBtn" disabled>
                                    <i class="bi bi-upload"></i> Restore Database
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Daftar Backup -->
            <div class="card shadow">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-archive"></i> Daftar Backup Tersedia</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nama File</th>
                                    <th>Ukuran</th>
                                    <th>Tanggal Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($backup_list) > 0): ?>
                                    <?php foreach ($backup_list as $backup): ?>
                                    <tr>
                                        <td>
                                            <i class="bi bi-file-earmark-text"></i> 
                                            <?php echo htmlspecialchars($backup['filename']); ?>
                                        </td>
                                        <td><?php echo $backup['filesize']; ?></td>
                                        <td><?php echo $backup['modified']; ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="download.php?file=<?php echo urlencode($backup['filename']); ?>" 
                                                   class="btn btn-outline-primary">
                                                    <i class="bi bi-download"></i> Download
                                                </a>
                                                <button class="btn btn-outline-success" 
                                                        onclick="restoreFile('<?php echo $backup['filename']; ?>')">
                                                    <i class="bi bi-arrow-clockwise"></i> Restore
                                                </button>
                                                <button class="btn btn-outline-danger" 
                                                        onclick="deleteFile('<?php echo $backup['filename']; ?>')">
                                                    <i class="bi bi-trash"></i> Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">
                                            <i class="bi bi-folder-x display-4"></i>
                                            <h6 class="mt-2">Belum ada backup</h6>
                                            <small>Buat backup pertama Anda</small>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Backup Schedule -->
            <div class="card shadow mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Jadwal Backup Otomatis</h5>
                </div>
                <div class="card-body">
                    <form id="scheduleForm">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Frekuensi:</label>
                                <select class="form-select" id="frequency">
                                    <option value="daily">Harian</option>
                                    <option value="weekly">Mingguan</option>
                                    <option value="monthly">Bulanan</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Waktu:</label>
                                <input type="time" class="form-control" id="backup_time" value="02:00">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Maks Backup:</label>
                                <select class="form-select" id="max_backups">
                                    <option value="5">5 backup</option>
                                    <option value="10" selected>10 backup</option>
                                    <option value="20">20 backup</option>
                                    <option value="50">50 backup</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="enable_schedule" checked>
                            <label class="form-check-label" for="enable_schedule">
                                Aktifkan backup otomatis
                            </label>
                        </div>
                        
                        <button type="button" class="btn btn-primary" onclick="saveSchedule()">
                            <i class="bi bi-save"></i> Simpan Jadwal
                        </button>
                    </form>
                    
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="bi bi-info-circle"></i> 
                            Backup otomatis akan berjalan di server. Pastikan server Anda mendukung cron job.
                        </small>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- JavaScript -->
<script>
// Enable/disable restore button
document.getElementById('confirm_restore').addEventListener('change', function() {
    document.getElementById('restoreBtn').disabled = !this.checked;
});

// Backup form submission
document.getElementById('backupForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (confirm('Buat backup database sekarang?')) {
        showLoading('Membuat backup database...');
        this.submit();
    }
});

// Restore form submission
document.getElementById('restoreForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (confirm('PERINGATAN: Restore akan mengganti semua data yang ada. Lanjutkan?')) {
        showLoading('Melakukan restore database...');
        this.submit();
    }
});

// Fungsi restore file
function restoreFile(filename) {
    if (confirm(`Restore database dari file ${filename}? Semua data saat ini akan diganti.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="restore">
            <input type="hidden" name="filename" value="${filename}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Fungsi delete file
function deleteFile(filename) {
    if (confirm(`Hapus backup file ${filename}?`)) {
        fetch('delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ filename: filename })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('File berhasil dihapus');
                location.reload();
            } else {
                alert('Gagal menghapus file: ' + data.message);
            }
        });
    }
}

// Fungsi save schedule
function saveSchedule() {
    const schedule = {
        frequency: document.getElementById('frequency').value,
        time: document.getElementById('backup_time').value,
        max_backups: document.getElementById('max_backups').value,
        enabled: document.getElementById('enable_schedule').checked
    };
    
    showLoading('Menyimpan jadwal...');
    
    fetch('save_schedule.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(schedule)
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            alert('Jadwal backup berhasil disimpan');
        } else {
            alert('Gagal menyimpan jadwal: ' + data.message);
        }
    })
    .catch(error => {
        hideLoading();
        alert('Terjadi kesalahan: ' + error.message);
    });
}

// Helper functions
function showLoading(message) {
    const loading = document.createElement('div');
    loading.id = 'loading-overlay';
    loading.innerHTML = `
        <div class="loading-spinner">
            <div class="spinner-border text-primary"></div>
            <p class="mt-2">${message}</p>
        </div>
    `;
    document.body.appendChild(loading);
}

function hideLoading() {
    const loading = document.getElementById('loading-overlay');
    if (loading) loading.remove();
}

// Style untuk loading
const style = document.createElement('style');
style.textContent = `
#loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}
.loading-spinner {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    text-align: center;
}
`;
document.head.appendChild(style);
</script>

<?php include '../../includes/footer.php'; ?>