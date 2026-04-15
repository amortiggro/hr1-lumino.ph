<?php
require_once 'config.php';

echo "<h2>Database Tables</h2>";
$stmt = $conn->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "<ul>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ul>";

$checkTables = ['onboarding_schedules', 'orientation_training', 'manual_training_logs', 'job_applications'];

foreach ($checkTables as $table) {
    if (in_array($table, $tables)) {
        echo "<h3>Table: $table</h3>";
        $stmt = $conn->query("DESCRIBE $table");
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            echo "<tr>";
            foreach ($row as $val) {
                echo "<td>" . ($val === null ? 'NULL' : $val) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";

        echo "<h4>Recent Data (Max 5)</h4>";
        $stmt = $conn->query("SELECT * FROM $table LIMIT 5");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($data) {
            echo "<pre>" . print_r($data, true) . "</pre>";
        } else {
            echo "Table is empty.";
        }
    } else {
        echo "<h3>Table: $table (NOT FOUND)</h3>";
    }
}
?>