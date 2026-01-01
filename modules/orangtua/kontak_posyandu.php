<?php
// modules/orangtua/kontak_posyandu.php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'orangtua') {
    header('Location: ../../dashboard_router.php');
    exit();
}

$page_title = "Kontak Posyandu";
include '../../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak Posyandu - Posyandu Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #28a745;
            --secondary: #20c997;
        }
        
        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        
        .contact-hero {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 20px;
            padding: 50px 40px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .contact-hero::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .contact-card {
            background: white;
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }
        
        .contact-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 20px;
        }
        
        .contact-icon.phone { background: linear-gradient(135deg, #3b82f6, #60a5fa); }
        .contact-icon.location { background: linear-gradient(135deg, #10b981, #34d399); }
        .contact-icon.time { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .contact-icon.team { background: linear-gradient(135deg, #8b5cf6, #a78bfa); }
        
        .map-container {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .emergency-card {
            background: linear-gradient(135deg, #ef4444, #f87171);
            color: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(239, 68, 68, 0.2);
        }
        
        .kader-card {
            border-left: 5px solid var(--primary);
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .kader-card:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }
        
        .form-contact {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .btn-contact {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-contact:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(40, 167, 69, 0.3);
            color: white;
        }
        
        .contact-info-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background: white;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .contact-info-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .contact-info-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .faq-accordion {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <!-- Hero Section -->
        <div class="contact-hero">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-5 fw-bold mb-3">
                        <i class="bi bi-telephone me-3"></i> Kontak Posyandu
                    </h1>
                    <p class="lead mb-4 opacity-90">
                        Hubungi kami untuk informasi, konsultasi, atau bantuan terkait kesehatan anak.
                        Tim kader posyandu siap membantu Anda.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#lokasi" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-geo-alt me-1"></i> Lokasi
                        </a>
                        <a href="#kontak" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-telephone me-1"></i> Telepon
                        </a>
                        <a href="#jam" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-clock me-1"></i> Jam Layanan
                        </a>
                        <a href="#kader" class="btn btn-light btn-sm rounded-pill px-3">
                            <i class="bi bi-people me-1"></i> Tim Kader
                        </a>
                        <a href="../../dashboard_orangtua.php" class="btn btn-light btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-center d-none d-lg-block">
                    <i class="bi bi-chat-heart display-1 opacity-25"></i>
                </div>
            </div>
        </div>
        
        <!-- Contact Cards -->
        <div class="row mb-5">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="contact-card">
                    <div class="card-body text-center p-4">
                        <div class="contact-icon phone text-white">
                            <i class="bi bi-telephone"></i>
                        </div>
                        <h5 class="card-title mb-3">Telepon & WhatsApp</h5>
                        <p class="card-text text-muted mb-3">
                            Hubungi kami melalui telepon atau WhatsApp untuk konsultasi cepat.
                        </p>
                        <a href="tel:+62211234567" class="btn btn-outline-primary w-100">
                            <i class="bi bi-telephone me-2"></i> (021) 123-4567
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="contact-card" id="lokasi">
                    <div class="card-body text-center p-4">
                        <div class="contact-icon location text-white">
                            <i class="bi bi-geo-alt"></i>
                        </div>
                        <h5 class="card-title mb-3">Lokasi Posyandu</h5>
                        <p class="card-text text-muted mb-3">
                            Jl. Melati No. 12, Kelurahan Sejahtera, Kecamatan Makmur, Kota Sehat
                        </p>
                        <a href="https://maps.google.com/?q=Posyandu+Melati" target="_blank" class="btn btn-outline-success w-100">
                            <i class="bi bi-map me-2"></i> Lihat di Google Maps
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4" id="jam">
                <div class="contact-card">
                    <div class="card-body text-center p-4">
                        <div class="contact-icon time text-white">
                            <i class="bi bi-clock"></i>
                        </div>
                        <h5 class="card-title mb-3">Jam Layanan</h5>
                        <p class="card-text text-muted mb-3">
                            Senin - Jumat: 08.00 - 12.00 WIB<br>
                            Sabtu: 08.00 - 11.00 WIB<br>
                            Minggu & Hari Besar: Tutup
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4" id="kader">
                <div class="contact-card">
                    <div class="card-body text-center p-4">
                        <div class="contact-icon team text-white">
                            <i class="bi bi-people"></i>
                        </div>
                        <h5 class="card-title mb-3">Tim Kader</h5>
                        <p class="card-text text-muted mb-3">
                            5 kader terlatih siap melayani. Setiap kader memiliki spesialisasi berbeda.
                        </p>
                        <a href="#kader-list" class="btn btn-outline-info w-100">
                            <i class="bi bi-person-lines-fill me-2"></i> Lihat Daftar Kader
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Emergency Contact -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="emergency-card">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h3 class="fw-bold mb-2">
                                <i class="bi bi-exclamation-triangle me-2"></i> Kontak Darurat
                            </h3>
                            <p class="mb-0 opacity-90">
                                Untuk keadaan darurat medis, segera hubungi nomor darurat berikut atau 
                                kunjungi rumah sakit terdekat.
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-flex flex-column gap-2">
                                <a href="tel:119" class="btn btn-light btn-lg">
                                    <i class="bi bi-ambulance me-2"></i> 119 - Ambulans
                                </a>
                                <a href="tel:112" class="btn btn-light btn-lg">
                                    <i class="bi bi-telephone-forward me-2"></i> 112 - Darurat Umum
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Lokasi & Kontak Detail -->
        <div class="row mb-5">
            <!-- Map -->
            <div class="col-lg-6 mb-4">
                <h4 class="mb-3"><i class="bi bi-map me-2"></i> Peta Lokasi</h4>
                <div class="map-container">
                    <!-- Google Maps Embed (Replace with actual embed code) -->
                    <div style="width: 100%; height: 400px; background: #e9ecef; display: flex; align-items: center; justify-content: center; border-radius: 15px;">
                        <div class="text-center">
                            <i class="bi bi-geo-alt display-1 text-muted mb-3"></i>
                            <h5 class="text-muted">Peta Lokasi Posyandu</h5>
                            <p class="text-muted small">Jl. Melati No. 12, Kelurahan Sejahtera</p>
                            <a href="https://maps.google.com/?q=Posyandu+Melati" target="_blank" class="btn btn-success">
                                <i class="bi bi-google me-2"></i> Buka di Google Maps
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Info -->
            <div class="col-lg-6 mb-4" id="kontak">
                <h4 class="mb-3"><i class="bi bi-info-circle me-2"></i> Informasi Kontak</h4>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-telephone"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Telepon Posyandu</h6>
                        <p class="mb-0">(021) 1234-5678</p>
                        <small class="text-muted">Senin - Sabtu, 08.00-12.00 WIB</small>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-whatsapp"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">WhatsApp</h6>
                        <p class="mb-0">0812-3456-7890 (Bidan Siti)</p>
                        <small class="text-muted">Konsultasi via WhatsApp</small>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-envelope"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Email</h6>
                        <p class="mb-0">posyandu.melati@email.com</p>
                        <small class="text-muted">Respon dalam 1x24 jam</small>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-facebook"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Facebook</h6>
                        <p class="mb-0">Posyandu Melati Sejahtera</p>
                        <small class="text-muted">Update informasi dan kegiatan</small>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-instagram"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Instagram</h6>
                        <p class="mb-0">@posyandumelati</p>
                        <small class="text-muted">Tips kesehatan dan jadwal</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Daftar Kader -->
        <div class="row mb-5" id="kader-list">
            <div class="col-12">
                <h4 class="mb-4"><i class="bi bi-people me-2"></i> Tim Kader Posyandu</h4>
                <div class="row">
                    <?php
                    // Ambil data kader dari database
                    $query_kader = "SELECT * FROM kader WHERE status = 'Aktif' ORDER BY jabatan";
                    $result_kader = mysqli_query($conn, $query_kader);
                    
                    if (mysqli_num_rows($result_kader) > 0):
                        while($kader = mysqli_fetch_assoc($result_kader)):
                    ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="kader-card">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0 me-3">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-2">
                                        <i class="bi bi-person-circle fs-3"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($kader['nama']); ?></h6>
                                    <p class="text-muted small mb-1">
                                        <i class="bi bi-briefcase me-1"></i> <?php echo $kader['jabatan']; ?>
                                    </p>
                                    <p class="text-muted small mb-1">
                                        <i class="bi bi-telephone me-1"></i> <?php echo $kader['no_telepon']; ?>
                                    </p>
                                    <p class="text-muted small mb-0">
                                        <i class="bi bi-envelope me-1"></i> <?php echo $kader['email']; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Data kader sedang tidak tersedia. Silakan hubungi admin untuk informasi lebih lanjut.
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Form Kontak -->
        <div class="row mb-5">
            <div class="col-lg-8 mx-auto">
                <div class="form-contact">
                    <h4 class="mb-4 text-center"><i class="bi bi-chat-text me-2"></i> Kirim Pesan kepada Posyandu</h4>
                    <form id="contactForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. Telepon</label>
                                <input type="tel" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Subjek</label>
                            <select class="form-select">
                                <option value="">Pilih Subjek</option>
                                <option value="konsultasi">Konsultasi Kesehatan</option>
                                <option value="jadwal">Informasi Jadwal</option>
                                <option value="pendaftaran">Pendaftaran Anak</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Pesan</label>
                            <textarea class="form-control" rows="5" placeholder="Tulis pesan Anda di sini..." required></textarea>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn-contact">
                                <i class="bi bi-send me-2"></i> Kirim Pesan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- FAQ -->
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h4 class="mb-4"><i class="bi bi-question-circle me-2"></i> Pertanyaan Umum</h4>
                <div class="faq-accordion">
                    <!-- FAQ 1 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                Bagaimana cara mendaftarkan anak ke posyandu?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show">
                            <div class="accordion-body">
                                Datang langsung ke posyandu dengan membawa:
                                <ul class="mt-2 mb-0">
                                    <li>Kartu Keluarga (KK) asli dan fotokopi</li>
                                    <li>Akta Kelahiran anak</li>
                                    <li>Buku KIA (Kesehatan Ibu dan Anak)</li>
                                    <li>Foto 3x4 (2 lembar)</li>
                                </ul>
                                Pendaftaran gratis dan dilayani setiap hari kerja.
                            </div>
                        </div>
                    </div>
                    
                    <!-- FAQ 2 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                Apakah ada biaya untuk layanan posyandu?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                Semua layanan dasar posyandu <strong>GRATIS</strong>, termasuk:
                                <ul class="mt-2 mb-0">
                                    <li>Penimbangan dan pengukuran tinggi badan</li>
                                    <li>Imunisasi dasar</li>
                                    <li>Konsultasi gizi dan tumbuh kembang</li>
                                    <li>Pemeriksaan kesehatan dasar</li>
                                </ul>
                                Untuk layanan khusus seperti imunisasi tambahan atau vitamin khusus mungkin ada biaya.
                            </div>
                        </div>
                    </div>
                    
                    <!-- FAQ 3 -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Bagaimana jika anak sakit di luar jam layanan?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse">
                            <div class="accordion-body">
                                Untuk keadaan darurat di luar jam layanan:
                                <ul class="mt-2 mb-0">
                                    <li>Hubungi nomor darurat: 119 (ambulans) atau 112 (darurat umum)</li>
                                    <li>Bawa ke Puskesmas atau rumah sakit terdekat</li>
                                    <li>Untuk konsultasi non-darurat, hubungi WhatsApp kader</li>
                                    <li>Catat gejala dan informasi penting untuk dibawa ke fasilitas kesehatan</li>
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
                    <h6><i class="bi bi-clock-history me-2"></i> Jam Layanan</h6>
                    <p class="small mb-0">
                        Senin - Jumat: 08.00-12.00<br>
                        Sabtu: 08.00-11.00<br>
                        Minggu: Tutup
                    </p>
                </div>
                <div class="col-md-4 mb-3">
                    <h6><i class="bi bi-geo-alt me-2"></i> Alamat</h6>
                    <p class="small mb-0">
                        Jl. Melati No. 12<br>
                        Kelurahan Sejahtera<br>
                        Kota Sehat 12345
                    </p>
                </div>
                <div class="col-md-4 mb-3">
                    <h6><i class="bi bi-telephone me-2"></i> Kontak</h6>
                    <p class="small mb-0">
                        (021) 1234-5678<br>
                        WhatsApp: 0812-3456-7890<br>
                        posyandu.melati@email.com
                    </p>
                </div>
            </div>
            <hr class="my-3">
            <p class="text-muted small mb-0">
                &copy; <?php echo date('Y'); ?> Posyandu Melati - Sistem Posyandu Digital<br>
                <small>Layanan masyarakat untuk kesehatan ibu dan anak</small>
            </p>
        </footer>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form submission
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Simulasi pengiriman pesan
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i> Mengirim...';
            submitBtn.disabled = true;
            
            setTimeout(() => {
                // Show success message
                alert('Pesan berhasil dikirim! Tim posyandu akan menghubungi Anda dalam 1x24 jam.');
                
                // Reset form
                this.reset();
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 1500);
        });
        
        // Smooth scroll for anchor links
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
        
        // Copy phone number
        document.querySelectorAll('[href^="tel:"]').forEach(link => {
            link.addEventListener('click', function(e) {
                const phoneNumber = this.textContent.trim();
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(phoneNumber).then(() => {
                        const originalText = this.innerHTML;
                        this.innerHTML = '<i class="bi bi-check-circle me-2"></i> Tersalin!';
                        setTimeout(() => {
                            this.innerHTML = originalText;
                        }, 2000);
                    });
                }
            });
        });
    </script>
</body>
</html>