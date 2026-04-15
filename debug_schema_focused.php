<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    echo "<h3>Scheduled Appointments</h3>";
    $stmt = $conn->query("SHOW COLUMNS FROM scheduled_appointments");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

    echo "<h3>Job Applications Status</h3>";
    $stmt = $conn->query("SHOW COLUMNS FROM job_applications LIKE 'status'");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>