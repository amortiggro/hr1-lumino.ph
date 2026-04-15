<?php
require_once 'config.php';

try {
    $conn = $pdo->open();

    echo "<h3>Fixing Missing 2FA Columns...</h3>";

    // Check if columns exist first to avoid errors
    $check = $conn->query("SHOW COLUMNS FROM users LIKE 'two_factor_code'");
    $exists = $check->fetch();

    if (!$exists) {
        $sql = "ALTER TABLE users 
                ADD COLUMN two_factor_code VARCHAR(10) DEFAULT NULL,
                ADD COLUMN two_factor_expires_at DATETIME DEFAULT NULL";
        $conn->exec($sql);
        echo "✅ Missing columns (two_factor_code, two_factor_expires_at) added successfully!<br>";
    } else {
        echo "✅ Columns already exist.<br>";
    }

    echo "<br><a href='index.php'>Go to Login</a>";

} catch (Exception $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}
?>