<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();

$id = $_POST['id'] ?? null;
$status = $_POST['status'] ?? null;

$allowedStatuses = ['IN PROGRESS', 'COMPLETED'];

if (!$id || !in_array($status, $allowedStatuses)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.'
    ]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE onboarding_schedules
    SET orientation_status = :status
    WHERE id = :id
");
$stmt->execute([
    'status' => $status,
    'id' => $id
]);

echo json_encode([
    'status' => 'success',
    'message' => 'Training status updated.'
]);
