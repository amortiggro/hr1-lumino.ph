<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();

    echo "<h3>Orientation Training Table</h3>";
    $stmt = $conn->query("SELECT * FROM orientation_training");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($data)) {
        echo "Table is empty.";
    } else {
        echo "<pre>";
        print_r($data);
        echo "</pre>";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>