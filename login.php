<?php
session_start(); // WAJIB untuk session
require_once 'config/database.php';

$page_title = "Login";
include 'includes/header.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ambil input
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Query pakai prepared statement (AMAN)
    $query = "SELECT id, username, password, nama_lengkap, role 
              FROM users 
              WHERE username = ? LIMIT 1";

    $stmt = mysqli_prepare($conn, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);

            // Verifikasi password hash bcrypt
            if (password_verify($password, $row['password'])) {

                // Simpan session
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
                $_SESSION['role'] = $row['role'];

                // Redirect setelah login
                header('Location: dashboard_router.php');
                exit;

            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }

        mysqli_stmt_close($stmt);
    } else {
        $error = "Terjadi kesalahan sistem!";
    }
}
?>
