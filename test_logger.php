<?php
// Test if API logging works
$url = 'http://localhost/api/employee_requests_api.php?action=list';

echo "Sending request to: $url\n";
$response = file_get_contents($url);
echo "Response: " . substr($response, 0, 50) . "...\n";
?>