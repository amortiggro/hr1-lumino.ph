<?php
require_once 'config.php';
try {
    $stmt = $conn->query("SHOW INDEX FROM scheduled_appointments");
    $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Current Indexes:\n";
    $found = false;
    foreach ($indexes as $idx) {
        echo $idx['Key_name'] . "\n";
        if ($idx['Key_name'] == 'unique_app') {
            $found = true;
        }
    }

    if ($found) {
        $conn->exec("ALTER TABLE scheduled_appointments DROP INDEX unique_app");
        echo "Dropped index unique_app.\n";
    } else {
        echo "Index unique_app not found during check.\n";
    }

    // Add new composite unique index if not exists
    $foundType = false;
    foreach ($indexes as $idx) {
        if ($idx['Key_name'] == 'unique_app_type') {
            $foundType = true;
        }
    }

    if (!$foundType) {
        $conn->exec("ALTER TABLE scheduled_appointments ADD UNIQUE KEY unique_app_type (job_application_id, interview_type)");
        echo "Added new composite index unique_app_type.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>