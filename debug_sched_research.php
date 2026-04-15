<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

echo "=== FILE SEARCH ===\n";
$dirs = ['admin', 'employee'];
foreach ($dirs as $dir) {
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if (strpos($file, 'schedule') !== false) {
                echo "$dir/$file\n";
            }
        }
    }
}

echo "\n=== DATABASE TABLES ===\n";
try {
    $db = new Database();
    $conn = $db->open();

    $stmt = $conn->query("SHOW TABLES LIKE '%schedule%'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        echo "TABLE: $table\n";
        $stmt = $conn->query("DESCRIBE $table");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            echo "  " . str_pad($col['Field'], 20) . str_pad($col['Type'], 20) . "\n";
        }
        echo "\n";
    }

} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage();
}
?>