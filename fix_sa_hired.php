<?php
require_once 'config.php';
try {
    $stmt = $conn->prepare("UPDATE scheduled_appointments SET interview_result = 'hired' WHERE job_application_id = 14");
    $stmt->execute();
    echo "SA for App 14 updated to 'hired'.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>