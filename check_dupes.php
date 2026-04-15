<?php
require_once 'config.php';
$conn = $pdo->open();

echo "--- Checking for duplicate names in users table ---\n";
$stmt = $conn->query("
    SELECT firstname, lastname, role, COUNT(*) as count 
    FROM users 
    GROUP BY firstname, lastname, role 
    HAVING count > 1
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Duplicate: {$row['firstname']} {$row['lastname']} ({$row['role']}) - Count: {$row['count']}\n";
}

echo "\n--- Checking for exact rows in Performance Monitoring SQL (Applicants) ---\n";
$appStmt = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, MAX(j.title) as job_title
    FROM users u
    LEFT JOIN job_applications ja ON ja.user_id = u.id
    LEFT JOIN jobs j ON j.id = ja.job_id
    WHERE u.role = 'applicant' AND u.status = 1
    GROUP BY u.id
");
$appStmt->execute();
$appList = $appStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($appList as $app) {
    echo "ID: {$app['id']}, Name: {$app['firstname']} {$app['lastname']}, Job: {$app['job_title']}\n";
}
?>