<?php
require_once 'config.php';

echo "<h3>Fixing Missing Onboarding Records</h3>";

// 1. Find all users who have signed a contract (job_offers.status = 'signed')
//    but DO NOT have a record in onboarding_details.
$sql = "
    SELECT 
        u.id as user_id, 
        u.firstname, 
        u.lastname, 
        u.email,
        jo.id as offer_id,
        jo.signed_at
    FROM users u
    JOIN job_applications ja ON u.id = ja.user_id
    JOIN job_offers jo ON ja.id = jo.job_application_id
    LEFT JOIN onboarding_details od ON u.id = od.user_id
    WHERE jo.status = 'signed' 
    AND od.id IS NULL
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$orphans = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($orphans)) {
    echo "<p style='color:green;'>All signed applicants have onboarding records. No fixes needed.</p>";
} else {
    echo "<p>Found <strong>" . count($orphans) . "</strong> applicants with signed contracts but missing onboarding records:</p>";
    echo "<ul>";

    foreach ($orphans as $orphan) {
        echo "<li>{$orphan['firstname']} {$orphan['lastname']} (ID: {$orphan['user_id']}) - Signed: {$orphan['signed_at']}</li>";

        // Fix it: Create the missing record
        $insert = $conn->prepare("
            INSERT INTO onboarding_details (user_id, verification_status, created_at)
            VALUES (?, 'pending', NOW())
        ");

        if ($insert->execute([$orphan['user_id']])) {
            echo " -> <strong style='color:green;'>FIXED: Onboarding record created.</strong><br>";

            // Also ensure the job application status is correct (just in case)
            $updateApp = $conn->prepare("UPDATE job_applications SET status = 'Onboarding' WHERE user_id = ? AND status != 'Onboarding'");
            $updateApp->execute([$orphan['user_id']]);
        } else {
            echo " -> <strong style='color:red;'>FAILED to create record.</strong><br>";
        }
    }
    echo "</ul>";
}

echo "<hr>";
echo "<p><a href='employee/onboarding.php'>Go to HR Onboarding Verification</a></p>";
?>