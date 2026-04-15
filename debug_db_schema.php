<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    $stmt = $conn->prepare("DESCRIBE onboarding_details");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($columns as $col) {
        echo str_pad($col['Field'], 20) .
            str_pad($col['Type'], 20) .
            str_pad($col['Null'], 10) . "\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>