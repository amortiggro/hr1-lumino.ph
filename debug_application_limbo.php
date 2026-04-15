<?php
require_once 'config.php';

echo "--- Job Applications Status --- \n";
$stmt = $conn->query("SELECT status, assigned_hr, COUNT(*) as count FROM job_applications GROUP BY status, assigned_hr");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Status: " . ($row['status'] ?? 'NULL') . " | Assigned HR: " . ($row['assigned_hr'] ?? 'NULL') . " | Count: " . $row['count'] . "\n";
}

echo "\n--- HR Users --- \n";
$hrStmt = $conn->query("SELECT id, firstname, lastname FROM users WHERE role = 'hr'");
while ($hr = $hrStmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: " . $hr['id'] . " | Name: " . $hr['firstname'] . " " . $hr['lastname'] . "\n";
}

echo "\n--- Recent Applications --- \n";
$recent = $conn->query("SELECT ja.id, ja.status, ja.assigned_hr, u.firstname, u.lastname, j.title FROM job_applications ja JOIN users u ON u.id = ja.user_id JOIN jobs j ON j.id = ja.job_id ORDER BY ja.applied_at DESC LIMIT 5");
while ($r = $recent->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: " . $r['id'] . " | Applicant: " . $r['firstname'] . " " . $r['lastname'] . " | Job: " . $r['title'] . " | Status: " . $r['status'] . " | HR: " . ($r['assigned_hr'] ?? 'NULL') . "\n";
}
?>