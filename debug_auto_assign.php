<?php
require 'config.php';

echo "<h2>Testing HR Auto-Assignment Logic</h2>";

try {
    // 1. Check HRs and their current counts
    echo "<h3>Current HR Workloads:</h3>";
    $stmt = $conn->query("
        SELECT u.id, u.firstname, u.lastname, 
            (SELECT COUNT(*) FROM job_applications ja WHERE ja.assigned_hr = u.id) as current_count
        FROM users u
        WHERE u.role = 'hr'
    ");
    $hrs = $stmt->fetchAll();

    if (empty($hrs)) {
        echo "No HRs found in the system!<br>";
    } else {
        echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Current Count</th></tr>";
        foreach ($hrs as $hr) {
            echo "<tr>";
            echo "<td>" . $hr['id'] . "</td>";
            echo "<td>" . $hr['firstname'] . " " . $hr['lastname'] . "</td>";
            echo "<td>" . $hr['current_count'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // 2. Run the selection logic
    echo "<h3>Simulation Result:</h3>";
    $hrQuery = $conn->query("
        SELECT u.id, u.firstname
        FROM users u
        WHERE u.role = 'hr'
          AND (SELECT COUNT(*) FROM job_applications ja WHERE ja.assigned_hr = u.id) < 5
        LIMIT 1
    ");

    if ($availableHr = $hrQuery->fetch()) {
        echo "Success! Found available HR: ID " . $availableHr['id'] . " (" . $availableHr['firstname'] . ")";
    } else {
        echo "No available HR found (All full or no HRs).";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>