<?php
require_once 'config.php';

echo "Database: " . $pdo->db_name_debug . "\n";

// 1. Check users table schema
$results = $conn->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
$columns = array_column($results, 'Field');
echo "Columns: " . implode(', ', $columns) . "\n";

if (in_array('avatar', $columns)) {
    echo "SUCCESS: 'avatar' column exists.\n";
} else {
    echo "FAIL: 'avatar' column MISSING!\n";
}

// 2. Check upload directory
$upload_dir = 'uploads/avatars/';
echo "Upload dir: " . $upload_dir . "\n";
if (is_dir($upload_dir)) {
    echo "SUCCESS: Directory exists.\n";
    if (is_writable($upload_dir)) {
        echo "SUCCESS: Directory is writable.\n";

        // Test write
        $test_file = $upload_dir . 'test_write.txt';
        if (file_put_contents($test_file, 'test')) {
            echo "SUCCESS: Write test PASSED.\n";
            unlink($test_file);
        } else {
            echo "FAIL: Write test FAILED.\n";
        }
    } else {
        echo "FAIL: Directory is NOT writable.\n";
    }
} else {
    echo "FAIL: Directory does NOT exist.\n";
    if (mkdir($upload_dir, 0755, true)) {
        echo "Directory created successfully.\n";
    } else {
        echo "Failed to create directory.\n";
    }
}
?>