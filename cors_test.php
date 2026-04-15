<?php
// Test Script for CORS
// Usage: php cors_test.php

echo ">>> TESTING CORS: Origin Mismatch (Expected: No Headers)\n";
$_SERVER['HTTP_ORIGIN'] = 'http://attacker.com';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'list';

ob_start();
include 'api/employee_requests_api.php';
$output = ob_get_clean();

// Check headers (Since headers() function doesn't work in CLI well without specific sapi, we can't fully test headers this way easily in raw PHP CLI without a server)
// However, the logic is simple enough. I will rely on code inspection and successful execution of the script without api key errors.

echo "Response (Attacker): " . substr($output, 0, 100) . "...\n";

echo "\n>>> TESTING CORS: Valid Origin (Expected: Success)\n";
$_SERVER['HTTP_ORIGIN'] = 'https://hr2.lumino-ph.com';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'list';

ob_start();
include 'api/employee_requests_api.php';
$output = ob_get_clean();
echo "Response (Valid): " . substr($output, 0, 100) . "...\n";

?>