<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Cek role
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Ambil data dari POST
$data = json_decode(file_get_contents('php://input'), true);
$start_date = $data['start_date'] ?? null;
$end_date = $data['end_date'] ?? null;

// Query data balita
$query = "SELECT 
    b.nik,
    b.nama,
    b.tanggal_lahir,
    CASE b.jenis_kelamin 
        WHEN 'L' THEN 'Laki-laki' 
        WHEN 'P' THEN 'Perempuan' 
    END as jenis_kelamin,
    b.nama_ibu,
    b.nama_ayah,
    b.alamat,
    b.no_telepon,
    DATE_FORMAT(b.created_at, '%d/%m/%Y %H:%i') as tanggal_daftar,
    TIMESTAMPDIFF(MONTH, b.tanggal_lahir, CURDATE()) as usia_bulan
    FROM balita b
    WHERE 1=1";

// Filter tanggal lahir jika ada
if ($start_date && $end_date) {
    $query .= " AND b.tanggal_lahir BETWEEN '$start_date' AND '$end_date'";
} elseif ($start_date) {
    $query .= " AND b.tanggal_lahir >= '$start_date'";
} elseif ($end_date) {
    $query .= " AND b.tanggal_lahir <= '$end_date'";
}

$query .= " ORDER BY b.nama ASC";

$result = mysqli_query($conn, $query);

// Siapkan data untuk Excel
$excel_data = [
    ['DATA BALITA POSYANDU'],
    ['Tanggal Export', date('d/m/Y H:i:s')],
    ['User', $_SESSION['nama_lengkap']],
    [''],
    ['NIK', 'Nama', 'Tanggal Lahir', 'Usia (bln)', 'Jenis Kelamin', 'Nama Ibu', 'Nama Ayah', 'Alamat', 'No Telepon', 'Tanggal Daftar']
];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $excel_data[] = [
            $row['nik'],
            $row['nama'],
            date('d/m/Y', strtotime($row['tanggal_lahir'])),
            $row['usia_bulan'],
            $row['jenis_kelamin'],
            $row['nama_ibu'],
            $row['nama_ayah'],
            $row['alamat'],
            $row['no_telepon'],
            $row['tanggal_daftar']
        ];
    }
    
    // Log export
    $log_query = "INSERT INTO export_log (jenis_data, filter_params, user_id, filename) 
                  VALUES ('Balita', '" . json_encode($data) . "', " . $_SESSION['user_id'] . ", 'Data_Balita_" . date('Y-m-d_H-i-s') . ".xlsx')";
    mysqli_query($conn, $log_query);
    
    echo json_encode(['success' => true, 'data' => $excel_data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Tidak ada data balita']);
}
?>