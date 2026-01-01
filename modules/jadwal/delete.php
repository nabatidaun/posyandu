<?php
session_start();
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek role yang diizinkan - hanya admin dan kader
$allowed_roles = ['admin', 'kader'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header('Location: ../../dashboard.php');
    exit();
}

// Cek ID parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID jadwal tidak valid!";
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Hapus data dari database
$query = "DELETE FROM jadwal WHERE id = $id";
if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Jadwal berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus jadwal: " . mysqli_error($conn);
}

header('Location: index.php');
exit();
?>