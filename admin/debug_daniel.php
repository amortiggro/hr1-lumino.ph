<?php
require_once '../config.php';
$sql = "
    SELECT u.firstname, u.lastname, ja.status as app_status, sa.interview_result 
    FROM users u
    JOIN job_applications ja ON ja.user_id = u.id
    LEFT JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
    WHERE u.firstname LIKE 'Daniel%'
";
$stmt = $conn->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($rows);
echo "</pre>";
?>