<?php
// logout.php
session_start();

// Hapus semua session
$_SESSION = array();

// Hapus session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

// Hancurkan session
session_destroy();

// Redirect ke login
header('Location: login.php');
exit();
?>