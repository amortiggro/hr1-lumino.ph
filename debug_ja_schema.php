<?php
require_once 'config.php';
try {
    $stmt = $conn->query("DESCRIBE job_applications");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns: " . implode(", ", $columns);
} catch (Exception $e) {
    echo $e->getMessage();
}
?>