<?php
// Test API directly and show any errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config.php';
require_once '../auth/role_guard.php';

echo "Testing API...\n\n";

try {
    // Simulate admin session
    session_start();
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';

    echo "Session set\n";

    // Include the API file
    ob_start();
    include 'api_dashboard_stats.php';
    $output = ob_get_clean();

    echo "API Output:\n";
    echo $output;

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
