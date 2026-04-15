<?php
// Quick test to check Admin API output
session_start();
$_SESSION['user_id'] = 1; // Assuming admin user ID is 1
$_SESSION['role'] = 'admin';

require_once 'config.php';
$conn = $pdo->open();

// Test the analytics queries
echo "=== TESTING ADMIN DASHBOARD API ===\n\n";

// Test Offer Acceptance Rate
$offersStmt = $conn->query("
    SELECT 
        COUNT(*) as total_offers,
        SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed_offers
    FROM job_offers
");
$offerStats = $offersStmt->fetch(PDO::FETCH_ASSOC);
echo "Offer Stats:\n";
print_r($offerStats);
echo "\n";

// Test Average Time to Hire
$timeStmt = $conn->query("
    SELECT AVG(DATEDIFF(jo.signed_at, ja.applied_at)) as avg_days
    FROM job_offers jo
    JOIN job_applications ja ON jo.job_application_id = ja.id
    WHERE jo.status = 'signed'
");
$avgDays = $timeStmt->fetchColumn();
echo "Avg Days to Hire: " . ($avgDays ?: 0) . "\n\n";

// Test basic counts
$pendingStmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE status NOT IN ('passed', 'failed', 'hired', 'rejected')");
$pendingStmt->execute();
echo "Pending Count: " . $pendingStmt->fetchColumn() . "\n";

$onboardingStmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE status IN ('passed', 'hired')");
$onboardingStmt->execute();
echo "Onboarding Count: " . $onboardingStmt->fetchColumn() . "\n";

$jobsStmt = $conn->prepare("SELECT COUNT(*) FROM jobs WHERE status = 1");
$jobsStmt->execute();
echo "Jobs Count: " . $jobsStmt->fetchColumn() . "\n";

echo "\n=== END TEST ===\n";
