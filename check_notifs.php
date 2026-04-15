<?php
require_once 'config.php';
try {
    $conn = $pdo->open();
    $stmt = $conn->query("SHOW TABLES LIKE 'notifications'");
    $exists = $stmt->rowCount() > 0;
    if ($exists) {
        echo "Table 'notifications' EXISTS.\n";
        $stmt = $conn->query("DESCRIBE notifications");
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        echo "Table 'notifications' DOES NOT EXIST.\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>