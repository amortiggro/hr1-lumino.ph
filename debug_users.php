<?php
require_once 'config.php';
$conn = $pdo->open();

echo "--- Role/Status Distribution ---\n";
$stmt = $conn->query("SELECT role, status, COUNT(*) as count FROM users GROUP BY role, status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Role: {$row['role']}, Status: {$row['status']}, Count: {$row['count']}\n";
}

echo "\n--- Applicants without Applications ---\n";
$stmt = $conn->query("
    SELECT u.id, u.firstname, u.lastname 
    FROM users u 
    LEFT JOIN job_applications ja ON ja.user_id = u.id 
    WHERE u.role = 'applicant' AND ja.id IS NULL
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}, Name: {$row['firstname']} {$row['lastname']}\n";
}

echo "\n--- HR without assigned applicants ---\n";
$stmt = $conn->query("
    SELECT u.id, u.firstname, u.lastname 
    FROM users u 
    LEFT JOIN job_applications ja ON ja.assigned_hr = u.id 
    WHERE u.role = 'hr' AND ja.id IS NULL
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}, Name: {$row['firstname']} {$row['lastname']}\n";
}
?>