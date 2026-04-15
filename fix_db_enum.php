<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    // 1. Change column to VARCHAR to remove ENUM restriction
    $sql = "ALTER TABLE onboarding_details MODIFY COLUMN verification_status VARCHAR(50) DEFAULT 'pending'";
    $conn->exec($sql);
    echo "Column type changed to VARCHAR.\n";

    // 2. Standardise values
    // 'approved' -> 'verified'
    $sql = "UPDATE onboarding_details SET verification_status = 'verified' WHERE verification_status = 'approved'";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    echo "Updated " . $stmt->rowCount() . " 'approved' to 'verified'.\n";

    // Fix any empty ones again just in case
    $sql = "UPDATE onboarding_details SET verification_status = 'pending' WHERE verification_status = '' OR verification_status IS NULL";
    $conn->exec($sql);
    echo "Fixed empty statuses.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>