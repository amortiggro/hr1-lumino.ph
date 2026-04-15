<?php
require_once 'config.php';

echo "<h3>Updating Livvy Molina's Status</h3>";

// Find Livvy Molina
$stmt = $conn->prepare("SELECT id FROM users WHERE firstname LIKE '%Livvy%' AND lastname LIKE '%Molina%'");
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "<p>User not found</p>";
    exit;
}

$userId = $user['id'];
echo "<p>Found user ID: {$userId}</p>";

// Update ALL her job applications to 'Onboarding' status
$stmt = $conn->prepare("UPDATE job_applications SET status = 'Onboarding' WHERE user_id = ?");
$stmt->execute([$userId]);

echo "<p><strong>Updated {$stmt->rowCount()} application(s) to 'Onboarding' status</strong></p>";

// Verify the update
$stmt = $conn->prepare("SELECT id, job_id, status FROM job_applications WHERE user_id = ?");
$stmt->execute([$userId]);
$apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h4>Current Applications:</h4>";
foreach ($apps as $app) {
    echo "<p>App ID: {$app['id']}, Job ID: {$app['job_id']}, Status: <strong>{$app['status']}</strong></p>";
}

echo "<hr>";
echo "<p><strong style='color: green;'>✓ Done! Livvy Molina can now access the onboarding form.</strong></p>";
echo "<p><a href='applicant/onboarding.php'>Go to Onboarding Page</a></p>";
?>