<?php
function sendToLogistics2($user)
{
    $url = 'http://log2.lumino-ph.com/Lumino-log2/api/v1/users.php';

    // Prepare data
    // Assuming the other system expects typical user fields.
    // We map our fields to likely expectations.
    $data = [
        'firstname' => $user['firstname'],
        'lastname' => $user['lastname'],
        'email' => $user['email'],
        'role' => $user['role'], // We might need to map this if roles differ, but sending raw is safest for now
        // 'password' => 'default123', // Do we need to send a password? Better to let them handle or send a temp one.
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Timeout to prevent hanging our app if their server is down
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    // Logging (Optional: for debugging)
    // file_put_contents(__DIR__ . '/logistics_api.log', date('Y-m-d H:i:s') . " - Code: $httpCode - Resp: $response - Err: $error\n", FILE_APPEND);

    return ['code' => $httpCode, 'response' => $response, 'error' => $error];
}
?>