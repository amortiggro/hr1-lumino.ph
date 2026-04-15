<?php
require_once 'config.php';

try {
    $stmt = $conn->query("DESCRIBE employee_transfer_requests");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($columns);
    echo "</pre>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>