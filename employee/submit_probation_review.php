<?php
ob_start();
require_once '../config.php';
require_once '../auth/role_guard.php';
require_once '../mail_helper.php';
requireRole(['hr']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$id = $_POST['probation_id'] ?? 0; // probation_employees.id
$reviewDay = $_POST['review_day'] ?? '';
$notes = trim($_POST['hr_notes'] ?? '');
$status = $_POST['hr_status'] ?? 'Pass'; // Pass/Fail
$action = $_POST['action'] ?? 'Continue'; // Continue, Regular, End

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'System Error: Missing Probation ID. Please refresh and try again.']);
    exit;
}
if (!$notes) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter notes locally before submitting.']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->open();

    // 1. Insert Review
    $stmtReview = $conn->prepare("
        INSERT INTO probation_reviews (employee_id, review_day, hr_notes, hr_status)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE hr_notes = VALUES(hr_notes), hr_status = VALUES(hr_status)
    ");
    $stmtReview->execute([$id, $reviewDay, $notes, $status]);

    // 2. Update Employee Status if specific action taken
    if ($action === 'Regular') {
        $stmtUpdate = $conn->prepare("UPDATE probation_employees SET status = 'Regular' WHERE id = ?");
        $stmtUpdate->execute([$id]);

        $stmtLog = $conn->prepare("INSERT INTO probation_logs (employee_id, action) VALUES (?, 'Promoted to Regular Status')");
        $stmtLog->execute([$id]);

        // FETCH USER FOR EMAIL
        $stmtUser = $conn->prepare("
            SELECT u.email, u.firstname, u.lastname 
            FROM probation_employees pe
            JOIN users u ON pe.user_id = u.id
            WHERE pe.id = ?
        ");
        $stmtUser->execute([$id]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            require_once '../mail_helper.php';
            $fullName = $user['firstname'] . ' ' . $user['lastname'];
            try {
                sendProbationOutcomeEmail($user['email'], $fullName, 'Regularization', $notes);
            } catch (Exception $e) {
                // Log error but don't fail the transaction
                error_log("Failed to send regularization email: " . $e->getMessage());
            }
        }

    } elseif ($action === 'End') {
        $stmtUpdate = $conn->prepare("UPDATE probation_employees SET status = 'Ended' WHERE id = ?");
        $stmtUpdate->execute([$id]);

        $stmtLog = $conn->prepare("INSERT INTO probation_logs (employee_id, action) VALUES (?, 'Probation Ended/Failed')");
        $stmtLog->execute([$id]);

        // OPTIONAL: Send Offboarding Email? User only asked for Regularize.

    } else {
        // Just log the review
        $stmtLog = $conn->prepare("INSERT INTO probation_logs (employee_id, action) VALUES (?, ?)");
        $stmtLog->execute([$id, "Completed $reviewDay-Day Review ($status)"]);
    }

    // Notify Admins
    require_once '../notifications_helper.php';
    // Fetch name if not already fetched (e.g. if action was not Regular)
    if (!isset($fullName)) {
        $stmtUser = $conn->prepare("
            SELECT u.firstname, u.lastname 
            FROM probation_employees pe
            JOIN users u ON pe.user_id = u.id
            WHERE pe.id = ?
        ");
        $stmtUser->execute([$id]);
        $uInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);
        $fullName = $uInfo ? ($uInfo['firstname'] . ' ' . $uInfo['lastname']) : 'Employee';
    }

    notifyAdmins(
        "Probation Review Submitted",
        "Probation review for $fullName submitted. Status: $status. Recommendation: $action",
        "probation_review.php"
    );

    echo json_encode(['status' => 'success', 'message' => 'Review submitted successfully']);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>