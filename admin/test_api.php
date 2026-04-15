<?php
// Bypass authentication to test API response
require_once '../config.php';

// Simulate admin session
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

$conn = $pdo->open();

header('Content-Type: application/json');

// Test the exact queries from the API
$pendingStmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE status NOT IN ('failed', 'rejected', 'hired', 'regular')");
$pendingStmt->execute();
$pendingCount = $pendingStmt->fetchColumn();

$onboardingStmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE status IN ('passed', 'hired', 'passed_screening') OR (status = '' AND id IN (SELECT DISTINCT job_application_id FROM onboarding_schedules))");
$onboardingStmt->execute();
$onboardingCount = $onboardingStmt->fetchColumn();

$jobsStmt = $conn->prepare("SELECT COUNT(*) FROM jobs WHERE status = 1");
$jobsStmt->execute();
$jobsCount = $jobsStmt->fetchColumn();

// Test analytics
$offersStmt = $conn->query("
    SELECT 
        COUNT(*) as total_offers,
        SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed_offers
    FROM job_offers
");
$offerStats = $offersStmt->fetch(PDO::FETCH_ASSOC);
$acceptanceRate = $offerStats['total_offers'] > 0 ? round(($offerStats['signed_offers'] / $offerStats['total_offers']) * 100, 1) : 0;

echo json_encode([
    'pendingCount' => (int) $pendingCount,
    'onboardingCount' => (int) $onboardingCount,
    'jobsCount' => (int) $jobsCount,
    'trainingCount' => 0,
    'analytics' => [
        'acceptanceRate' => $acceptanceRate,
        'avgDaysToHire' => 0
    ],
    'test' => 'success',
    'debug' => [
        'pending_query' => "SELECT COUNT(*) FROM job_applications WHERE status NOT IN ('failed', 'rejected', 'hired', 'regular')",
        'onboarding_query' => "SELECT COUNT(*) FROM job_applications WHERE status IN ('passed', 'hired', 'passed_screening') OR (status = '' AND id IN (SELECT DISTINCT job_application_id FROM onboarding_schedules))"
    ]
], JSON_PRETTY_PRINT);
