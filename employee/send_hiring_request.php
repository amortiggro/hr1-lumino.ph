<?php
require_once '../config.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

$scheduleId = $_POST['schedule_id'] ?? null;
$hrId = $_SESSION['user_id'] ?? null;

if (!$scheduleId || !$hrId) {
    echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    exit;
}

try {
    // Validate schedule + interview result
    $stmt = $conn->prepare("
        SELECT sa.interview_result, sa.hiring_request_sent, u.firstname, u.lastname
        FROM scheduled_appointments sa
        JOIN job_applications ja ON ja.id = sa.job_application_id
        JOIN users u ON u.id = ja.user_id
        WHERE sa.id = ?
    ");
    $stmt->execute([$scheduleId]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$schedule) {
        throw new Exception('Schedule not found.');
    }

    if ($schedule['interview_result'] !== 'passed') {
        throw new Exception('Interview not passed.');
    }

    if ($schedule['hiring_request_sent']) {
        throw new Exception('Hiring request already sent.');
    }

    $conn->beginTransaction();

    // Create hiring request
    $insert = $conn->prepare("
        INSERT INTO hiring_requests (scheduled_appointment_id, requested_by)
        VALUES (?, ?)
    ");
    $insert->execute([$scheduleId, $hrId]);

    // Mark schedule as sent
    $update = $conn->prepare("
        UPDATE scheduled_appointments
        SET hiring_request_sent = 1
        WHERE id = ?
    ");
    $update->execute([$scheduleId]);

    // Notify Admins
    require_once '../notifications_helper.php';
    $applicantName = $schedule['firstname'] . ' ' . $schedule['lastname'];
    notifyAdmins(
        'New Hiring Request',
        "HR requested to hire $applicantName",
        "hiring_requests.php"
    );

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Hiring request sent to admin for review.'
    ]);

} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
