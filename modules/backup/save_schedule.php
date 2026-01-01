<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if ($_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

// Simpan ke database
$query = "INSERT INTO backup_schedule (frequency, backup_time, max_backups, enabled, user_id) 
          VALUES (?, ?, ?, ?, ?)
          ON DUPLICATE KEY UPDATE 
          frequency = VALUES(frequency),
          backup_time = VALUES(backup_time),
          max_backups = VALUES(max_backups),
          enabled = VALUES(enabled),
          updated_at = NOW()";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'ssiii', 
    $data['frequency'],
    $data['time'],
    $data['max_backups'],
    $data['enabled'],
    $_SESSION['user_id']
);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'message' => 'Jadwal berhasil disimpan']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan jadwal']);
}
?>