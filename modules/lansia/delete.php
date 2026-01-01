<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek akses
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'kader') {
    $_SESSION['error'] = "Akses ditolak!";
    header('Location: ../../dashboard.php');
    exit();
}

// Cek parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Cek apakah data ada
$check_query = "SELECT id, nama FROM lansia WHERE id = $id";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) == 0) {
    $_SESSION['error'] = "Data lansia tidak ditemukan!";
    header('Location: index.php');
    exit();
}

$data = mysqli_fetch_assoc($check_result);

// Hapus data (akan menghapus data terkait juga karena cascade)
$query = "DELETE FROM lansia WHERE id = $id";

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Data lansia <strong>{$data['nama']}</strong> berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus data: " . mysqli_error($conn);
}

header('Location: index.php');
exit();
?>