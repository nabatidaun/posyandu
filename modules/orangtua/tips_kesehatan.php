<?php
// modules/orangtua/tips_kesehatan.php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'orangtua') {
    header('Location: ../../dashboard_router.php');
    exit();
}

$page_title = "Tips Kesehatan";
include '../../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tips Kesehatan Anak - Posyandu Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #28a745;
            --secondary: #20c997;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        
        body {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            font-family: 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 15px 35px rgba(40, 167, 69, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        
        .tip-card {
            background: white;
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }
        
        .tip-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }
        
        .tip-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 20px;
        }
        
        .tip-icon.nutrisi { background: linear-gradient(135deg, #10b981, #34d399); }
        .tip-icon.imunisasi { background: linear-gradient(135deg, #ef4444, #f87171); }
        .tip-icon.stimulasi { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .tip-icon.kebersihan { background: linear-gradient(135deg, #3b82f6, #60a5fa); }
        .tip-icon.istirahat { background: linear-gradient(135deg, #8b5cf6, #a78bfa); }
        .tip-icon.psikologis { background: linear-gradient(135deg, #ec4899, #f472b6); }
        
        .category-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .accordion-custom {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .accordion-custom .accordion-item {
            border: none;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .accordion-custom .accordion-button {
            background: white;
            color: #1f2937;
            font-weight: 600;
            padding: 20px;
            border: none;
        }
        
        .accordion-custom .accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .accordion-custom .accordion-button::after {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%2328a745'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e");
        }
        
        .accordion-custom .accordion-button:not(.collapsed)::after {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='white'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e");
        }
        
        .search-box {
            background: white;
            border-radius: 50px;
            padding: 10px 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .search-box:focus-within {
            border-color: var(--primary);
            box-shadow: 0 5px 20px rgba(40, 167, 69, 0.2);
        }
        
        .nutrition-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .nutrition-table thead {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-5 fw-bold mb-3">
                        <i class="bi bi-lightbulb me-3"></i> Tips Kesehatan Anak
                    </h1>
                    <p class="lead mb-4 opacity-90">
                        Informasi penting untuk menjaga kesehatan dan mendukung tumbuh kembang anak optimal.
                        Pelajari tips nutrisi, imunisasi, stimulasi, dan perawatan sehari-hari.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#nutrisi" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-egg-fried me-1"></i> Nutrisi
                        </a>
                        <a href="#imunisasi" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-heart-pulse me-1"></i> Imunisasi
                        </a>
                        <a href="#stimulasi" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-activity me-1"></i> Stimulasi
                        </a>
                        <a href="#kebersihan" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-shield-check me-1"></i> Kebersihan
                        </a>
                        <a href="../../dashboard_orangtua.php" class="btn btn-light btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-center d-none d-lg-block">
                    <i class="bi bi-heart-pulse display-1 opacity-25"></i>
                </div>
            </div>
        </div>
        
        <!-- Search & Filter -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="search-box mb-3">
                    <div class="input-group border-0">
                        <span class="input-group-text bg-transparent border-0">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-0" id="searchTips" placeholder="Cari tips kesehatan...">
                        <button class="btn btn-success rounded-pill px-4" type="button">
                            <i class="bi bi-search me-1"></i> Cari
                        </button>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <select class="form-select rounded-pill shadow-sm" id="categoryFilter">
                    <option value="all">Semua Kategori</option>
                    <option value="nutrisi">Nutrisi & Makanan</option>
                    <option value="imunisasi">Imunisasi & Vaksin</option>
                    <option value="stimulasi">Stimulasi & Bermain</option>
                    <option value="kebersihan">Kebersihan & Perawatan</option>
                    <option value="tidur">Tidur & Istirahat</option>
                    <option value="psikologis">Psikologis & Emosional</option>
                </select>
            </div>
        </div>
        
        <!-- Tips Cards -->
        <div class="row mb-5" id="tipsContainer">
            <!-- Tips 1: Nutrisi -->
            <div class="col-lg-4 col-md-6 mb-4" data-category="nutrisi">
                <div class="tip-card" id="nutrisi">
                    <div class="category-badge bg-success">NUTRISI</div>
                    <div class="card-body p-4">
                        <div class="tip-icon nutrisi text-white">
                            <i class="bi bi-egg-fried"></i>
                        </div>
                        <h4 class="card-title text-center mb-3">Nutrisi Seimbang</h4>
                        <p class="card-text text-muted text-center mb-4">
                            Penuhi kebutuhan gizi anak dengan makanan bergizi seimbang sesuai usia.
                        </p>
                        <div class="accordion accordion-flush" id="accordionNutrisi">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#nutrisiDetail">
                                        Baca Selengkapnya
                                    </button>
                                </h2>
                                <div id="nutrisiDetail" class="accordion-collapse collapse" data-bs-parent="#accordionNutrisi">
                                    <div class="accordion-body">
                                        <ul class="mb-0">
                                            <li>ASI eksklusif 6 bulan pertama</li>
                                            <li>MPASI setelah 6 bulan dengan tekstur bertahap</li>
                                            <li>Perbanyak sayur dan buah-buahan</li>
                                            <li>Batasi gula, garam, dan makanan olahan</li>
                                            <li>Berikan protein hewani dan nabati</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tips 2: Imunisasi -->
            <div class="col-lg-4 col-md-6 mb-4" data-category="imunisasi">
                <div class="tip-card" id="imunisasi">
                    <div class="category-badge bg-danger">IMUNISASI</div>
                    <div class="card-body p-4">
                        <div class="tip-icon imunisasi text-white">
                            <i class="bi bi-heart-pulse"></i>
                        </div>
                        <h4 class="card-title text-center mb-3">Imunisasi Lengkap</h4>
                        <p class="card-text text-muted text-center mb-4">
                            Lindungi anak dari penyakit berbahaya dengan imunisasi sesuai jadwal.
                        </p>
                        <div class="accordion accordion-flush" id="accordionImunisasi">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#imunisasiDetail">
                                        Baca Selengkapnya
                                    </button>
                                </h2>
                                <div id="imunisasiDetail" class="accordion-collapse collapse" data-bs-parent="#accordionImunisasi">
                                    <div class="accordion-body">
                                        <ul class="mb-0">
                                            <li>Ikuti jadwal imunisasi dari Kemenkes</li>
                                            <li>Jangan tunda imunisasi tanpa alasan medis</li>
                                            <li>Pantau efek samping ringan (demam, bengkak)</li>
                                            <li>Simpan buku KIA sebagai catatan</li>
                                            <li>Konsultasi jika ada kondisi khusus</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tips 3: Stimulasi -->
            <div class="col-lg-4 col-md-6 mb-4" data-category="stimulasi">
                <div class="tip-card" id="stimulasi">
                    <div class="category-badge bg-warning text-dark">STIMULASI</div>
                    <div class="card-body p-4">
                        <div class="tip-icon stimulasi text-white">
                            <i class="bi bi-activity"></i>
                        </div>
                        <h4 class="card-title text-center mb-3">Stimulasi Tumbuh Kembang</h4>
                        <p class="card-text text-muted text-center mb-4">
                            Dukung perkembangan anak dengan stimulasi yang tepat sesuai usia.
                        </p>
                        <div class="accordion accordion-flush" id="accordionStimulasi">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#stimulasiDetail">
                                        Baca Selengkapnya
                                    </button>
                                </h2>
                                <div id="stimulasiDetail" class="accordion-collapse collapse" data-bs-parent="#accordionStimulasi">
                                    <div class="accordion-body">
                                        <ul class="mb-0">
                                            <li>Bermain sambil belajar</li>
                                            <li>Bacakan buku cerita setiap hari</li>
                                            <li>Ajarkan interaksi sosial</li>
                                            <li>Latih motorik halus dan kasar</li>
                                            <li>Berikan pujian dan dukungan</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tips 4: Kebersihan -->
            <div class="col-lg-4 col-md-6 mb-4" data-category="kebersihan">
                <div class="tip-card" id="kebersihan">
                    <div class="category-badge bg-info">KEBERSIHAN</div>
                    <div class="card-body p-4">
                        <div class="tip-icon kebersihan text-white">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h4 class="card-title text-center mb-3">Kebersihan Diri & Lingkungan</h4>
                        <p class="card-text text-muted text-center mb-4">
                            Jaga kebersihan untuk mencegah penyebaran penyakit dan infeksi.
                        </p>
                        <div class="accordion accordion-flush" id="accordionKebersihan">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#kebersihanDetail">
                                        Baca Selengkapnya
                                    </button>
                                </h2>
                                <div id="kebersihanDetail" class="accordion-collapse collapse" data-bs-parent="#accordionKebersihan">
                                    <div class="accordion-body">
                                        <ul class="mb-0">
                                            <li>Cuci tangan sebelum makan & setelah BAB</li>
                                            <li>Mandikan anak 2x sehari</li>
                                            <li>Ganti popok secara teratur</li>
                                            <li>Bersihkan mainan secara berkala</li>
                                            <li>Jaga kebersihan lingkungan rumah</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tips 5: Istirahat -->
            <div class="col-lg-4 col-md-6 mb-4" data-category="tidur">
                <div class="tip-card">
                    <div class="category-badge" style="background: #8b5cf6;">ISTIRAHAT</div>
                    <div class="card-body p-4">
                        <div class="tip-icon istirahat text-white">
                            <i class="bi bi-moon-stars"></i>
                        </div>
                        <h4 class="card-title text-center mb-3">Tidur & Istirahat Cukup</h4>
                        <p class="card-text text-muted text-center mb-4">
                            Pastikan anak mendapatkan tidur yang cukup untuk perkembangan optimal.
                        </p>
                        <div class="accordion accordion-flush">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#istirahatDetail">
                                        Baca Selengkapnya
                                    </button>
                                </h2>
                                <div id="istirahatDetail" class="accordion-collapse collapse">
                                    <div class="accordion-body">
                                        <ul class="mb-0">
                                            <li>Bayi: 14-17 jam/hari</li>
                                            <li>Balita: 11-14 jam/hari</li>
                                            <li>Buat rutinitas tidur yang konsisten</li>
                                            <li>Hindari gadget sebelum tidur</li>
                                            <li>Ciptakan lingkungan tidur yang nyaman</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tips 6: Psikologis -->
            <div class="col-lg-4 col-md-6 mb-4" data-category="psikologis">
                <div class="tip-card">
                    <div class="category-badge" style="background: #ec4899;">PSIKOLOGIS</div>
                    <div class="card-body p-4">
                        <div class="tip-icon psikologis text-white">
                            <i class="bi bi-emoji-smile"></i>
                        </div>
                        <h4 class="card-title text-center mb-3">Kesehatan Psikologis</h4>
                        <p class="card-text text-muted text-center mb-4">
                            Dukung kesehatan mental dan emosional anak sejak dini.
                        </p>
                        <div class="accordion accordion-flush">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#psikologisDetail">
                                        Baca Selengkapnya
                                    </button>
                                </h2>
                                <div id="psikologisDetail" class="accordion-collapse collapse">
                                    <div class="accordion-body">
                                        <ul class="mb-0">
                                            <li>Berikan kasih sayang dan perhatian</li>
                                            <li>Ajak bicara dan dengarkan keluhan</li>
                                            <li>Ajarkan pengelolaan emosi</li>
                                            <li>Beri kesempatan bersosialisasi</li>
                                            <li>Pantau perubahan perilaku</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tabel Nutrisi -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="nutrition-table">
                    <h5 class="p-4 mb-0 border-bottom"><i class="bi bi-table me-2"></i> Kebutuhan Nutrisi Harian</h5>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Usia</th>
                                    <th>Energi (Kalori)</th>
                                    <th>Protein (g)</th>
                                    <th>Karbohidrat (g)</th>
                                    <th>Lemak (g)</th>
                                    <th>Serat (g)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>0-6 bulan</td>
                                    <td>550-650</td>
                                    <td>10-12</td>
                                    <td>60-70</td>
                                    <td>31-36</td>
                                    <td>-</td>
                                </tr>
                                <tr>
                                    <td>7-11 bulan</td>
                                    <td>725-800</td>
                                    <td>18-20</td>
                                    <td>82-90</td>
                                    <td>36-40</td>
                                    <td>10-15</td>
                                </tr>
                                <tr>
                                    <td>1-3 tahun</td>
                                    <td>1125-1300</td>
                                    <td>20-25</td>
                                    <td>155-180</td>
                                    <td>44-51</td>
                                    <td>16-19</td>
                                </tr>
                                <tr>
                                    <td>4-6 tahun</td>
                                    <td>1600-1800</td>
                                    <td>25-35</td>
                                    <td>220-250</td>
                                    <td>62-70</td>
                                    <td>22-25</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3 bg-light border-top">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Sumber: Angka Kecukupan Gizi (AKG) Kemenkes RI 2019
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ -->
        <div class="row">
            <div class="col-12">
                <h4 class="mb-4"><i class="bi bi-question-circle me-2"></i> Pertanyaan Umum</h4>
                <div class="accordion-custom mb-5">
                    <!-- FAQ 1 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                Kapan harus membawa anak ke posyandu?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show">
                            <div class="accordion-body">
                                Bawa anak ke posyandu minimal sebulan sekali untuk penimbangan rutin. 
                                Selain itu, bawa anak saat:
                                <ul class="mt-2 mb-0">
                                    <li>Ada jadwal imunisasi</li>
                                    <li>Anak sakit atau demam</li>
                                    <li>Ada keluhan perkembangan</li>
                                    <li>Konsultasi gizi dan tumbuh kembang</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <!-- FAQ 2 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                Apa yang harus dilakukan jika anak demam setelah imunisasi?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                Demam ringan setelah imunisasi adalah reaksi normal. Lakukan:
                                <ul class="mt-2 mb-0">
                                    <li>Berikan parasetamol sesuai dosis berat badan</li>
                                    <li>Kompres hangat di dahi dan ketiak</li>
                                    <li>Perbanyak ASI atau cairan</li>
                                    <li>Pantau suhu setiap 4-6 jam</li>
                                    <li>Segera ke dokter jika demam >39°C atau berlangsung >3 hari</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <!-- FAQ 3 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Bagaimana mengenali tanda bahaya pada bayi?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                Segera bawa ke fasilitas kesehatan jika ada tanda:
                                <ul class="mt-2 mb-0">
                                    <li>Tidak bisa menyusu atau minum</li>
                                    <li>Muntah terus-menerus</li>
                                    <li>Kejang</li>
                                    <li>Sulit bernapas</li>
                                    <li>Letargis atau tidak responsif</li>
                                    <li>Demam tinggi >38°C (bayi <3 bulan)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <footer class="mt-5 pt-4 border-top text-center">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h6><i class="bi bi-heart-pulse me-2"></i> Kontak Darurat</h6>
                    <p class="small mb-0">119 - Ambulans<br>112 - Darurat Umum</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h6><i class="bi bi-info-circle me-2"></i> Informasi</h6>
                    <p class="small mb-0">Tips ini tidak menggantikan saran medis.<br>Konsultasi dengan tenaga kesehatan.</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h6><i class="bi bi-copyright me-2"></i> Hak Cipta</h6>
                    <p class="small mb-0">&copy; <?php echo date('Y'); ?> Posyandu Digital<br>Tim Pengembangan Web</p>
                </div>
            </div>
        </footer>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter tips berdasarkan kategori
        document.getElementById('categoryFilter').addEventListener('change', function() {
            const category = this.value;
            const tips = document.querySelectorAll('#tipsContainer [data-category]');
            
            tips.forEach(tip => {
                if (category === 'all' || tip.dataset.category === category) {
                    tip.style.display = 'block';
                    tip.classList.add('animate__animated', 'animate__fadeIn');
                } else {
                    tip.style.display = 'none';
                }
            });
        });
        
        // Search functionality
        document.getElementById('searchTips').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tips = document.querySelectorAll('#tipsContainer .tip-card');
            
            tips.forEach(tip => {
                const title = tip.querySelector('.card-title').textContent.toLowerCase();
                const content = tip.querySelector('.card-text').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || content.includes(searchTerm)) {
                    tip.parentElement.style.display = 'block';
                    tip.classList.add('animate__animated', 'animate__pulse');
                } else {
                    tip.parentElement.style.display = 'none';
                }
            });
        });
        
        // Smooth scroll untuk anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if (targetId !== '#') {
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                }
            });
        });
    </script>
</body>
</html>