<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Cek role admin/kader
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    header('Location: ../../login.php');
    exit();
}

$page_title = "Export Data";
include '../../includes/header.php';
include '../../includes/navbar.php';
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
                    <i class="bi bi-file-earmark-excel"></i> Export Data
                </h1>
            </div>
            
            <!-- Alert Info -->
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Pilih jenis data yang ingin diexport. Data akan didownload dalam format Excel (.xlsx)
            </div>
            
            <!-- Export Options -->
            <div class="row">
                <!-- Export Data Balita -->
                <div class="col-xl-4 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-people"></i> Data Balita</h5>
                        </div>
                        <div class="card-body">
                            <p>Export data lengkap balita termasuk informasi orangtua dan kontak.</p>
                            <div class="mb-3">
                                <label class="form-label">Filter Tanggal Lahir:</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="date" class="form-control form-control-sm" id="balita_start">
                                    </div>
                                    <div class="col-6">
                                        <input type="date" class="form-control form-control-sm" id="balita_end">
                                    </div>
                                </div>
                            </div>
                            <button class="btn btn-primary w-100" onclick="exportBalita()">
                                <i class="bi bi-download"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Export Data Lansia -->
                <div class="col-xl-4 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bi bi-person-badge"></i> Data Lansia</h5>
                        </div>
                        <div class="card-body">
                            <p>Export data lansia lengkap dengan riwayat penyakit dan pemeriksaan.</p>
                            <div class="mb-3">
                                <label class="form-label">Filter Status:</label>
                                <select class="form-select form-select-sm" id="lansia_status">
                                    <option value="all">Semua Status</option>
                                    <option value="Sehat">Sehat</option>
                                    <option value="Rentan">Rentan</option>
                                    <option value="Sakit">Sakit</option>
                                </select>
                            </div>
                            <button class="btn btn-warning w-100" onclick="exportLansia()">
                                <i class="bi bi-download"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Export Data Kader -->
                <div class="col-xl-4 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-person-check"></i> Data Kader</h5>
                        </div>
                        <div class="card-body">
                            <p>Export data kader aktif termasuk jabatan dan kontak.</p>
                            <div class="mb-3">
                                <label class="form-label">Filter Status:</label>
                                <select class="form-select form-select-sm" id="kader_status">
                                    <option value="all">Semua Status</option>
                                    <option value="Aktif">Aktif</option>
                                    <option value="Non-Aktif">Non-Aktif</option>
                                </select>
                            </div>
                            <button class="btn btn-info w-100" onclick="exportKader()">
                                <i class="bi bi-download"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Export Data Penimbangan -->
                <div class="col-xl-4 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-clipboard-data"></i> Data Penimbangan</h5>
                        </div>
                        <div class="card-body">
                            <p>Export data penimbangan dengan perhitungan IMT dan status gizi.</p>
                            <div class="mb-3">
                                <label class="form-label">Filter Bulan:</label>
                                <input type="month" class="form-control form-control-sm" id="penimbangan_month" 
                                       value="<?php echo date('Y-m'); ?>">
                            </div>
                            <button class="btn btn-success w-100" onclick="exportPenimbangan()">
                                <i class="bi bi-download"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Export Data Imunisasi -->
                <div class="col-xl-4 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-heart-pulse"></i> Data Imunisasi</h5>
                        </div>
                        <div class="card-body">
                            <p>Export data imunisasi dengan jenis vaksin dan dosis.</p>
                            <div class="mb-3">
                                <label class="form-label">Filter Bulan:</label>
                                <input type="month" class="form-control form-control-sm" id="imunisasi_month"
                                       value="<?php echo date('Y-m'); ?>">
                            </div>
                            <button class="btn btn-info w-100" onclick="exportImunisasi()">
                                <i class="bi bi-download"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Export Data Pemeriksaan Lansia -->
                <div class="col-xl-4 col-lg-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0"><i class="bi bi-clipboard-pulse"></i> Pemeriksaan Lansia</h5>
                        </div>
                        <div class="card-body">
                            <p>Export data pemeriksaan kesehatan lansia.</p>
                            <div class="mb-3">
                                <label class="form-label">Filter Tanggal:</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="date" class="form-control form-control-sm" id="pemeriksaan_start">
                                    </div>
                                    <div class="col-6">
                                        <input type="date" class="form-control form-control-sm" id="pemeriksaan_end">
                                    </div>
                                </div>
                            </div>
                            <button class="btn btn-danger w-100" onclick="exportPemeriksaan()">
                                <i class="bi bi-download"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Export Laporan Bulanan -->
                <div class="col-xl-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-file-text"></i> Laporan Bulanan</h5>
                        </div>
                        <div class="card-body">
                            <p>Export laporan bulanan lengkap dalam satu file Excel.</p>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Bulan:</label>
                                    <input type="month" class="form-control" id="laporan_month" 
                                           value="<?php echo date('Y-m'); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Jenis Laporan:</label>
                                    <select class="form-select" id="laporan_type">
                                        <option value="ringkas">Ringkas</option>
                                        <option value="lengkap">Lengkap</option>
                                        <option value="statistik">Statistik</option>
                                    </select>
                                </div>
                            </div>
                            <button class="btn btn-primary w-100" onclick="exportLaporan()">
                                <i class="bi bi-download"></i> Export Laporan Bulanan
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Export Semua Data -->
                <div class="col-xl-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="bi bi-database"></i> Export Semua Data</h5>
                        </div>
                        <div class="card-body">
                            <p>Export semua data dalam satu file Excel dengan multiple sheets.</p>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i> File mungkin besar. Pastikan koneksi internet stabil.
                            </div>
                            <button class="btn btn-dark w-100" onclick="exportAll()">
                                <i class="bi bi-download"></i> Export Semua Data
                            </button>
                            <div class="mt-3">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle"></i> Akan membuat file dengan sheets: Balita, Lansia, Kader, Penimbangan, Imunisasi, Pemeriksaan
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Riwayat Export -->
            <div class="card shadow mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Riwayat Export</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis Data</th>
                                    <th>Filter</th>
                                    <th>User</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = "SELECT * FROM export_log ORDER BY created_at DESC LIMIT 10";
                                $result = mysqli_query($conn, $query);
                                
                                if (!$result) {
                                    // Jika tabel export_log belum ada, buat tabelnya
                                    $create_table = "CREATE TABLE IF NOT EXISTS export_log (
                                        id INT AUTO_INCREMENT PRIMARY KEY,
                                        jenis_data VARCHAR(50),
                                        filter_params TEXT,
                                        user_id INT,
                                        filename VARCHAR(255),
                                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                                    )";
                                    mysqli_query($conn, $create_table);
                                } else {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        echo '<tr>';
                                        echo '<td>' . date('d/m/Y H:i', strtotime($row['created_at'])) . '</td>';
                                        echo '<td>' . htmlspecialchars($row['jenis_data']) . '</td>';
                                        echo '<td><small>' . htmlspecialchars(substr($row['filter_params'], 0, 30)) . '...</small></td>';
                                        echo '<td>' . $row['user_id'] . '</td>';
                                        echo '<td><span class="badge bg-success">Success</span></td>';
                                        echo '</tr>';
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- JavaScript untuk Export -->
<script>
// Load SheetJS
const script = document.createElement('script');
script.src = 'https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js';
document.head.appendChild(script);

// Fungsi export balita
function exportBalita() {
    const start = document.getElementById('balita_start').value;
    const end = document.getElementById('balita_end').value;
    
    showLoading('Mengexport data balita...');
    
    fetch('export_balita.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ start_date: start, end_date: end })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            downloadExcel(data.data, `Data_Balita_${getCurrentDate()}.xlsx`);
            showSuccess('Data balita berhasil diexport!');
        } else {
            showError(data.message || 'Gagal mengexport data');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Fungsi export lansia
function exportLansia() {
    const status = document.getElementById('lansia_status').value;
    
    showLoading('Mengexport data lansia...');
    
    fetch('export_lansia.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ status: status })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            downloadExcel(data.data, `Data_Lansia_${getCurrentDate()}.xlsx`);
            showSuccess('Data lansia berhasil diexport!');
        } else {
            showError(data.message || 'Gagal mengexport data');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Fungsi export kader
function exportKader() {
    const status = document.getElementById('kader_status').value;
    
    showLoading('Mengexport data kader...');
    
    fetch('export_kader.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ status: status })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            downloadExcel(data.data, `Data_Kader_${getCurrentDate()}.xlsx`);
            showSuccess('Data kader berhasil diexport!');
        } else {
            showError(data.message || 'Gagal mengexport data');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Fungsi export penimbangan
function exportPenimbangan() {
    const month = document.getElementById('penimbangan_month').value;
    
    showLoading('Mengexport data penimbangan...');
    
    fetch('export_penimbangan.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ month: month })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            downloadExcel(data.data, `Data_Penimbangan_${month}.xlsx`);
            showSuccess('Data penimbangan berhasil diexport!');
        } else {
            showError(data.message || 'Gagal mengexport data');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Fungsi export imunisasi
function exportImunisasi() {
    const month = document.getElementById('imunisasi_month').value;
    
    showLoading('Mengexport data imunisasi...');
    
    fetch('export_imunisasi.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ month: month })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            downloadExcel(data.data, `Data_Imunisasi_${month}.xlsx`);
            showSuccess('Data imunisasi berhasil diexport!');
        } else {
            showError(data.message || 'Gagal mengexport data');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Fungsi export pemeriksaan
function exportPemeriksaan() {
    const start = document.getElementById('pemeriksaan_start').value;
    const end = document.getElementById('pemeriksaan_end').value;
    
    showLoading('Mengexport data pemeriksaan...');
    
    fetch('export_pemeriksaan.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ start_date: start, end_date: end })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            downloadExcel(data.data, `Data_Pemeriksaan_${getCurrentDate()}.xlsx`);
            showSuccess('Data pemeriksaan berhasil diexport!');
        } else {
            showError(data.message || 'Gagal mengexport data');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Fungsi export laporan
function exportLaporan() {
    const month = document.getElementById('laporan_month').value;
    const type = document.getElementById('laporan_type').value;
    
    showLoading('Membuat laporan bulanan...');
    
    fetch('export_laporan.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ month: month, type: type })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            downloadExcel(data.data, `Laporan_Bulanan_${month}.xlsx`);
            showSuccess('Laporan bulanan berhasil dibuat!');
        } else {
            showError(data.message || 'Gagal membuat laporan');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Fungsi export semua data
function exportAll() {
    if (!confirm('Export semua data mungkin memakan waktu lama. Lanjutkan?')) {
        return;
    }
    
    showLoading('Mengexport semua data...');
    
    fetch('export_all.php')
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            // Untuk multiple sheets
            const wb = XLSX.utils.book_new();
            
            Object.keys(data.data).forEach(sheetName => {
                const ws = XLSX.utils.aoa_to_sheet(data.data[sheetName]);
                XLSX.utils.book_append_sheet(wb, ws, sheetName);
            });
            
            XLSX.writeFile(wb, `Semua_Data_Posyandu_${getCurrentDate()}.xlsx`);
            showSuccess('Semua data berhasil diexport!');
        } else {
            showError(data.message || 'Gagal mengexport semua data');
        }
    })
    .catch(error => {
        hideLoading();
        showError('Terjadi kesalahan: ' + error.message);
    });
}

// Helper functions
function downloadExcel(data, filename) {
    const ws = XLSX.utils.aoa_to_sheet(data);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Data");
    XLSX.writeFile(wb, filename);
}

function getCurrentDate() {
    const now = new Date();
    return now.toISOString().split('T')[0];
}

function showLoading(message) {
    // Implement loading spinner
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

function showSuccess(message) {
    const alert = document.createElement('div');
    alert.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 end-0 m-3';
    alert.style.zIndex = '9999';
    alert.innerHTML = `
        <i class="bi bi-check-circle"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alert);
    setTimeout(() => alert.remove(), 5000);
}

function showError(message) {
    const alert = document.createElement('div');
    alert.className = 'alert alert-danger alert-dismissible fade show position-fixed top-0 end-0 m-3';
    alert.style.zIndex = '9999';
    alert.innerHTML = `
        <i class="bi bi-exclamation-triangle"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alert);
    setTimeout(() => alert.remove(), 5000);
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