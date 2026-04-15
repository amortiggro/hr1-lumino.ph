<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

echo "<h2>🚀 LIVE DATABASE MASTER FIX (v2)</h2>";

try {
    $conn = $pdo->open();
    echo "<p style='color:green;'>✅ Connection successful!</p>";

    // 1. ADD MISSING COLUMNS TO users
    echo "<h3>1. Checking 'users' table columns...</h3>";
    $userCols = [
        'two_factor_code' => "VARCHAR(10) DEFAULT NULL",
        'two_factor_expires_at' => "DATETIME DEFAULT NULL"
    ];

    foreach ($userCols as $col => $type) {
        $check = $conn->query("SHOW COLUMNS FROM users LIKE '$col'");
        if (!$check->fetch()) {
            $conn->exec("ALTER TABLE users ADD COLUMN $col $type");
            echo "<p style='color:blue;'>➕ Added column users.<b>$col</b></p>";
        } else {
            echo "<p>✅ Column users.<b>$col</b> already exists.</p>";
        }
    }

    // 2. CREATE MISSING TABLES
    echo "<h3>2. Checking missing tables...</h3>";

    // employee_transfer_requests
    $checkTable = $conn->query("SHOW TABLES LIKE 'employee_transfer_requests'");
    if (!$checkTable->fetch()) {
        $sql = "CREATE TABLE employee_transfer_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_name VARCHAR(255) NOT NULL,
            position_name VARCHAR(255) NOT NULL,
            quantity INT NOT NULL,
            status ENUM('pending', 'completed') DEFAULT 'pending',
            transferred_user_id INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->exec($sql);
        echo "<p style='color:blue;'>➕ Created table: <b>employee_transfer_requests</b></p>";
    } else {
        echo "<p>✅ Table <b>employee_transfer_requests</b> already exists.</p>";

        // Ensure transferred_user_id exists if table was created by an older script
        $checkCol = $conn->query("SHOW COLUMNS FROM employee_transfer_requests LIKE 'transferred_user_id'");
        if (!$checkCol->fetch()) {
            $conn->exec("ALTER TABLE employee_transfer_requests ADD COLUMN transferred_user_id INT DEFAULT NULL");
            echo "<p style='color:blue;'>➕ Added column employee_transfer_requests.<b>transferred_user_id</b></p>";
        }
    }

    // 3. CREATE ADMIN USER
    echo "<h3>3. Checking Admin User...</h3>";
    $email = 'johnrave3303@gmail.com';
    $password = 'admin123';
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        $stmt = $conn->prepare("INSERT INTO users (firstname, lastname, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Rave', 'Admin', $email, $hash, 'admin', 1]);
        echo "<p style='color:green;'>👤 Created Admin User: <b>$email</b></p>";
    } else {
        echo "<p>✅ Admin user <b>$email</b> already exists.</p>";
    }

    echo "<hr>";
    echo "<h3>🎉 ALL FIXES APPLIED!</h3>";
    echo "<p><a href='index.php' style='font-size:18px; color:blue; font-weight:bold;'>CLICK HERE TO LOGIN</a></p>";
    echo "<p>Email: <b>$email</b><br>Password: <b>admin123</b></p>";

} catch (Exception $e) {
    echo "<p style='color:red;'>❌ ERROR: " . $e->getMessage() . "</p>";
}
?>