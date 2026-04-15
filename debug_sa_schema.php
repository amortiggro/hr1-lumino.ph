<?php
require_once 'config.php';
try {
    $stmt = $conn->query("DESCRIBE scheduled_appointments");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns: " . implode(", ", $columns) . "\n\n";

    $stmt = $conn->query("SELECT * FROM scheduled_appointments LIMIT 5");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo $e->getMessage();
}
?>