<?php
require_once 'config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Check for records where job_application_id is still NULL
    $stmt = $conn->query("SELECT id, scheduled_appointment_id FROM onboarding_schedules WHERE job_application_id IS NULL");
    $nulls = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($nulls) . " records with NULL job_application_id.<br>";
    foreach ($nulls as $n) {
        echo "ID: {$n['id']}, ApptID: {$n['scheduled_appointment_id']}<br>";
    }

    // 2. Check for records where job_application_id refers to non-existent job_applications
    $stmt = $conn->query("
        SELECT id, job_application_id 
        FROM onboarding_schedules 
        WHERE job_application_id IS NOT NULL 
        AND job_application_id NOT IN (SELECT id FROM job_applications)
    ");
    $orphans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($orphans) . " records referencing non-existent job applications.<br>";
    foreach ($orphans as $o) {
        echo "ID: {$o['id']}, RefID: {$o['job_application_id']}<br>";
    }

    // 3. Check if any scheduled_appointment_id refers to non-existent appointments (if not null)
    $stmt = $conn->query("
        SELECT id, scheduled_appointment_id 
        FROM onboarding_schedules 
        WHERE scheduled_appointment_id IS NOT NULL 
        AND scheduled_appointment_id NOT IN (SELECT id FROM scheduled_appointments)
    ");
    $orphanedAppts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($orphanedAppts) . " records referencing non-existent appointments.<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>