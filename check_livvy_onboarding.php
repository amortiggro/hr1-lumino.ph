<?php
require_once 'config.php';

echo "<h3>Checking Livvy Molina's Onboarding Data</h3>";

// Find Livvy
$stmt = $conn->prepare("SELECT id, firstname, lastname, email FROM users WHERE firstname LIKE '%Livvy%' AND lastname LIKE '%Molina%'");
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "<p style='color:red;'>User not found!</p>";
    exit;
}

$userId = $user['id'];
echo "<p><strong>User Found:</strong> {$user['firstname']} {$user['lastname']} (ID: {$userId})</p>";
echo "<hr>";

// Check job applications
echo "<h4>Job Applications:</h4>";
$stmt = $conn->prepare("SELECT id, job_id, status, applied_at FROM job_applications WHERE user_id = ?");
$stmt->execute([$userId]);
$apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($apps)) {
    echo "<p>No applications found</p>";
} else {
    foreach ($apps as $app) {
        echo "<p>App ID: {$app['id']}, Job ID: {$app['job_id']}, <strong>Status: {$app['status']}</strong>, Applied: {$app['applied_at']}</p>";
    }
}
echo "<hr>";

// Check job offers
echo "<h4>Job Offers:</h4>";
$stmt = $conn->prepare("
    SELECT jo.* 
    FROM job_offers jo
    JOIN job_applications ja ON jo.job_application_id = ja.id
    WHERE ja.user_id = ?
");
$stmt->execute([$userId]);
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($offers)) {
    echo "<p>No job offers found</p>";
} else {
    foreach ($offers as $offer) {
        echo "<p>Offer ID: {$offer['id']}, <strong>Status: {$offer['status']}</strong>, Signed At: {$offer['signed_at']}</p>";
    }
}
echo "<hr>";

// Check onboarding_details
echo "<h4>Onboarding Details:</h4>";
$stmt = $conn->prepare("SELECT * FROM onboarding_details WHERE user_id = ?");
$stmt->execute([$userId]);
$onboarding = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$onboarding) {
    echo "<p style='color:orange;'><strong>NO ONBOARDING RECORD FOUND!</strong></p>";
    echo "<p>Creating initial onboarding record...</p>";

    // Create onboarding record with default verification status
    $stmt = $conn->prepare("
        INSERT INTO onboarding_details (user_id, verification_status, created_at)
        VALUES (?, 'pending', NOW())
    ");
    $stmt->execute([$userId]);

    echo "<p style='color:green;'>✓ Created onboarding record for Livvy Molina</p>";
} else {
    echo "<p>Onboarding ID: {$onboarding['id']}</p>";
    echo "<p>Verification Status: <strong>{$onboarding['verification_status']}</strong></p>";
    echo "<p>Created: {$onboarding['created_at']}</p>";
    if ($onboarding['verified_at']) {
        echo "<p>Verified At: {$onboarding['verified_at']}</p>";
    }
}

echo "<hr>";
echo "<h3 style='color:green;'>✓ Done! Check the HR Onboarding page now.</h3>";
echo "<p><a href='employee/onboarding.php'>Go to HR Onboarding Page</a></p>";
?>