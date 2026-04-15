<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

header('Content-Type: application/json');

$sql = "SELECT 
            jo.*,
            u.firstname, u.lastname,
            j.title as job_title
        FROM job_offers jo
        JOIN job_applications ja ON jo.job_application_id = ja.id
        JOIN users u ON ja.user_id = u.id
        JOIN jobs j ON ja.job_id = j.id
        ORDER BY jo.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach ($results as $row) {
    $data[] = [
        'id' => $row['id'],
        'applicant_name' => $row['firstname'] . ' ' . $row['lastname'],
        'job_title' => $row['job_title'],
        'salary_offer' => $row['salary_offer'],
        'offer_status' => $row['status'],
        'created_at' => $row['created_at'],
        'signed_at' => $row['signed_at']
    ];
}

echo json_encode(['data' => $data]);
?>