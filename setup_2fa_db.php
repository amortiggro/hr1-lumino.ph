<?php
require_once 'config.php';

try {
    $conn->exec("ALTER TABLE users ADD COLUMN two_factor_code VARCHAR(6) DEFAULT NULL");
    $conn->exec("ALTER TABLE users ADD COLUMN two_factor_expires_at DATETIME DEFAULT NULL");
    echo "Columns 'two_factor_code' and 'two_factor_expires_at' added successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>