<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$month = $data['month'] ?? date('Y-m');

$query = "SELECT 
    b.nama as nama_balita,
    DATE_FORMAT(p.tanggal, '%d/%m/%Y %H:%i') as tanggal_timbang,
    p.berat,
    p.tinggi,
    p.lingkar_kepala,
    ROUND(p.berat / ((p.tinggi/100) * (p.tinggi/100)), 2) as imt,
    CASE 
        WHEN (p.berat/((p.tinggi/100)*(p.tinggi/100))) < 14 THEN 'Sangat Kurus'
        WHEN (p.berat/((p.tinggi/100)*(p.tinggi/100))) < 16 THEN 'Kurus'
        WHEN (p.berat/((p.tinggi/100)*(p.tinggi/100))) < 18 THEN 'Normal'
        WHEN (p.berat/((p.tinggi/100)*(p.tinggi/100))) < 20 THEN 'Berlebih'
        ELSE 'Obesitas'
    END as status_gizi,
    p.catatan,
    TIMESTAMPDIFF(MONTH, b.tanggal_lahir, p.tanggal) as usia_saat_timbang
    FROM penimbangan p
    JOIN balita b ON p.balita_id = b.id
    WHERE DATE_FORMAT(p.tanggal, '%Y-%m') = '$month'
    ORDER BY p.tanggal DESC";

$result = mysqli_query($conn, $query);

$excel_data = [
    ['DATA PENIMBANGAN BULAN ' . date('F Y', strtotime($month . '-01'))],
    ['Tanggal Export', date('d/m/Y H:i:s')],
    ['User', $_SESSION['nama_lengkap']],
    [''],
    ['Nama Balita', 'Tanggal Penimbangan', 'Usia (bln)', 'Berat (kg)', 'Tinggi (cm)', 'Lingkar Kepala (cm)', 'IMT', 'Status Gizi', 'Catatan']
];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $excel_data[] = [
            $row['nama_balita'],
            $row['tanggal_timbang'],
            $row['usia_saat_timbang'],
            $row['berat'],
            $row['tinggi'],
            $row['lingkar_kepala'],
            $row['imt'],
            $row['status_gizi'],
            $row['catatan']
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $excel_data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Tidak ada data penimbangan untuk bulan ini']);
}
?>