<?php
require_once 'config.php';

echo "<h1>Debug Application Limbo</h1>";

echo "<h2>Job Applications Status</h2>";
$stmt = $conn->query("SELECT status, assigned_hr, COUNT(*) as count FROM job_applications GROUP BY status, assigned_hr");
echo "<table border='1'><tr><th>Status</th><th>Assigned HR</th><th>Count</th></tr>";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr><td>" . ($row['status'] ?? 'NULL') . "</td><td>" . ($row['assigned_hr'] ?? 'NULL') . "</td><td>" . $row['count'] . "</td></tr>";
}
echo "</table>";

echo "<h2>HR Users & Load</h2>";
$hrStmt = $conn->query("SELECT u.id, u.firstname, u.lastname, (SELECT COUNT(*) FROM job_applications ja WHERE ja.assigned_hr = u.id) as load_count FROM users u WHERE u.role = 'hr'");
echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Current Load</th></tr>";
while ($hr = $hrStmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr><td>" . $hr['id'] . "</td><td>" . $hr['firstname'] . " " . $hr['lastname'] . "</td><td>" . $hr['load_count'] . "</td></tr>";
}
echo "</table>";

echo "<h2>Recent Applications</h2>";
$recent = $conn->query("SELECT ja.id, ja.status, ja.assigned_hr, u.firstname, u.lastname, j.title, ja.applied_at FROM job_applications ja JOIN users u ON u.id = ja.user_id JOIN jobs j ON j.id = ja.job_id ORDER BY ja.applied_at DESC LIMIT 10");
echo "<table border='1'><tr><th>ID</th><th>Applicant</th><th>Job</th><th>Status</th><th>HR</th><th>Applied At</th></tr>";
while ($r = $recent->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr><td>" . $r['id'] . "</td><td>" . $r['firstname'] . " " . $r['lastname'] . "</td><td>" . $r['title'] . "</td><td>" . $r['status'] . "</td><td>" . ($r['assigned_hr'] ?? 'NULL') . "</td><td>" . $r['applied_at'] . "</td></tr>";
}
echo "</table>";
?>