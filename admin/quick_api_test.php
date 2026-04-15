<?php
// Quick API test
require_once '../config.php';
require_once '../auth/role_guard.php';

// Simulate admin session
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

// Capture any output
ob_start();
include 'api_dashboard_stats.php';
$response = ob_get_clean();

header('Content-Type: text/plain');
echo "=== API TEST RESULT ===\n\n";

// Check if it's valid JSON
$data = json_decode($response, true);
if ($data !== null) {
    echo "✅ SUCCESS! API returns valid JSON\n\n";
    echo "Pending Count: " . ($data['pendingCount'] ?? 'N/A') . "\n";
    echo "Onboarding Count: " . ($data['onboardingCount'] ?? 'N/A') . "\n";
    echo "Jobs Count: " . ($data['jobsCount'] ?? 'N/A') . "\n";
    echo "Acceptance Rate: " . ($data['analytics']['acceptanceRate'] ?? 'N/A') . "%\n\n";
    echo "Full JSON:\n" . json_encode($data, JSON_PRETTY_PRINT);
} else {
    echo "❌ FAILED! API returned invalid JSON\n\n";
    echo "Response:\n" . $response;
}
