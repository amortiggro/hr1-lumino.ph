<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    // Fix empty status to 'pending'
    $stmt = $conn->prepare("UPDATE onboarding_details SET verification_status = 'pending' WHERE verification_status = '' OR verification_status IS NULL");
    $stmt->execute();

    echo "Fixed " . $stmt->rowCount() . " records with empty status.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>