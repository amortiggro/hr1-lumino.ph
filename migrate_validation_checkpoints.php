<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';
try {
    $db = new Database();
    $conn = $db->open();
    $stmt = $conn->query("DESCRIBE onboarding_details");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Columns: " . implode(", ", $columns) . "\n";

    // Check if orientation_status exists
    if (!in_array('orientation_status', $columns)) {
        echo "Adding orientation_status...\n";
        $conn->exec("ALTER TABLE onboarding_details ADD COLUMN orientation_status VARCHAR(20) DEFAULT 'pending'");
    }

    // Check if training_status exists
    if (!in_array('training_status', $columns)) {
        echo "Adding training_status...\n";
        $conn->exec("ALTER TABLE onboarding_details ADD COLUMN training_status VARCHAR(20) DEFAULT 'pending'");
    }

    echo "Migration complete.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>