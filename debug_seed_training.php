<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    // Force update the first user in orientation_training to completed
    echo "Seeding a completed training record...\n";

    // updates the most recent one
    $sql = "UPDATE orientation_training SET training_status = 'completed' LIMIT 1";
    $count = $conn->exec($sql);

    echo "Update executed. Rows affected: " . $count . "\n";

    // Verify
    $stmt = $conn->query("SELECT * FROM orientation_training WHERE training_status = 'completed'");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($data);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>