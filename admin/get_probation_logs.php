<?php
ob_start();

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

error_reporting(0);
ini_set('display_errors', 0);
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

$probationId = $_GET['probation_id'] ?? 0;

if (!$probationId) {
    echo json_encode(['status' => 'error', 'message' => 'Missing ID']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->open();

    $stmt = $conn->prepare("
        SELECT action, timestamp 
        FROM probation_logs 
        WHERE employee_id = ? 
        ORDER BY timestamp DESC
    ");
    $stmt->execute([$probationId]);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $logs]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>