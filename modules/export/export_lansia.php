<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$status = $data['status'] ?? 'all';

$query = "SELECT 
    l.nik,
    l.nama,
    l.tanggal_lahir,
    TIMESTAMPDIFF(YEAR, l.tanggal_lahir, CURDATE()) as usia,
    CASE l.jenis_kelamin 
        WHEN 'L' THEN 'Laki-laki' 
        WHEN 'P' THEN 'Perempuan' 
    END as jenis_kelamin,
    l.alamat,
    l.no_telepon,
    l.nama_pasangan,
    l.jumlah_anak,
    l.riwayat_penyakit,
    l.golongan_darah,
    l.status,
    DATE_FORMAT(l.created_at, '%d/%m/%Y') as tanggal_daftar
    FROM lansia l
    WHERE 1=1";

if ($status != 'all') {
    $query .= " AND l.status = '$status'";
}

$query .= " ORDER BY l.nama ASC";

$result = mysqli_query($conn, $query);

$excel_data = [
    ['DATA LANSIA POSYANDU'],
    ['Tanggal Export', date('d/m/Y H:i:s')],
    ['User', $_SESSION['nama_lengkap']],
    ['Filter Status', $status == 'all' ? 'Semua' : $status],
    [''],
    ['NIK', 'Nama', 'Tanggal Lahir', 'Usia', 'Jenis Kelamin', 'Alamat', 'No Telepon', 'Pasangan', 'Jumlah Anak', 'Riwayat Penyakit', 'Gol. Darah', 'Status', 'Tanggal Daftar']
];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $excel_data[] = [
            $row['nik'],
            $row['nama'],
            date('d/m/Y', strtotime($row['tanggal_lahir'])),
            $row['usia'],
            $row['jenis_kelamin'],
            $row['alamat'],
            $row['no_telepon'],
            $row['nama_pasangan'],
            $row['jumlah_anak'],
            $row['riwayat_penyakit'],
            $row['golongan_darah'],
            $row['status'],
            $row['tanggal_daftar']
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $excel_data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Tidak ada data lansia']);
}
?>