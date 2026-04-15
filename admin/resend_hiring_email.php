<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
require_once '../mail_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$scheduleId = $_POST['id'] ?? null;

if (!$scheduleId) {
    echo json_encode(['success' => false, 'message' => 'Schedule ID is required.']);
    exit;
}

try {
    // 1. Fetch Schedule & Applicant Details
    // We need the result (hired/rejected/passed/failed) to determine the email content.
    // 'passed' -> 'approved' logic is handled here or in the helper.
    // Note: In save_interview_evaluation.php, 'hired' maps to 'approved' for the email helper.

    $stmt = $conn->prepare("
        SELECT sa.id, sa.job_application_id, sa.schedule_date, 
               u.email, u.firstname, u.lastname, 
               j.title as job_title,
               sa.interview_result
        FROM scheduled_appointments sa
        JOIN job_applications ja ON sa.job_application_id = ja.id
        JOIN users u ON ja.user_id = u.id
        LEFT JOIN jobs j ON ja.job_id = j.id
        WHERE sa.id = ?
    ");
    $stmt->execute([$scheduleId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new Exception("Interview record not found.");
    }

    if (empty($row['interview_result'])) {
        throw new Exception("No interview result recorded yet.");
    }

    // Map result to email status
    // The helper expects 'approved' or 'rejected'.
    // Typically: 'hired' or 'passed' -> 'approved', 'failed' or 'rejected' -> 'rejected'
    $status = $row['interview_result'];
    $emailStatus = ($status === 'hired' || $status === 'passed') ? 'approved' : 'rejected';

    $fullName = $row['firstname'] . ' ' . $row['lastname'];
    $position = $row['job_title'] ?? 'Applicant';

    // 2. Send Email
    $result = sendHiringDecisionEmail($row['email'], $fullName, $position, $emailStatus);

    if ($result === true) {
        echo json_encode(['success' => true, 'message' => 'Email notification sent successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Email failed: ' . $result]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>