<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek akses - hanya admin & kader yang bisa akses
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    $_SESSION['error'] = "Akses ditolak! Hanya admin dan kader yang dapat mengakses.";
    header('Location: ../../dashboard.php');
    exit();
}

// Cek parameter id pemeriksaan
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID pemeriksaan tidak valid!";
    header('Location: ../lansia/index.php');
    exit();
}

$pemeriksaan_id = (int)$_GET['id'];

// Ambil data pemeriksaan beserta data lansia lengkap
$query_pemeriksaan = "SELECT pl.*, 
                             l.nama as nama_lansia, 
                             l.nik as nik_lansia, 
                             l.id as lansia_id,
                             l.tanggal_lahir as tgl_lahir_lansia,
                             l.jenis_kelamin as jk_lansia,
                             l.alamat as alamat_lansia,
                             l.status as status_lansia,
                             l.golongan_darah as gol_darah_lansia
                      FROM pemeriksaan_lansia pl
                      JOIN lansia l ON pl.lansia_id = l.id
                      WHERE pl.id = $pemeriksaan_id";
$result_pemeriksaan = mysqli_query($conn, $query_pemeriksaan);

if (mysqli_num_rows($result_pemeriksaan) == 0) {
    $_SESSION['error'] = "Data pemeriksaan tidak ditemukan!";
    header('Location: ../lansia/index.php');
    exit();
}

$pemeriksaan = mysqli_fetch_assoc($result_pemeriksaan);
$lansia_id = $pemeriksaan['lansia_id'];

// Hitung usia lansia saat pemeriksaan
$tgl_lahir = new DateTime($pemeriksaan['tgl_lahir_lansia']);
$tgl_pemeriksaan = new DateTime($pemeriksaan['tanggal']);
$usia_saat_periksa = $tgl_pemeriksaan->diff($tgl_lahir);

$page_title = "Detail Pemeriksaan Lansia";
$dashboard_page = true;
include '../../includes/header.php';
include '../../includes/navbar.php';

// Fungsi untuk interpretasi nilai medis
function interpretasiTekananDarah($value) {
    if (!$value || !strpos($value, '/')) return ['text' => '-', 'class' => 'secondary'];
    
    $parts = explode('/', $value);
    $sistol = (int)$parts[0];
    $diastol = (int)$parts[1];
    
    if ($sistol < 120 && $diastol < 80) {
        return ['text' => 'Normal', 'class' => 'success'];
    } elseif ($sistol >= 140 || $diastol >= 90) {
        return ['text' => 'Hipertensi', 'class' => 'danger'];
    } else {
        return ['text' => 'Pra-Hipertensi', 'class' => 'warning'];
    }
}

function interpretasiGulaDarah($value) {
    if ($value === null) return ['text' => '-', 'class' => 'secondary'];
    
    if ($value < 70) {
        return ['text' => 'Hipoglikemia', 'class' => 'danger'];
    } elseif ($value >= 70 && $value <= 100) {
        return ['text' => 'Normal', 'class' => 'success'];
    } elseif ($value > 100 && $value < 126) {
        return ['text' => 'Pra-Diabetes', 'class' => 'warning'];
    } else {
        return ['text' => 'Diabetes', 'class' => 'danger'];
    }
}

function interpretasiKolesterol($value) {
    if ($value === null) return ['text' => '-', 'class' => 'secondary'];
    
    if ($value < 200) {
        return ['text' => 'Normal', 'class' => 'success'];
    } elseif ($value >= 200 && $value < 240) {
        return ['text' => 'Batas Tinggi', 'class' => 'warning'];
    } else {
        return ['text' => 'Tinggi', 'class' => 'danger'];
    }
}

function hitungIMT($berat_badan) {
    if ($berat_badan === null) return null;
    
    // Asumsi tinggi badan rata-rata lansia Indonesia: 155cm
    $tinggi = 1.55; // meter
    return $berat_badan / ($tinggi * $tinggi);
}

function interpretasiIMT($imt) {
    if ($imt === null) return ['text' => '-', 'class' => 'secondary'];
    
    if ($imt < 18.5) {
        return ['text' => 'Kurus', 'class' => 'warning'];
    } elseif ($imt >= 18.5 && $imt < 25) {
        return ['text' => 'Normal', 'class' => 'success'];
    } elseif ($imt >= 25 && $imt < 30) {
        return ['text' => 'Gemuk', 'class' => 'warning'];
    } else {
        return ['text' => 'Obesitas', 'class' => 'danger'];
    }
}

// Interpretasi nilai
$interpretasi_td = interpretasiTekananDarah($pemeriksaan['tekanan_darah']);
$interpretasi_gd = interpretasiGulaDarah($pemeriksaan['gula_darah']);
$interpretasi_kol = interpretasiKolesterol($pemeriksaan['kolesterol']);
$imt = hitungIMT($pemeriksaan['berat_badan']);
$interpretasi_imt = interpretasiIMT($imt);
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../../dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="../lansia/index.php">Data Lansia</a></li>
                    <li class="breadcrumb-item"><a href="../lansia/detail.php?id=<?php echo $lansia_id; ?>">Detail Lansia</a></li>
                    <li class="breadcrumb-item active">Detail Pemeriksaan</li>
                </ol>
            </nav>
            
            <!-- Header dengan Tombol Aksi -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-clipboard2-data"></i> Detail Pemeriksaan Kesehatan</h2>
                <div class="btn-group">
                    <a href="../lansia/detail.php?id=<?php echo $lansia_id; ?>" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                    <a href="pemeriksaan_edit.php?id=<?php echo $pemeriksaan_id; ?>" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                    <button class="btn btn-success" onclick="printDetail()">
                        <i class="bi bi-printer"></i> Cetak
                    </button>
                </div>
            </div>
            
            <!-- Notifikasi -->
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Kolom Kiri: Info Lansia -->
                <div class="col-md-4">
                    <!-- Card Info Lansia -->
                    <div class="card card-posyandu mb-4">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="bi bi-person"></i> Data Lansia</h6>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <div class="avatar-lg bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                     style="width: 80px; height: 80px; font-size: 2rem;">
                                    <?php echo strtoupper(substr($pemeriksaan['nama_lansia'], 0, 1)); ?>
                                </div>
                                <h5 class="mt-2 mb-1"><?php echo $pemeriksaan['nama_lansia']; ?></h5>
                                <p class="text-muted mb-0">NIK: <?php echo $pemeriksaan['nik_lansia']; ?></p>
                            </div>
                            
                            <table class="table table-sm">
                                <tr>
                                    <td width="120"><small>Usia Saat Periksa</small></td>
                                    <td><strong><?php echo $usia_saat_periksa->y; ?> tahun</strong></td>
                                </tr>
                                <tr>
                                    <td><small>Jenis Kelamin</small></td>
                                    <td>
                                        <?php echo ($pemeriksaan['jk_lansia'] == 'L') ? 'Laki-laki' : 'Perempuan'; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><small>Status</small></td>
                                    <td>
                                        <?php
                                        $status_class = [
                                            'Sehat' => 'success',
                                            'Rentan' => 'warning',
                                            'Sakit' => 'danger'
                                        ];
                                        $class = $status_class[$pemeriksaan['status_lansia']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $class; ?>">
                                            <?php echo $pemeriksaan['status_lansia']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><small>Gol. Darah</small></td>
                                    <td><?php echo $pemeriksaan['gol_darah_lansia'] ?: '-'; ?></td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <small>Alamat:</small><br>
                                        <?php echo nl2br($pemeriksaan['alamat_lansia']); ?>
                                    </td>
                                </tr>
                            </table>
                            
                            <div class="text-center mt-3">
                                <a href="../lansia/detail.php?id=<?php echo $lansia_id; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-person-lines-fill"></i> Lihat Profil Lengkap
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Metadata -->
                    <div class="card card-posyandu">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Informasi Pemeriksaan</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <tr>
                                    <td><small>ID Pemeriksaan</small></td>
                                    <td><strong><?php echo $pemeriksaan['id']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td><small>Tanggal Dibuat</small></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($pemeriksaan['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><small>Diperbarui</small></td>
                                    <td>
                                        <?php 
                                        echo isset($pemeriksaan['updated_at']) && $pemeriksaan['updated_at'] != $pemeriksaan['created_at'] 
                                            ? date('d/m/Y H:i', strtotime($pemeriksaan['updated_at'])) 
                                            : '-';
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><small>Pemeriksa</small></td>
                                    <td><strong><?php echo $pemeriksaan['pemeriksa']; ?></strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Kolom Kanan: Detail Pemeriksaan -->
                <div class="col-md-8">
                    <!-- Card Utama Pemeriksaan -->
                    <div class="card card-posyandu mb-4">
                        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <i class="bi bi-calendar-check"></i> 
                                Pemeriksaan Tanggal: <?php echo date('d F Y', strtotime($pemeriksaan['tanggal'])); ?>
                            </h6>
                            <span class="badge bg-light text-dark">
                                <i class="bi bi-clock"></i> 
                                <?php echo date('H:i', strtotime($pemeriksaan['created_at'])); ?>
                            </span>
                        </div>
                        
                        <div class="card-body">
                            <!-- Statistik Vital -->
                            <div class="row mb-4">
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="card text-center border-0 shadow-sm">
                                        <div class="card-body py-3">
                                            <div class="text-primary mb-1">
                                                <i class="bi bi-heart-pulse fs-1"></i>
                                            </div>
                                            <h4 class="mb-1">
                                                <?php echo $pemeriksaan['tekanan_darah'] ?: '-'; ?>
                                            </h4>
                                            <small class="text-muted">Tekanan Darah</small>
                                            <div class="mt-1">
                                                <span class="badge bg-<?php echo $interpretasi_td['class']; ?>">
                                                    <?php echo $interpretasi_td['text']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="card text-center border-0 shadow-sm">
                                        <div class="card-body py-3">
                                            <div class="text-success mb-1">
                                                <i class="bi bi-droplet fs-1"></i>
                                            </div>
                                            <h4 class="mb-1">
                                                <?php echo $pemeriksaan['gula_darah'] !== null ? $pemeriksaan['gula_darah'] . ' mg/dL' : '-'; ?>
                                            </h4>
                                            <small class="text-muted">Gula Darah</small>
                                            <div class="mt-1">
                                                <span class="badge bg-<?php echo $interpretasi_gd['class']; ?>">
                                                    <?php echo $interpretasi_gd['text']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="card text-center border-0 shadow-sm">
                                        <div class="card-body py-3">
                                            <div class="text-warning mb-1">
                                                <i class="bi bi-heart fs-1"></i>
                                            </div>
                                            <h4 class="mb-1">
                                                <?php echo $pemeriksaan['kolesterol'] !== null ? $pemeriksaan['kolesterol'] . ' mg/dL' : '-'; ?>
                                            </h4>
                                            <small class="text-muted">Kolesterol</small>
                                            <div class="mt-1">
                                                <span class="badge bg-<?php echo $interpretasi_kol['class']; ?>">
                                                    <?php echo $interpretasi_kol['text']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="card text-center border-0 shadow-sm">
                                        <div class="card-body py-3">
                                            <div class="text-danger mb-1">
                                                <i class="bi bi-speedometer2 fs-1"></i>
                                            </div>
                                            <h4 class="mb-1">
                                                <?php echo $pemeriksaan['berat_badan'] !== null ? $pemeriksaan['berat_badan'] . ' kg' : '-'; ?>
                                            </h4>
                                            <small class="text-muted">Berat Badan</small>
                                            <div class="mt-1">
                                                <?php if ($imt): ?>
                                                <span class="badge bg-<?php echo $interpretasi_imt['class']; ?>">
                                                    <?php echo $interpretasi_imt['text']; ?> (IMT: <?php echo number_format($imt, 1); ?>)
                                                </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Detail Lengkap -->
                            <div class="row">
                                <div class="col-md-6">
                                    <h6><i class="bi bi-chat-left-text"></i> Keluhan</h6>
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <?php if (!empty($pemeriksaan['keluhan'])): ?>
                                                <?php echo nl2br(htmlspecialchars($pemeriksaan['keluhan'])); ?>
                                            <?php else: ?>
                                                <p class="text-muted fst-italic">Tidak ada keluhan yang dicatat</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6><i class="bi bi-clipboard-check"></i> Tindakan & Rekomendasi</h6>
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <?php if (!empty($pemeriksaan['tindakan'])): ?>
                                                <?php echo nl2br(htmlspecialchars($pemeriksaan['tindakan'])); ?>
                                            <?php else: ?>
                                                <p class="text-muted fst-italic">Tidak ada tindakan yang dicatat</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Catatan Tambahan -->
                            <?php if (!empty($pemeriksaan['keluhan']) || !empty($pemeriksaan['tindakan'])): ?>
                            <div class="mt-4">
                                <h6><i class="bi bi-card-text"></i> Ringkasan Pemeriksaan</h6>
                                <div class="card">
                                    <div class="card-body">
                                        <p class="mb-0">
                                            Pada tanggal <strong><?php echo date('d F Y', strtotime($pemeriksaan['tanggal'])); ?></strong>, 
                                            <?php echo $pemeriksaan['nama_lansia']; ?> melakukan pemeriksaan kesehatan dengan hasil 
                                            tekanan darah <strong><?php echo $pemeriksaan['tekanan_darah'] ?: 'tidak tercatat'; ?></strong>,
                                            gula darah <strong><?php echo $pemeriksaan['gula_darah'] !== null ? $pemeriksaan['gula_darah'] . ' mg/dL' : 'tidak tercatat'; ?></strong>,
                                            dan kolesterol <strong><?php echo $pemeriksaan['kolesterol'] !== null ? $pemeriksaan['kolesterol'] . ' mg/dL' : 'tidak tercatat'; ?></strong>.
                                            <?php if (!empty($pemeriksaan['tindakan'])): ?>
                                                Direkomendasikan untuk: <?php echo htmlspecialchars($pemeriksaan['tindakan']); ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Grafik Interpretasi -->
                    <div class="card card-posyandu">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-bar-chart"></i> Interpretasi Hasil Pemeriksaan</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Parameter</th>
                                            <th>Nilai</th>
                                            <th>Status</th>
                                            <th>Interpretasi</th>
                                            <th>Rekomendasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Tekanan Darah</td>
                                            <td><?php echo $pemeriksaan['tekanan_darah'] ?: '-'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $interpretasi_td['class']; ?>">
                                                    <?php echo $interpretasi_td['text']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_td['class'] == 'danger'): ?>
                                                    Perlu pemantauan ketat dan konsultasi dokter
                                                <?php elseif ($interpretasi_td['class'] == 'warning'): ?>
                                                    Perubahan gaya hidup dianjurkan
                                                <?php else: ?>
                                                    Dalam batas normal
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_td['class'] != 'success'): ?>
                                                    Kurangi garam, olahraga teratur
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Gula Darah</td>
                                            <td><?php echo $pemeriksaan['gula_darah'] !== null ? $pemeriksaan['gula_darah'] . ' mg/dL' : '-'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $interpretasi_gd['class']; ?>">
                                                    <?php echo $interpretasi_gd['text']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_gd['class'] == 'danger'): ?>
                                                    Perlu pemeriksaan lebih lanjut
                                                <?php elseif ($interpretasi_gd['class'] == 'warning'): ?>
                                                    Batasi konsumsi gula dan karbohidrat
                                                <?php else: ?>
                                                    Kadar gula darah normal
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_gd['class'] != 'success'): ?>
                                                    Pola makan teratur, hindari gula berlebih
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Kolesterol</td>
                                            <td><?php echo $pemeriksaan['kolesterol'] !== null ? $pemeriksaan['kolesterol'] . ' mg/dL' : '-'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $interpretasi_kol['class']; ?>">
                                                    <?php echo $interpretasi_kol['text']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_kol['class'] == 'danger'): ?>
                                                    Risiko penyakit jantung meningkat
                                                <?php elseif ($interpretasi_kol['class'] == 'warning'): ?>
                                                    Perlu perhatian lebih
                                                <?php else: ?>
                                                    Kadar kolesterol normal
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_kol['class'] != 'success'): ?>
                                                    Kurangi makanan berlemak, perbanyak serat
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Berat Badan (IMT)</td>
                                            <td>
                                                <?php echo $pemeriksaan['berat_badan'] !== null ? $pemeriksaan['berat_badan'] . ' kg' : '-'; ?>
                                                <?php if ($imt): ?>(IMT: <?php echo number_format($imt, 1); ?>)<?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_imt['class'] != 'secondary'): ?>
                                                <span class="badge bg-<?php echo $interpretasi_imt['class']; ?>">
                                                    <?php echo $interpretasi_imt['text']; ?>
                                                </span>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_imt['class'] == 'danger'): ?>
                                                    Risiko penyakit metabolik meningkat
                                                <?php elseif ($interpretasi_imt['class'] == 'warning'): ?>
                                                    Perlu penyesuaian pola makan
                                                <?php elseif ($interpretasi_imt['class'] == 'success'): ?>
                                                    Berat badan ideal
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($interpretasi_imt['class'] == 'danger'): ?>
                                                    Program penurunan berat badan
                                                <?php elseif ($interpretasi_imt['class'] == 'warning'): ?>
                                                    Diet seimbang dan olahraga
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript untuk Print dan Aksi -->
<script>
function printDetail() {
    // Simpan konten asli
    const originalContent = document.body.innerHTML;
    
    // Ambil konten yang akan dicetak
    const printContent = document.querySelector('.container-fluid').innerHTML;
    
    // Atur halaman untuk print
    document.body.innerHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Detail Pemeriksaan - <?php echo $pemeriksaan['nama_lansia']; ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
            <style>
                @media print {
                    .no-print { display: none; }
                    body { font-size: 12pt; }
                    .card { border: 1px solid #000; margin-bottom: 10px; }
                    .badge { border: 1px solid #000; color: #000; background: none !important; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { border: 1px solid #000; padding: 5px; }
                }
                .header-print {
                    text-align: center;
                    margin-bottom: 20px;
                    border-bottom: 2px solid #000;
                    padding-bottom: 10px;
                }
            </style>
        </head>
        <body>
            <div class="container mt-3">
                <div class="header-print">
                    <h4>POSYANDU MELATI</h4>
                    <h5>Detail Pemeriksaan Lansia</h5>
                    <p>Tanggal cetak: <?php echo date('d/m/Y H:i'); ?></p>
                </div>
                ${printContent}
                <div class="mt-4 text-center no-print">
                    <button onclick="window.close()" class="btn btn-secondary">Tutup</button>
                    <button onclick="window.print()" class="btn btn-primary">Cetak</button>
                </div>
            </div>
        </body>
        </html>
    `;
    
    // Tunggu sebentar lalu print
    setTimeout(() => {
        window.print();
        // Kembalikan konten asli
        document.body.innerHTML = originalContent;
    }, 500);
}

// Auto-hide alerts
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<!-- CSS Tambahan -->
<style>
.avatar-lg {
    font-weight: bold;
}
.card-posyandu .card-header h6 {
    font-weight: 600;
}
.badge {
    font-size: 0.75em;
}
.table th {
    background-color: #f8f9fa;
    font-weight: 600;
}
</style>

<?php include '../../includes/footer.php'; ?>