<?php
require_once 'config.php';
try {
    $stmt = $conn->query("SHOW CREATE TABLE scheduled_appointments");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Create Table Statement:\n";
    echo $result['Create Table'];
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>