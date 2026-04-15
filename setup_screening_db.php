<?php
require 'config.php';

try {
    echo "Adding screening columns to job_applications table...\n";

    // Check if columns exist
    $check = $conn->query("SHOW COLUMNS FROM job_applications LIKE 'screening_score'");
    if (!$check->fetch()) {
        $conn->exec("ALTER TABLE job_applications ADD COLUMN screening_score INT DEFAULT 0");
        echo "Added 'screening_score' column.\n";
    } else {
        echo "'screening_score' column already exists.\n";
    }

    $check = $conn->query("SHOW COLUMNS FROM job_applications LIKE 'screening_feedback'");
    if (!$check->fetch()) {
        $conn->exec("ALTER TABLE job_applications ADD COLUMN screening_feedback TEXT DEFAULT NULL");
        echo "Added 'screening_feedback' column.\n";
    } else {
        echo "'screening_feedback' column already exists.\n";
    }

    echo "Database update completed successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>