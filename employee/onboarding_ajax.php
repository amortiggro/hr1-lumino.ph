<?php
// Start output buffering immediately to catch ANY stray output
ob_start();

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

// Suppress errors and clean buffer to ensure valid JSON
error_reporting(0);
ini_set('display_errors', 0);

// Clean the buffer
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

$sql = "SELECT 
            od.id,
            od.verification_status,
            od.created_at,
            u.firstname,
            u.lastname,
            u.email
        FROM onboarding_details od
        JOIN users u ON od.user_id = u.id
        ORDER BY 
            CASE od.verification_status
                WHEN 'reviewing' THEN 1
                WHEN 'pending' THEN 2
                WHEN 'rejected' THEN 3
                WHEN 'verified' THEN 4
            END,
            od.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// DEBUG LOGGING


$data = [];
foreach ($results as $row) {
    $data[] = [
        'id' => $row['id'],
        'applicant_name' => $row['firstname'] . ' ' . $row['lastname'],
        'email' => $row['email'],
        'verification_status' => $row['verification_status'],
        'created_at' => $row['created_at']
    ];
}

echo json_encode(['data' => $data]);
?>