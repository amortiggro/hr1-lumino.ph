<?php
// Start output buffering immediately to catch ANY stray output
ob_start();

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

// Suppress errors and clean buffer to ensure valid JSON
error_reporting(0);
ini_set('display_errors', 0);

// Clean the buffer
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT 
            od.id,
            od.verification_status,
            od.created_at,
            od.verified_at,
            u.firstname,
            u.lastname,
            u.email,
            CONCAT(v.firstname, ' ', v.lastname) as verified_by_name
        FROM onboarding_details od
        JOIN users u ON od.user_id = u.id
        LEFT JOIN users v ON od.verified_by = v.id";

if (!empty($statusFilter)) {
    $sql .= " WHERE od.verification_status = :status";
}

$sql .= " ORDER BY 
            CASE od.verification_status
                WHEN 'pending' THEN 1
                WHEN 'rejected' THEN 2
                WHEN 'verified' THEN 3
            END,
            od.created_at DESC";

$stmt = $conn->prepare($sql);

if (!empty($statusFilter)) {
    $stmt->bindParam(':status', $statusFilter);
}

$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach ($results as $row) {
    $data[] = [
        'id' => $row['id'],
        'applicant_name' => $row['firstname'] . ' ' . $row['lastname'],
        'email' => $row['email'],
        'verification_status' => $row['verification_status'],
        'created_at' => $row['created_at'],
        'verified_by_name' => $row['verified_by_name'],
        'verified_at' => $row['verified_at']
    ];
}

echo json_encode(['data' => $data]);
?>