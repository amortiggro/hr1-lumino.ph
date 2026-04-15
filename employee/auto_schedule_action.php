<?php
require_once '../config.php';
require_once '../helpers/SchedulerHelper.php';
require_once '../auth/role_guard.php'; // Ensure user is logged in
requireRole(['hr', 'admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$userId = $_POST['user_id'] ?? null;
$appId = $_POST['app_id'] ?? null;
$email = $_POST['email'] ?? null;
$name = $_POST['name'] ?? null;

if (!$userId || !$appId) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

// Instantiate DB & Helper
$db = new Database();
$conn = $db->open();
$scheduler = new SchedulerHelper($conn);

// Execute
$result = $scheduler->generateItinerary($appId, $userId, $email, $name);

echo json_encode($result);
?>