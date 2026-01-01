<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Cek apakah data ada
$check_query = "SELECT id FROM penimbangan WHERE id = $id";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) == 0) {
    $_SESSION['error'] = "Data tidak ditemukan!";
    header('Location: index.php');
    exit();
}

// Hapus data
$query = "DELETE FROM penimbangan WHERE id = $id";

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Data penimbangan berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus data: " . mysqli_error($conn);
}

header('Location: index.php');
exit();
?>