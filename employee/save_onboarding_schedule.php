<?php
require_once '../config.php';

$conn = $pdo->open(); // ✅ REQUIRED

$appointmentId = $_POST['scheduled_appointment_id'] ?? null;
$type = $_POST['type'] ?? null;
$date = $_POST['schedule_date'] ?? null;
$time = $_POST['schedule_time'] ?? null;
$location = $_POST['location'] ?? null;
$notes = $_POST['notes'] ?? null;
$orientype = $_POST['schedule_orientation_type'] ?? null;

/* Basic validation */
if (!$appointmentId || !$type || !$date || !$time) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required fields.'
    ]);
    exit;
}

if ($type == "orientation" && $orientype == "") {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please Select Orientation Type.'
    ]);
    exit;
}

/* 🔒 BLOCK UPDATE IF ADMIN APPROVED */
$lockStmt = $conn->prepare("
    SELECT admin_approved
    FROM onboarding_schedules
    WHERE scheduled_appointment_id = :id
      AND type = :type
");
$lockStmt->execute([
    ':id' => $appointmentId,
    ':type' => $type
]);
$row = $lockStmt->fetch(PDO::FETCH_ASSOC);

if ($row && (int) $row['admin_approved'] === 1) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Schedule already approved by admin.'
    ]);
    exit;
}

/* Check if record exists */
// Fetch job_application_id from appointment for data integrity
$jaStmt = $conn->prepare("SELECT job_application_id FROM scheduled_appointments WHERE id = :id");
$jaStmt->execute([':id' => $appointmentId]);
$jobAppId = $jaStmt->fetchColumn();

/* Check if record exists */
$checkStmt = $conn->prepare("
    SELECT id
    FROM onboarding_schedules
    WHERE (scheduled_appointment_id = :id OR job_application_id = :ja_id)
      AND type = :type
");
$checkStmt->execute([
    ':id' => $appointmentId,
    ':ja_id' => $jobAppId,
    ':type' => $type
]);

if ($checkStmt->fetch()) {

    // UPDATE
    $sql = "
        UPDATE onboarding_schedules
        SET schedule_date = :date,
            schedule_time = :time,
            location = :location,
            notes = :notes,
            orientation_type = :orientation_type,
            job_application_id = :job_app_id
        WHERE scheduled_appointment_id = :id
          AND type = :type
    ";

} else {

    // INSERT
    $sql = "
        INSERT INTO onboarding_schedules
        (scheduled_appointment_id, job_application_id, type, orientation_type, schedule_date, schedule_time, location, notes)
        VALUES (:id, :job_app_id, :type, :orientation_type, :date, :time, :location, :notes)
    ";
}

/* Execute save */
$stmt = $conn->prepare($sql);
$stmt->execute([
    ':id' => $appointmentId,
    ':job_app_id' => $jobAppId,
    ':type' => $type,
    ':orientation_type' => ($type == "training") ? NULL : $orientype,
    ':date' => $date,
    ':time' => $time,
    ':location' => $location,
    ':notes' => $notes
]);

echo json_encode([
    'status' => 'success',
    'message' => ucfirst($type) . ' scheduled successfully.'
]);
