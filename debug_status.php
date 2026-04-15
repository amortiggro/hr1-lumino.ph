<?php
require_once 'config.php';
try {
    // Check count of all applications
    $stmt = $conn->query("SELECT COUNT(*) as total FROM job_applications");
    $total = $stmt->fetch()['total'];

    // Check distinct statuses
    $stmt = $conn->query("SELECT status, COUNT(*) as count FROM job_applications GROUP BY status");
    $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Total Applications: $total\n";
    echo "Statuses found:\n";
    foreach ($statuses as $s) {
        echo " - " . $s['status'] . ": " . $s['count'] . "\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>