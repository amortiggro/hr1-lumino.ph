<?php
// Temporarily bypass auth to test if API works without it
require_once '../config.php';

// Start session manually
session_start();

// TEMPORARILY set admin session for testing
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

header('Content-Type: application/json');

$conn = $pdo->open();

// Run the exact same queries as the API
$pendingStmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE status NOT IN ('failed', 'rejected', 'hired', 'regular')");
$pendingStmt->execute();
$pendingCount = $pendingStmt->fetchColumn();

$onboardingStmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE status IN ('passed', 'hired', 'passed_screening') OR (status = '' AND id IN (SELECT DISTINCT job_application_id FROM onboarding_schedules))");
$onboardingStmt->execute();
$onboardingCount = $onboardingStmt->fetchColumn();

$jobsStmt = $conn->prepare("SELECT COUNT(*) FROM jobs WHERE status = 1");
$jobsStmt->execute();
$jobsCount = $jobsStmt->fetchColumn();

$offersStmt = $conn->query("SELECT COUNT(*) as total_offers, SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed_offers FROM job_offers");
$offerStats = $offersStmt->fetch(PDO::FETCH_ASSOC);
$acceptanceRate = $offerStats['total_offers'] > 0 ? round(($offerStats['signed_offers'] / $offerStats['total_offers']) * 100, 1) : 0;

echo json_encode([
    'success' => true,
    'pendingCount' => (int) $pendingCount,
    'onboardingCount' => (int) $onboardingCount,
    'trainingCount' => 0,
    'jobsCount' => (int) $jobsCount,
    'analytics' => [
        'acceptanceRate' => $acceptanceRate,
        'avgDaysToHire' => 0
    ],
    'summary' => [
        'today' => 0,
        'yesterday' => 0,
        'thisWeek' => 0,
        'lastWeek' => 0
    ],
    'trends' => [],
    'hiringStats' => [],
    'recruiterLoads' => [],
    'message' => 'Bypass API - Session manually set'
], JSON_PRETTY_PRINT);
