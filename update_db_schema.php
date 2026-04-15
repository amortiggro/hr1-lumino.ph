<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';
try {
    $db = new Database();
    $conn = $db->open();

    // 1. Update scheduled_appointments
    // Check if column exists
    $stmt = $conn->query("SHOW COLUMNS FROM scheduled_appointments LIKE 'interview_type'");
    if ($stmt->rowCount() == 0) {
        $conn->exec("ALTER TABLE scheduled_appointments ADD COLUMN interview_type ENUM('initial', 'final') DEFAULT 'initial' AFTER job_application_id");
        echo "Added interview_type column.<br>";
    }

    // 2. Update job_applications status
    // We need to modify the ENUM
    // Current: 'pending','passed','failed','assigned','scheduled','passed_screening','passed_interview'
    // New: 'pending','passed','failed','assigned','scheduled','passed_screening','passed_interview','scheduled_initial','passed_initial','failed_initial','scheduled_final','passed_final','failed_final','hired','rejected'

    // Note: 'scheduled' might be ambiguous now. We should migrate existing 'scheduled' to 'scheduled_initial'.
    // And 'passed_interview' to 'passed_initial' (or final? assume initial for now if single stage).

    // First, let's just add the new values.
    $conn->exec("ALTER TABLE job_applications MODIFY COLUMN status ENUM(
        'pending','passed','failed','assigned','scheduled','passed_screening','passed_interview',
        'scheduled_initial','passed_initial','failed_initial','scheduled_final','passed_final','failed_final','hired','rejected'
    ) DEFAULT 'pending'");
    echo "Updated job_applications status ENUM.<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>