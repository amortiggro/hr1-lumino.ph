<?php
require_once '../config.php';

require '../vendor/autoload.php';
require_once '../mail_helper.php';
use PHPMailer\PHPMailer\PHPMailer;
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

$conn->beginTransaction();

try {
    $scheduleId = $_POST['scheduled_appointment_id'];
    $result = $_POST['result']; // 'passed', 'hired', 'rejected'
    $interviewType = $_POST['interview_type'] ?? 'initial'; // hidden input

    if (empty($result)) {
        throw new Exception("Final recommendation is required.");
    }

    // MAP RESULT TO DB STATUS
    // If Initial: 'passed' -> 'passed_initial', 'rejected' -> 'failed_initial'
    // If Final: 'hired' -> 'hired', 'rejected' -> 'rejected'

    $appStatus = $result; // Default
    $emailStatus = 'rejected'; // Default for rejection

    if ($interviewType === 'initial') {
        if ($result === 'passed' || $result === 'hired') { // Accept 'hired' as pass for initial if UI sends it
            $result = 'passed'; // Standardize
            $appStatus = 'passed_initial';
            $emailStatus = 'none'; // No email for initial pass (just unlock next stage)
        } else {
            $result = 'rejected';
            $appStatus = 'failed_initial';
            $emailStatus = 'rejected';
        }
    } else { // Final
        if ($result === 'hired' || $result === 'passed') {
            $result = 'hired'; // Standardize
            $appStatus = 'hired';
            $emailStatus = 'approved';
        } else {
            $result = 'rejected';
            $appStatus = 'rejected';
            $emailStatus = 'rejected';
        }
    }

    $steps = $_POST['steps'] ?? [];
    $ratings = $_POST['ratings'] ?? [];

    $hrName = $_SESSION['firstname'] . ' ' . $_SESSION['lastname'] ?? 'HR Team';

    // 1. Fetch Applicant Email
    // 1. Fetch Applicant Email and Job Title
    $stmt = $conn->prepare("
        SELECT u.email, u.firstname, u.lastname, j.title as job_title
        FROM scheduled_appointments sa
        JOIN job_applications ja ON sa.job_application_id = ja.id
        JOIN jobs j ON ja.job_id = j.id
        JOIN users u ON ja.user_id = u.id
        WHERE sa.id = ?
    ");
    $stmt->execute([$scheduleId]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$applicant) {
        throw new Exception("Applicant not found.");
    }

    // 2. Handle File Upload
    $fileName = null;
    if (isset($_FILES['evaluation_file']) && $_FILES['evaluation_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/evaluations/';
        if (!is_dir($uploadDir))
            mkdir($uploadDir, 0777, true);

        $ext = pathinfo($_FILES['evaluation_file']['name'], PATHINFO_EXTENSION);
        $fileName = 'eval_' . $scheduleId . '_' . time() . '.' . $ext;

        if (!move_uploaded_file($_FILES['evaluation_file']['tmp_name'], $uploadDir . $fileName)) {
            throw new Exception("Failed to upload evaluation file.");
        }
    }

    // 3. Send Email Notification (Automatic)
    // Only send if not 'none'
    if ($emailStatus !== 'none') {
        // Since helper captures errors and returns string on failure, we can log it.
        $emailResult = sendHiringDecisionEmail(
            $applicant['email'],
            $applicant['firstname'],
            $applicant['job_title'],
            $emailStatus
        );

        if ($emailResult !== true) {
            // file_put_contents('email_error_log.txt', date('Y-m-d H:i:s') . " - " . $emailResult . "\n", FILE_APPEND);
        }
    }

    // 4. Save evaluation steps
    // Clear old steps for this schedule if re-evaluating
    $conn->prepare("DELETE FROM interview_evaluations WHERE scheduled_appointment_id = ?")->execute([$scheduleId]);

    $stmt = $conn->prepare("
        INSERT INTO interview_evaluations
        (scheduled_appointment_id, step, is_checked, rating, remarks)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($steps as $step => $data) {
        $checked = isset($data['checked']) ? 1 : 0;
        $remarks = $data['remarks'] ?? null;
        $rating = $ratings[$step] ?? 0;
        $stmt->execute([$scheduleId, $step, $checked, $rating, $remarks]);
    }

    // 5. Update interview result and file
    $sql = "UPDATE scheduled_appointments SET interview_result = ?";
    $params = [$result];

    if ($fileName) {
        $sql .= ", evaluation_file = ?";
        $params[] = $fileName;
    }

    $sql .= " WHERE id = ?";
    $params[] = $scheduleId;

    // Debug logging
    file_put_contents('debug_last_eval_attempt.txt', print_r($_POST, true));

    $updateSchedule = $conn->prepare($sql);
    $updateSchedule->execute($params);

    if ($updateSchedule->rowCount() === 0) {
        // Double check if the ID even exists
        $check = $conn->prepare("SELECT id FROM scheduled_appointments WHERE id = ?");
        $check->execute([$scheduleId]);
        if (!$check->fetch()) {
            throw new Exception("CRITICAL ERROR: Schedule ID $scheduleId not found in database.");
        }
        // If it exists but rowCount is 0, it means data was identical (unlikely if result was empty) 
        // OR the update silently failed.
        // Let's assume for now it might be fine, but log it.
        file_put_contents('debug_last_eval_error.txt', "Row count 0 for ID $scheduleId. Result: $result");
    }

    // 6. Update job application status
    $updateApp = $conn->prepare("
        UPDATE job_applications ja
        JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
        SET ja.status = ?
        WHERE sa.id = ?
    ");
    $updateApp->execute([$appStatus, $scheduleId]);

    $conn->commit();

    require_once '../notifications_helper.php';
    notifyAdmins(
        "Interview Evaluated",
        "HR has submitted an evaluation for " . $applicant['firstname'] . " " . $applicant['lastname'] . ". Result: " . ucfirst($result),
        "hiring_requests.php"
    );

    echo json_encode(['status' => 'success']);

} catch (Exception $e) {
    if ($conn->inTransaction())
        $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

