<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    echo "--- Users ---\n";
    $stmt = $conn->query("SELECT id, email, CONCAT(firstname, ' ', lastname) as name FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $u) {
        echo "User ID: {$u['id']} | {$u['name']} ({$u['email']})\n";
    }

    echo "\n--- Job Applications ---\n";
    $stmt = $conn->query("SELECT id, user_id, status FROM job_applications");
    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($apps as $a) {
        echo "App ID: {$a['id']} | User ID: {$a['user_id']} | Status: {$a['status']}\n";
    }

    echo "\n--- Onboarding Schedules ---\n";
    $stmt = $conn->query("SELECT DISTINCT job_application_id FROM onboarding_schedules");
    $scheds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "App IDs with Schedules: " . implode(", ", $scheds) . "\n";

    echo "\n--- Onboarding Details ---\n";
    $stmt = $conn->query("SELECT user_id, orientation_status, training_status FROM onboarding_details");
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($details as $d) {
        echo "User ID: {$d['user_id']} | Orientation: {$d['orientation_status']} | Training: {$d['training_status']}\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>