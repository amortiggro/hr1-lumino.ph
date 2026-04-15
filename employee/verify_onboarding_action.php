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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $action = $_POST['action'] ?? '';


    $hrId = $_SESSION['user_id'];

    if (empty($id) || empty($action)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
        exit;
    }

    try {
        if ($action === 'verify') {
            $stmt = $conn->prepare("
                UPDATE onboarding_details 
                SET verification_status = 'verified',
                    verified_by = ?,
                    verified_at = NOW(),
                    rejection_reason = NULL
                WHERE id = ?
            ");
            $stmt->execute([$hrId, $id]);

            // --- PROBATION TRIGGER START ---
            // 1. Get user_id from onboarding_details
            $stmtUser = $conn->prepare("SELECT user_id FROM onboarding_details WHERE id = ?");
            $stmtUser->execute([$id]);
            $userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);
            $userId = $userRow['user_id'] ?? 0;

            if ($userId) {
                // 2. Start Probation (Day 1)
                // Use ON DUPLICATE KEY UPDATE to handle re-verification safely
                $stmtProb = $conn->prepare("
                    INSERT INTO probation_employees (user_id, start_date, days_left, status) 
                    VALUES (?, CURDATE(), 90, 'Active')
                    ON DUPLICATE KEY UPDATE 
                        start_date = CURDATE(), 
                        days_left = 90, 
                        status = 'Active'
                ");
                $stmtProb->execute([$userId]);

                // 3. Log the action
                // We need the probation_employees.id for the log
                $stmtGetProbId = $conn->prepare("SELECT id FROM probation_employees WHERE user_id = ?");
                $stmtGetProbId->execute([$userId]);
                $probRow = $stmtGetProbId->fetch(PDO::FETCH_ASSOC);
                $probId = $probRow['id'] ?? 0;

                if ($probId) {
                    $stmtLog = $conn->prepare("INSERT INTO probation_logs (employee_id, action) VALUES (?, 'Probation Started Automatically upon Verification')");
                    $stmtLog->execute([$probId]);
                }
            }
            // --- PROBATION TRIGGER END ---

            require_once '../notifications_helper.php';
            sendNotification(
                $userId,
                "Onboarding Verified",
                "Your onboarding documents have been verified. You are now officially on probation.",
                "onboarding.php"
            );

            echo json_encode(['status' => 'success', 'message' => 'Onboarding information verified successfully']);
        } elseif ($action === 'reject') {
            $reason = $_POST['reason'] ?? '';

            if (empty($reason)) {
                echo json_encode(['status' => 'error', 'message' => 'Rejection reason is required']);
                exit;
            }

            // Get user_id for notification (if not fetched yet)
            if (!isset($userId)) {
                $stmtUser = $conn->prepare("SELECT user_id FROM onboarding_details WHERE id = ?");
                $stmtUser->execute([$id]);
                $userId = $stmtUser->fetchColumn();
            }

            $stmt = $conn->prepare("
                UPDATE onboarding_details 
                SET verification_status = 'rejected',
                    verified_by = ?,
                    verified_at = NOW(),
                    rejection_reason = ?
                WHERE id = ?
            ");
            $stmt->execute([$hrId, $reason, $id]);

            require_once '../notifications_helper.php';
            sendNotification(
                $userId,
                "Onboarding Rejected",
                "Your onboarding documents were rejected. Reason: $reason",
                "onboarding.php"
            );

            echo json_encode(['status' => 'success', 'message' => 'Onboarding information rejected']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>