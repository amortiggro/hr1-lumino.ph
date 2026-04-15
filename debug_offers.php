<?php
require_once 'config.php';
try {
    $stmt = $conn->prepare("
        SELECT jo.id, jo.status, ja.id as app_id, u.firstname, u.lastname, j.title
        FROM job_offers jo
        JOIN job_applications ja ON jo.job_application_id = ja.id
        JOIN users u ON ja.user_id = u.id
        JOIN jobs j ON ja.job_id = j.id
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Job Offers:\n";
    foreach ($rows as $row) {
        echo "ID: " . $row['id'] . " | AppID: " . $row['app_id'] . " | Name: " . $row['firstname'] . " " . $row['lastname'] . " | Status: " . $row['status'] . "\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>