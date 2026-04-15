<?php
// Test what sign_contract_action.php is returning
$url = 'http://localhost/hr1/applicant/sign_contract_action.php';

// Simulate the POST request
$data = [
    'offer_id' => 5,
    'signature' => 'data:image/png;base64,test'
];

$options = [
    'http' => [
        'header' => "Content-type: application/x-www-form-urlencoded\r\n",
        'method' => 'POST',
        'content' => http_build_query($data)
    ]
];

$context = stream_context_create($options);
$result = @file_get_contents($url, false, $context);

echo "<h3>Raw Response:</h3>";
echo "<pre>";
echo htmlspecialchars($result);
echo "</pre>";

echo "<hr>";
echo "<h3>First 500 characters:</h3>";
echo "<pre>";
echo htmlspecialchars(substr($result, 0, 500));
echo "</pre>";
?>