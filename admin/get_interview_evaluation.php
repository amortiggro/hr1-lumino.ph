<?php
require_once '../config.php';

$appointment_id = $_GET['id'];

// 1. Get the application_id and applicant name
$appStmt = $conn->prepare("
    SELECT ja.id, u.firstname, u.lastname 
    FROM job_applications ja
    JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
    JOIN users u ON u.id = ja.user_id
    WHERE sa.id = ?
");
$appStmt->execute([$appointment_id]);
$appData = $appStmt->fetch(PDO::FETCH_ASSOC);

if (!$appData) {
    echo json_encode(['error' => 'Application not found']);
    exit;
}

$application_id = $appData['id'];
$name = $appData['firstname'] . ' ' . $appData['lastname'];

// 2. Fetch all appointments for this application
$schedStmt = $conn->prepare("
    SELECT id, interview_type, interview_result, evaluation_file, schedule_date, schedule_time, schedule_location
    FROM scheduled_appointments
    WHERE job_application_id = ?
    ORDER BY schedule_date ASC, schedule_time ASC
");
$schedStmt->execute([$application_id]);
$appointments = $schedStmt->fetchAll(PDO::FETCH_ASSOC);

$stages = [];

foreach ($appointments as $appt) {
    // 3. Fetch evaluations for each appointment
    $evalStmt = $conn->prepare("
        SELECT step, is_checked, rating, remarks
        FROM interview_evaluations
        WHERE scheduled_appointment_id = ?
    ");
    $evalStmt->execute([$appt['id']]);

    $steps = [];
    while ($evalRow = $evalStmt->fetch(PDO::FETCH_ASSOC)) {
        $steps[$evalRow['step']] = [
            'checked' => (bool) $evalRow['is_checked'],
            'rating' => (int) $evalRow['rating'], // Note: Admin might need rating too if available in DB
            'remarks' => $evalRow['remarks']
        ];
    }

    $stages[] = [
        'appointment_id' => $appt['id'],
        'type' => $appt['interview_type'] ?: 'initial',
        'result' => $appt['interview_result'],
        'file' => $appt['evaluation_file'],
        'date' => $appt['schedule_date'],
        'time' => $appt['schedule_time'],
        'location' => $appt['schedule_location'],
        'steps' => $steps
    ];
}

echo json_encode([
    'name' => $name,
    'stages' => $stages
]);
