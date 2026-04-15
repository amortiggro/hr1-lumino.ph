<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    echo "<h3>Checking User 15 Data</h3>";

    // Check Users
    $stmt = $conn->query("SELECT * FROM users WHERE id = 15");
    echo "<b>User:</b><pre>" . print_r($stmt->fetch(PDO::FETCH_ASSOC), true) . "</pre>";

    // Check Onboarding Details
    $stmt = $conn->query("SELECT * FROM onboarding_details WHERE user_id = 15");
    echo "<b>Onboarding Details:</b><pre>" . print_r($stmt->fetch(PDO::FETCH_ASSOC), true) . "</pre>";

    // Check Job Applications
    $stmt = $conn->query("SELECT * FROM job_applications WHERE user_id = 15");
    echo "<b>Job Application:</b><pre>" . print_r($stmt->fetch(PDO::FETCH_ASSOC), true) . "</pre>";

    // Check Orientation Training
    $stmt = $conn->query("SELECT * FROM orientation_training WHERE user_id = 15");
    echo "<b>Orientation Training:</b><pre>" . print_r($stmt->fetch(PDO::FETCH_ASSOC), true) . "</pre>";

    echo "<hr><h3>Running Admin Query for 'completed'</h3>";

    $sql = "
        SELECT 
            ja.id as app_id, 
            u.id as user_id, 
            u.firstname, 
            u.lastname, 
            u.email,
            od.verified_at,
            ot.orientation_status,
            ot.training_status,
            (SELECT COUNT(*) FROM onboarding_schedules os WHERE os.job_application_id = ja.id) as schedule_count
        FROM onboarding_details od
        JOIN users u ON od.user_id = u.id
        JOIN job_applications ja ON ja.user_id = u.id
        LEFT JOIN orientation_training ot ON ot.user_id = u.id
        WHERE od.verification_status = 'verified'
        AND ot.training_status = 'completed'
    ";

    $stmt = $conn->query($sql);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<b>Query Result:</b><pre>" . print_r($data, true) . "</pre>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>