<?php
require_once 'config.php';
try {
    $stmt = $conn->prepare("SELECT * FROM scheduled_appointments WHERE job_application_id = 18");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Appointments for App ID 18:\n";
    print_r($rows);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>