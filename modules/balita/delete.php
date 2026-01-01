<?php
require_once '../../config/database.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Cek apakah user adalah admin
if ($_SESSION['role'] != 'admin') {
    $_SESSION['error'] = "Hanya admin yang dapat menghapus data!";
    header('Location: index.php');
    exit();
}

// Cek parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Cek apakah data ada
$check_query = "SELECT id FROM balita WHERE id = $id";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) == 0) {
    $_SESSION['error'] = "Data tidak ditemukan!";
    header('Location: index.php');
    exit();
}

// Hapus data (dengan foreign key constraint akan menghapus data terkait juga)
$query = "DELETE FROM balita WHERE id = $id";

if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "Data balita berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus data: " . mysqli_error($conn);
}

header('Location: index.php');
exit();
?>