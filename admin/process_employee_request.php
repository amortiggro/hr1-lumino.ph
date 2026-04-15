<?php
require_once '../config.php';
require_once '../auth/role_guard.php';

// Ensure POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit(json_encode(['success' => false, 'message' => 'Invalid request']));
}

$id = $_POST['id'] ?? null;
$user_id = $_POST['user_id'] ?? null;

if (!$id || !$user_id) {
    exit(json_encode(['success' => false, 'message' => 'Missing Request ID or Employee ID']));
}

try {
    // Start transaction
    $conn->beginTransaction();

    // Update request status
    $stmt = $conn->prepare("UPDATE employee_transfer_requests SET status = 'completed', transferred_user_id = ? WHERE id = ?");
    $stmt->execute([$user_id, $id]);

    // Fetch User Details for Logistics 2
    $userStmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        require_once '../logistics_helper.php';
        sendToLogistics2($user);

        // Remove user from local database as they are now in a different department/system
        $delParams = [$user_id];
        $delStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $delStmt->execute($delParams);
    }

    $conn->commit();

    echo json_encode(['success' => true, 'message' => 'Employee transferred successfully']);
} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>