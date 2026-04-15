<?php
// Simple logging API test - no auth required
require_once '../config.php';

// Force output
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    $conn = $pdo->open();

    // Test queries
    $stmt = $conn->query("SELECT COUNT(*) FROM job_applications WHERE status NOT IN ('failed', 'rejected', 'hired', 'regular')");
    $pending = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM job_applications WHERE status IN ('passed', 'hired', 'passed_screening') OR (status = '' AND id IN (SELECT DISTINCT job_application_id FROM onboarding_schedules))");
    $onboarding = $stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM jobs WHERE status = 1");
    $jobs = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'pendingCount' => (int) $pending,
        'onboardingCount' => (int) $onboarding,
        'jobsCount' => (int) $jobs,
        'message' => 'API working - no auth check'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
