<?php
require_once 'config.php';
try {
    $stmt = $conn->prepare("UPDATE job_applications SET status = 'hired' WHERE id = 14");
    $stmt->execute();
    echo "Applicant 14 updated to 'hired'.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>