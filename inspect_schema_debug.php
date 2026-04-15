<?php
require_once 'config.php';
$stmt = $conn->query("DESCRIBE scheduled_appointments");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($rows);
echo "</pre>";

$stmt = $conn->query("SELECT * FROM scheduled_appointments WHERE id = 6");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo "<pre>Row 6: ";
print_r($row);
echo "</pre>";
?>