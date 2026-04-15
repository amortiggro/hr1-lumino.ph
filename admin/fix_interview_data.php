<?php
require_once '../config.php';

try {
    // Sync interview_result from job_applications status if it's currently empty
    $sql = "
        UPDATE scheduled_appointments sa
        JOIN job_applications ja ON sa.job_application_id = ja.id
        SET sa.interview_result = ja.status
        WHERE (sa.interview_result IS NULL OR sa.interview_result = '')
        AND ja.status IN ('hired', 'passed', 'rejected', 'failed')
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $count = $stmt->rowCount();
    echo "Fixed $count records. Data integrity restored.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>