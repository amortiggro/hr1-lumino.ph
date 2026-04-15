<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin', 'hr']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$appId = $_POST['job_application_id'] ?? 0;
$newStatus = $_POST['status'] ?? '';

if (!$appId || !in_array($newStatus, ['passed', 'failed'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE job_applications SET status = :status WHERE id = :id");
    $result = $stmt->execute([
        ':status' => $newStatus,
        ':id' => $appId
    ]);

    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'Application status updated to ' . ucfirst($newStatus)]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database update failed']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
