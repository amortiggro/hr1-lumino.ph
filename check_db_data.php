<?php
// Test script to check if there's actual data in the database
require_once 'config.php';
$conn = $pdo->open();

echo "=== DATABASE DATA CHECK ===\n\n";

// Check job_applications
$stmt = $conn->query("SELECT COUNT(*) as total FROM job_applications");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total job_applications: " . $count['total'] . "\n";

// Check job_offers
$stmt = $conn->query("SELECT COUNT(*) as total FROM job_offers");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total job_offers: " . $count['total'] . "\n";

// Check signed offers
$stmt = $conn->query("SELECT COUNT(*) as total FROM job_offers WHERE status = 'signed'");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Signed job_offers: " . $count['total'] . "\n";

// Check jobs
$stmt = $conn->query("SELECT COUNT(*) as total FROM jobs WHERE status = 1");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Active jobs: " . $count['total'] . "\n";

// Check scheduled_appointments
$stmt = $conn->query("SELECT COUNT(*) as total FROM scheduled_appointments");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total scheduled_appointments: " . $count['total'] . "\n";

// Check onboarding_schedules
$stmt = $conn->query("SELECT COUNT(*) as total FROM onboarding_schedules");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total onboarding_schedules: " . $count['total'] . "\n";

echo "\n=== SAMPLE DATA ===\n";

// Show sample job_applications
$stmt = $conn->query("SELECT id, status, applied_at FROM job_applications LIMIT 5");
echo "\nSample job_applications:\n";
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "  ID: {$row['id']}, Status: {$row['status']}, Applied: {$row['applied_at']}\n";
}

echo "\n=== END CHECK ===\n";
