<?php
require_once '../config.php';
require_once '../auth/role_guard.php'; // Ensure user is logged in
requireRole(['hr', 'admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$appId = $_POST['app_id'] ?? null;
$type = $_POST['type'] ?? null; // 'orientation' or 'training'
$status = $_POST['status'] ?? 'completed';

if (!$appId || !in_array($type, ['orientation', 'training'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->open();

    // Get User ID from App ID
    $stmt = $conn->prepare("SELECT user_id FROM job_applications WHERE id = ?");
    $stmt->execute([$appId]);
    $app = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$app) {
        throw new Exception("Application not found");
    }

    $userId = $app['user_id'];

    // Map type to column
    // Map type to column
    $column = ($type === 'orientation') ? 'orientation_status' : 'training_status';

    // Upsert into orientation_training
    // stored procedure or ON DUPLICATE KEY UPDATE is cleaner
    $stmt = $conn->prepare("
        INSERT INTO orientation_training (user_id, $column) 
        VALUES (?, ?) 
        ON DUPLICATE KEY UPDATE $column = VALUES($column)
    ");
    $stmt->execute([$userId, $status]);

    echo json_encode(['success' => true, 'message' => ucfirst($type) . " marked as " . $status]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>