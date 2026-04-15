<?php
require_once 'config.php';
$stmt = $conn->query("DESCRIBE hiring_requests");
echo "<pre>";
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
echo "</pre>";
?>