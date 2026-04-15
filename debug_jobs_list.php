<?php
require_once 'config.php';
try {
    $stmt = $conn->query("SELECT * FROM jobs LIMIT 10");
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($jobs);
    echo "</pre>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>