<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Ambil semua data dari berbagai tabel
$all_data = [];

// 1. Data Balita
$query = "SELECT * FROM balita ORDER BY nama";
$result = mysqli_query($conn, $query);
$balita_data = [['NIK', 'Nama', 'Tanggal Lahir', 'Jenis Kelamin', 'Nama Ibu', 'Nama Ayah', 'Alamat', 'No Telepon', 'Tanggal Daftar']];
while ($row = mysqli_fetch_assoc($result)) {
    $balita_data[] = [
        $row['nik'],
        $row['nama'],
        date('d/m/Y', strtotime($row['tanggal_lahir'])),
        $row['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan',
        $row['nama_ibu'],
        $row['nama_ayah'],
        $row['alamat'],
        $row['no_telepon'],
        date('d/m/Y', strtotime($row['created_at']))
    ];
}
$all_data['Balita'] = $balita_data;

// 2. Data Lansia
$query = "SELECT * FROM lansia ORDER BY nama";
$result = mysqli_query($conn, $query);
$lansia_data = [['NIK', 'Nama', 'Tanggal Lahir', 'Jenis Kelamin', 'Alamat', 'No Telepon', 'Pasangan', 'Jumlah Anak', 'Riwayat Penyakit', 'Gol. Darah', 'Status']];
while ($row = mysqli_fetch_assoc($result)) {
    $lansia_data[] = [
        $row['nik'],
        $row['nama'],
        date('d/m/Y', strtotime($row['tanggal_lahir'])),
        $row['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan',
        $row['alamat'],
        $row['no_telepon'],
        $row['nama_pasangan'],
        $row['jumlah_anak'],
        $row['riwayat_penyakit'],
        $row['golongan_darah'],
        $row['status']
    ];
}
$all_data['Lansia'] = $lansia_data;

// 3. Data Kader
$query = "SELECT * FROM kader ORDER BY nama";
$result = mysqli_query($conn, $query);
$kader_data = [['NIK', 'Nama', 'Tanggal Lahir', 'Jenis Kelamin', 'Alamat', 'No Telepon', 'Email', 'Jabatan', 'Tanggal Mulai', 'Status']];
while ($row = mysqli_fetch_assoc($result)) {
    $kader_data[] = [
        $row['nik'],
        $row['nama'],
        date('d/m/Y', strtotime($row['tanggal_lahir'])),
        $row['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan',
        $row['alamat'],
        $row['no_telepon'],
        $row['email'],
        $row['jabatan'],
        date('d/m/Y', strtotime($row['tanggal_mulai'])),
        $row['status']
    ];
}
$all_data['Kader'] = $kader_data;

// 4. Data Penimbangan (6 bulan terakhir)
$query = "SELECT 
    b.nama,
    p.tanggal,
    p.berat,
    p.tinggi,
    p.lingkar_kepala,
    p.catatan
    FROM penimbangan p
    JOIN balita b ON p.balita_id = b.id
    WHERE p.tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    ORDER BY p.tanggal DESC";
$result = mysqli_query($conn, $query);
$penimbangan_data = [['Nama Balita', 'Tanggal', 'Berat (kg)', 'Tinggi (cm)', 'Lingkar Kepala (cm)', 'Catatan']];
while ($row = mysqli_fetch_assoc($result)) {
    $penimbangan_data[] = [
        $row['nama'],
        date('d/m/Y H:i', strtotime($row['tanggal'])),
        $row['berat'],
        $row['tinggi'],
        $row['lingkar_kepala'],
        $row['catatan']
    ];
}
$all_data['Penimbangan'] = $penimbangan_data;

// 5. Data Imunisasi
$query = "SELECT 
    b.nama,
    j.nama as jenis_imunisasi,
    i.tanggal,
    i.dosis,
    i.batch_number,
    i.dokter,
    i.lokasi,
    i.keterangan
    FROM imunisasi i
    JOIN balita b ON i.balita_id = b.id
    JOIN jenis_imunisasi j ON i.jenis_imunisasi_id = j.id
    ORDER BY i.tanggal DESC";
$result = mysqli_query($conn, $query);
$imunisasi_data = [['Nama Balita', 'Jenis Imunisasi', 'Tanggal', 'Dosis', 'Batch Number', 'Dokter', 'Lokasi', 'Keterangan']];
while ($row = mysqli_fetch_assoc($result)) {
    $imunisasi_data[] = [
        $row['nama'],
        $row['jenis_imunisasi'],
        date('d/m/Y', strtotime($row['tanggal'])),
        $row['dosis'],
        $row['batch_number'],
        $row['dokter'],
        $row['lokasi'],
        $row['keterangan']
    ];
}
$all_data['Imunisasi'] = $imunisasi_data;

// 6. Data Pemeriksaan Lansia
$query = "SELECT 
    l.nama,
    pl.tanggal,
    pl.tekanan_darah,
    pl.gula_darah,
    pl.kolesterol,
    pl.berat_badan,
    pl.keluhan,
    pl.tindakan,
    pl.pemeriksa
    FROM pemeriksaan_lansia pl
    JOIN lansia l ON pl.lansia_id = l.id
    ORDER BY pl.tanggal DESC";
$result = mysqli_query($conn, $query);
$pemeriksaan_data = [['Nama Lansia', 'Tanggal', 'Tekanan Darah', 'Gula Darah', 'Kolesterol', 'Berat Badan', 'Keluhan', 'Tindakan', 'Pemeriksa']];
while ($row = mysqli_fetch_assoc($result)) {
    $pemeriksaan_data[] = [
        $row['nama'],
        date('d/m/Y', strtotime($row['tanggal'])),
        $row['tekanan_darah'],
        $row['gula_darah'],
        $row['kolesterol'],
        $row['berat_badan'],
        $row['keluhan'],
        $row['tindakan'],
        $row['pemeriksa']
    ];
}
$all_data['Pemeriksaan_Lansia'] = $pemeriksaan_data;

echo json_encode(['success' => true, 'data' => $all_data]);
?>