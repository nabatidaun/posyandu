<?php
// debug_path.php
echo "<h3>Debug Path Information</h3>";
echo "<pre>";
echo "SERVER INFO:\n";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "\n";
echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "\n";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "DOCUMENT_ROOT: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "\nPATH INFO:\n";
echo "Dirname SCRIPT_NAME: " . dirname($_SERVER['SCRIPT_NAME']) . "\n";
echo "Real path: " . realpath(__DIR__) . "\n";

// Coba akses file
$test_files = [
    'modules/imunisasi/jadwal.php',
    'modules/orangtua/profil_anak.php',
    'dashboard_orangtua.php'
];

echo "\nFILE EXISTS CHECK:\n";
foreach ($test_files as $file) {
    $exists = file_exists($file) ? '✅ ADA' : '❌ TIDAK ADA';
    echo $file . " => " . $exists . "\n";
}
echo "</pre>";
?>