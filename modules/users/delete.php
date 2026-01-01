<?php
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Hanya admin yang boleh akses
checkRole(['admin']);

// Cek ID parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID user tidak valid!";
    header('Location: index.php');
    exit();
}

$id = (int)$_GET['id'];

// Cek apakah user mencoba menghapus dirinya sendiri
if ($id == $_SESSION['user_id']) {
    $_SESSION['error'] = "Anda tidak bisa menghapus akun Anda sendiri!";
    header('Location: index.php');
    exit();
}

// Ambil data user untuk info
$query = "SELECT username FROM users WHERE id = $id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    $_SESSION['error'] = "User tidak ditemukan!";
    header('Location: index.php');
    exit();
}

// Hapus data dari database
$query = "DELETE FROM users WHERE id = $id";
if (mysqli_query($conn, $query)) {
    $_SESSION['success'] = "User '" . $user['username'] . "' berhasil dihapus!";
} else {
    $_SESSION['error'] = "Gagal menghapus user: " . mysqli_error($conn);
}

header('Location: index.php');
exit();
?>