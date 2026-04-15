<?php
require_once 'config.php';
$conn = $pdo->open();

echo "--- Job Application Status Distribution ---\n";
$stmt = $conn->query("SELECT status, COUNT(*) as count FROM job_applications GROUP BY status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Status: [{$row['status']}] - Count: {$row['count']}\n";
}

echo "\n--- Total Users by Role ---\n";
$stmt = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Role: [{$row['role']}] - Count: {$row['count']}\n";
}

echo "\n--- Most Recent Application Date ---\n";
$stmt = $conn->query("SELECT MAX(applied_at) FROM job_applications");
echo "Max Date: " . $stmt->fetchColumn() . "\n";
?>