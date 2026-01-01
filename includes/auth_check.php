<?php
// includes/auth_check.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect jika belum login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// FUNGSI UTAMA: Redirect ke dashboard yang sesuai
function redirectToDashboard() {
    $role = $_SESSION['role'] ?? 'orangtua';
    
    // Cek file dashboard ada atau tidak
    $dashboard_files = [
        'admin' => '../dashboard_admin.php',
        'kader' => '../dashboard_kader.php',
        'orangtua' => '../dashboard_orangtua.php'
    ];
    
    $dashboard_file = $dashboard_files[$role] ?? '../dashboard_router.php';
    
    // Redirect
    header('Location: ' . $dashboard_file);
    exit();
}

// Fungsi untuk check role dengan redirect yang benar
function checkRole($allowed_roles = []) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
        $_SESSION['error'] = "Akses ditolak! Anda tidak memiliki izin untuk mengakses halaman ini.";
        redirectToDashboard(); // Pakai fungsi baru
        exit();
    }
}

// Fungsi helper untuk role
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isKader() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'kader';
}

function isOrangtua() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'orangtua';
}

// Fungsi untuk mendapatkan role text
function getRoleText($role) {
    $roles = [
        'admin' => 'Administrator',
        'kader' => 'Kader Posyandu',
        'orangtua' => 'Orang Tua'
    ];
    return $roles[$role] ?? ucfirst($role);
}

// Fungsi untuk sanitasi input
function clean_input($data) {
    if (empty($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function clean_input_db($conn, $data) {
    if (empty($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data = mysqli_real_escape_string($conn, $data);
    return $data;
}

// Fungsi untuk cek dan buat dashboard file jika belum ada
function ensureDashboardFiles() {
    $role = $_SESSION['role'] ?? 'orangtua';
    $files = [
        'admin' => 'dashboard_admin.php',
        'kader' => 'dashboard_kader.php',
        'orangtua' => 'dashboard_orangtua.php'
    ];
    
    $file = $files[$role] ?? 'dashboard_router.php';
    
    if (!file_exists($file)) {
        // Buat file dashboard sederhana jika belum ada
        $content = "<?php\n// Dashboard " . ucfirst($role) . "\n";
        $content .= "echo '<h1>Dashboard " . getRoleText($role) . "</h1>';\n";
        $content .= "echo '<p>Halaman dashboard untuk " . getRoleText($role) . "</p>';\n";
        $content .= "?>";
        
        file_put_contents($file, $content);
    }
}
?>