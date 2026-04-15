<?php
// Check what status values actually exist
require_once 'config.php';
$conn = $pdo->open();

header('Content-Type: text/plain');

echo "=== ACTUAL STATUS VALUES IN DATABASE ===\n\n";

// Job applications statuses
echo "Job Application Statuses:\n";
$stmt = $conn->query("SELECT DISTINCT status FROM job_applications ORDER BY status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $status = $row['status'] ?: '(empty/null)';
    echo "  - '$status'\n";
}

// Job offers statuses
echo "\nJob Offer Statuses:\n";
$stmt = $conn->query("SELECT DISTINCT status FROM job_offers ORDER BY status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  - '{$row['status']}'\n";
}

// Scheduled appointments statuses
echo "\nScheduled Appointment Statuses:\n";
$stmt = $conn->query("SELECT DISTINCT status FROM scheduled_appointments WHERE status IS NOT NULL ORDER BY status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  - '{$row['status']}'\n";
}

// Interview results
echo "\nInterview Results:\n";
$stmt = $conn->query("SELECT DISTINCT interview_result FROM scheduled_appointments WHERE interview_result IS NOT NULL ORDER BY interview_result");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  - '{$row['interview_result']}'\n";
}

// Onboarding schedule statuses
echo "\nOnboarding Schedule Statuses:\n";
$stmt = $conn->query("SELECT DISTINCT orientation_status FROM onboarding_schedules WHERE orientation_status IS NOT NULL ORDER BY orientation_status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  - '{$row['orientation_status']}'\n";
}

echo "\n=== END ===\n";
