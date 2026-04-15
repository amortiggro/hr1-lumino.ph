<?php
require_once '../config.php';

header('Content-Type: application/json');

$appId = $_POST['job_application_id'] ?? null;
$hrId  = $_POST['hr_id'] ?? null;

if (!$appId || !$hrId) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request'
    ]);
    exit;
}

// Check HR assignment count
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM job_applications
    WHERE assigned_hr = :hr
");
$stmt->execute([':hr' => $hrId]);

if ($stmt->fetchColumn() >= 5) {
    echo json_encode([
        'status' => 'error',
        'message' => 'This HR already has 5 assigned applicants.'
    ]);
    exit;
}

// Assign HR
$stmt = $conn->prepare("
    UPDATE job_applications
    SET assigned_hr = :hr,
        status = 'assigned'
    WHERE id = :id
");

$stmt->execute([
    ':hr' => $hrId,
    ':id' => $appId
]);

echo json_encode([
    'status' => 'success'
]);
