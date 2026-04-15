<?php
require_once 'config.php';

echo "<h3>Deep Debug: Onboarding Data Visibility</h3>";

// 1. Check HR Query Results directly
echo "<h4>1. Testing HR Query Logic:</h4>";
$sql = "SELECT 
            od.id,
            od.verification_status,
            od.created_at,
            u.firstname,
            u.lastname,
            u.email
        FROM onboarding_details od
        JOIN users u ON od.user_id = u.id";
$stmt = $conn->prepare($sql);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($results)) {
    echo "<p style='color:red;'>HR Query returns ZERO results.</p>";
} else {
    echo "<p style='color:green;'>HR Query returns " . count($results) . " results:</p>";
    foreach ($results as $row) {
        echo "<pre>" . print_r($row, true) . "</pre>";
    }
}

// 2. Check Livvy's specific data
echo "<h4>2. Checking Livvy's Data Chain:</h4>";
$livvy = $conn->query("SELECT * FROM users WHERE firstname LIKE '%Livvy%' OR lastname LIKE '%Molina%'")->fetch(PDO::FETCH_ASSOC);

if (!$livvy) {
    echo "Livvy not found.";
} else {
    $uid = $livvy['id'];
    echo "User ID: $uid<br>";

    $app = $conn->query("SELECT * FROM job_applications WHERE user_id = $uid")->fetch(PDO::FETCH_ASSOC);
    echo "App Status: " . ($app ? $app['status'] : 'None') . "<br>";

    $offer = $conn->query("SELECT * FROM job_offers WHERE job_application_id = " . ($app['id'] ?? 0))->fetch(PDO::FETCH_ASSOC);
    echo "Offer Status: " . ($offer ? $offer['status'] : 'None') . "<br>";

    $od = $conn->query("SELECT * FROM onboarding_details WHERE user_id = $uid")->fetch(PDO::FETCH_ASSOC);
    if ($od) {
        echo "Onboarding Record: FOUND<br>";
        echo "Status: " . $od['verification_status'] . "<br>";
    } else {
        echo "<strong style='color:red;'>Onboarding Record: MISSING</strong><br>";

        // FORCE FIX
        echo "Attempting FORCE FIX...<br>";
        $conn->query("INSERT INTO onboarding_details (user_id, verification_status, created_at) VALUES ($uid, 'pending', NOW())");
        echo "Inserted record.<br>";
    }
}
?>