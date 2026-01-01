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
    k.nik,
    k.nama,
    k.tanggal_lahir,
    TIMESTAMPDIFF(YEAR, k.tanggal_lahir, CURDATE()) as usia,
    CASE k.jenis_kelamin 
        WHEN 'L' THEN 'Laki-laki' 
        WHEN 'P' THEN 'Perempuan' 
    END as jenis_kelamin,
    k.alamat,
    k.no_telepon,
    k.email,
    k.jabatan,
    k.tanggal_mulai,
    k.status,
    DATE_FORMAT(k.created_at, '%d/%m/%Y') as tanggal_daftar
    FROM kader k
    WHERE 1=1";

if ($status != 'all') {
    $query .= " AND k.status = '$status'";
}

$query .= " ORDER BY k.nama ASC";

$result = mysqli_query($conn, $query);

$excel_data = [
    ['DATA KADER POSYANDU'],
    ['Tanggal Export', date('d/m/Y H:i:s')],
    ['User', $_SESSION['nama_lengkap']],
    [''],
    ['NIK', 'Nama', 'Tanggal Lahir', 'Usia', 'Jenis Kelamin', 'Alamat', 'No Telepon', 'Email', 'Jabatan', 'Tanggal Mulai', 'Status', 'Tanggal Daftar']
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
            $row['email'],
            $row['jabatan'],
            date('d/m/Y', strtotime($row['tanggal_mulai'])),
            $row['status'],
            $row['tanggal_daftar']
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $excel_data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Tidak ada data kader']);
}
?>