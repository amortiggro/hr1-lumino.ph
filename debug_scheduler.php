<?php
require_once 'config.php';

try {
    echo "<h1>Scheduler Debug</h1>";

    // 1. Check all Onboarding candidates
    $stmt = $conn->query("SELECT id, user_id, status FROM job_applications WHERE status = 'Onboarding'");
    $onboarding = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Onboarding Candidates: " . count($onboarding) . "</h3>";
    print_r($onboarding);

    // 2. Check users
    $stmt = $conn->query("SELECT id, firstname, lastname FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Total Users: " . count($users) . "</h3>";

    // 3. Check Onboarding Details
    $stmt = $conn->query("SELECT id, user_id FROM onboarding_details");
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Onboarding Details Records: " . count($details) . "</h3>";
    print_r($details);

    // 4. Run the actual JOIN query from scheduler
    $sql = "
        SELECT ja.id, ja.user_id, u.firstname, u.lastname, od.id as details_id
        FROM job_applications ja
        JOIN users u ON ja.user_id = u.id
        JOIN onboarding_details od ON od.user_id = u.id
        WHERE ja.status = 'Onboarding'
    ";
    $stmt = $conn->query($sql);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Join Query Results: " . count($results) . "</h3>";
    print_r($results);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>