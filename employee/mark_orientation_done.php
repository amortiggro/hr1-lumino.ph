<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();

$id = $_POST['id'] ?? null;

if (!$id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.'
    ]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE onboarding_schedules
    SET 
        orientation_status = 'DONE',
        admin_approved_date = NOW()
    WHERE id = :id
");

$stmt->execute(['id' => $id]);

echo json_encode([
    'status' => 'success',
    'message' => 'Orientation marked as done.'
]);
