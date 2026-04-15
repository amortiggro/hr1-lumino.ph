<?php
require_once '../config.php';

try {
    // Change ENUM to VARCHAR to allow 'hired' and 'rejected'
    $sql = "ALTER TABLE scheduled_appointments MODIFY COLUMN interview_result VARCHAR(50) NULL";
    $conn->exec($sql);
    echo "Schema updated successfully. interview_result is now VARCHAR(50).";

    // Now re-run the data fix for Daniel
    $sqlFix = "
        UPDATE scheduled_appointments sa
        JOIN job_applications ja ON sa.job_application_id = ja.id
        SET sa.interview_result = ja.status
        WHERE (sa.interview_result IS NULL OR sa.interview_result = '')
        AND ja.status IN ('hired', 'passed', 'rejected', 'failed')
    ";
    $stmt = $conn->prepare($sqlFix);
    $stmt->execute();
    echo "<br>Data fix applied. Rows updated: " . $stmt->rowCount();

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>