<?php
require_once 'config.php';
try {
    $stmt = $conn->query("DESCRIBE scheduled_appointments");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Columns in scheduled_appointments:\n";
    foreach ($columns as $col) {
        echo $col['Field'] . " - " . $col['Type'] . "\n";
    }

    echo "\n--------------------------------\n";

    $stmt2 = $conn->query("DESCRIBE job_applications");
    $columns2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    echo "Columns in job_applications:\n";
    foreach ($columns2 as $col) {
        if ($col['Field'] == 'status')
            echo $col['Field'] . " - " . $col['Type'] . "\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>