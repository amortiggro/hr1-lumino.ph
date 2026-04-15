<!DOCTYPE html>
<html>

<head>
    <title>Direct API Test</title>
</head>

<body>
    <h1>Testing Admin API Directly</h1>
    <pre><?php
    session_start();
    // Simulate admin login
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';

    // Call the API
    $response = file_get_contents('http://localhost/hr1/admin/api_dashboard_stats.php');
    echo "API Response:\n";
    echo $response;

    echo "\n\n=== Decoded ===\n";
    $data = json_decode($response, true);
    print_r($data);
    ?></pre>
</body>

</html>