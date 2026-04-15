<?php
require_once '../config.php';
require_once '../mail_helper.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

$appId = $_POST['job_application_id'] ?? null;
$date = $_POST['schedule_date'] ?? null;
$time = $_POST['schedule_time'] ?? null;
$location = $_POST['schedule_location'] ?? null;
$notes = $_POST['notes'] ?? '';

if (!$appId || !$date || !$time || !$location) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required fields'
    ]);
    exit;
}

try {
    $interviewType = $_POST['interview_type'] ?? 'initial';

    // 1️⃣ Save appointment
    $stmt = $conn->prepare("
        INSERT INTO scheduled_appointments
        (job_application_id, schedule_date, schedule_time, schedule_location, notes, interview_type)
        VALUES (:app, :d, :t, :l, :n, :itype)
    ");
    $stmt->execute([
        ':app' => $appId,
        ':d' => $date,
        ':t' => $time,
        ':l' => $location,
        ':n' => $notes,
        ':itype' => $interviewType
    ]);

    // 2️⃣ Update application status
    $status = ($interviewType === 'final') ? 'scheduled_final' : 'scheduled_initial';

    $conn->prepare("
        UPDATE job_applications
        SET status = :status
        WHERE id = :id
    ")->execute([':status' => $status, ':id' => $appId]);

    // 3️⃣ Fetch applicant email
    $stmt = $conn->prepare("
        SELECT u.email, u.firstname, u.lastname
        FROM job_applications ja
        JOIN users u ON ja.user_id = u.id
        WHERE ja.id = :id
    ");
    $stmt->execute([':id' => $appId]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$applicant) {
        throw new Exception('Applicant not found');
    }

    // 4️⃣ Send email
    sendInterviewNotification(
        $applicant['email'],
        $applicant['firstname'] . ' ' . $applicant['lastname'],
        $date,
        $time,
        $location,
        $notes
    );

    echo json_encode(['status' => 'success']);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
