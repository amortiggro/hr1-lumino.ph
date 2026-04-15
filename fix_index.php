<?php
require_once 'config.php';
try {
    // Drop the old unique index
    $conn->exec("ALTER TABLE scheduled_appointments DROP INDEX unique_app");
    echo "Dropped index unique_app.\n";

    // Add new composite unique index
    $conn->exec("ALTER TABLE scheduled_appointments ADD UNIQUE KEY unique_app_type (job_application_id, interview_type)");
    echo "Added new composite index unique_app_type.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>