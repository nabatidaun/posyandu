<?php
// dashboard_router.php
session_start();
require_once 'config/database.php';
require_once 'includes/auth_check.php';

$role = $_SESSION['role'] ?? 'orangtua';

// Redirect berdasarkan role
switch($role) {
    case 'admin':
        header('Location: dashboard_admin.php');
        break;
    case 'kader':
        header('Location: dashboard_kader.php');
        break;
    case 'orangtua':
        header('Location: dashboard_orangtua.php');
        break;
    default:
        header('Location: login.php');
        exit();
}
?>