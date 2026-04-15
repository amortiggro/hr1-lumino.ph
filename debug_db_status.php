<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    $stmt = $conn->prepare("SELECT id, user_id, verification_status FROM onboarding_details");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Total Records: " . count($results) . "\n";
    foreach ($results as $row) {
        $status = $row['verification_status'];
        echo "ID: " . $row['id'] .
            " | UserID: " . $row['user_id'] .
            " | Status: [" . ($status === null ? 'NULL' : $status) . "] " .
            " | Type: " . gettype($status) . "\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>