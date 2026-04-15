<?php
require_once 'config.php';

try {
    $conn->exec("ALTER TABLE employee_transfer_requests ADD COLUMN transferred_user_id INT DEFAULT NULL");
    echo "Column 'transferred_user_id' added successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>