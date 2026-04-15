<?php
// Direct database check using mysqli (avoiding PDO driver issues)
$host = 'localhost';
$db = 'hr_db';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "=== CHECKING EXISTING DATABASE DATA ===\n\n";

// Check job_applications
$result = $conn->query("SELECT COUNT(*) as total FROM job_applications");
$row = $result->fetch_assoc();
echo "Total job_applications: " . $row['total'] . "\n";

// Check status breakdown
$result = $conn->query("SELECT status, COUNT(*) as count FROM job_applications GROUP BY status");
echo "\nJob Applications by Status:\n";
while ($row = $result->fetch_assoc()) {
    echo "  {$row['status']}: {$row['count']}\n";
}

// Check job_offers
$result = $conn->query("SELECT COUNT(*) as total FROM job_offers");
$row = $result->fetch_assoc();
echo "\nTotal job_offers: " . $row['total'] . "\n";

// Check signed offers
$result = $conn->query("SELECT COUNT(*) as total FROM job_offers WHERE status = 'signed'");
$row = $result->fetch_assoc();
echo "Signed job_offers: " . $row['total'] . "\n";

// Check jobs
$result = $conn->query("SELECT COUNT(*) as total FROM jobs");
$row = $result->fetch_assoc();
echo "\nTotal jobs: " . $row['total'] . "\n";

$result = $conn->query("SELECT COUNT(*) as total FROM jobs WHERE status = 1");
$row = $result->fetch_assoc();
echo "Active jobs (status=1): " . $row['total'] . "\n";

// Check scheduled_appointments
$result = $conn->query("SELECT COUNT(*) as total FROM scheduled_appointments");
$row = $result->fetch_assoc();
echo "\nTotal scheduled_appointments: " . $row['total'] . "\n";

// Check onboarding_schedules
$result = $conn->query("SELECT COUNT(*) as total FROM onboarding_schedules");
$row = $result->fetch_assoc();
echo "Total onboarding_schedules: " . $row['total'] . "\n";

// Sample applications
echo "\n=== SAMPLE JOB APPLICATIONS (First 5) ===\n";
$result = $conn->query("SELECT id, user_id, job_id, status, applied_at FROM job_applications ORDER BY applied_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, User: {$row['user_id']}, Job: {$row['job_id']}, Status: {$row['status']}, Applied: {$row['applied_at']}\n";
}

$conn->close();
echo "\n=== END CHECK ===\n";
