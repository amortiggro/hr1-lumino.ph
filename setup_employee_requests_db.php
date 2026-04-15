<?php
require_once 'config.php';

try {
    // Create table
    $sql = "CREATE TABLE IF NOT EXISTS employee_transfer_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        department_name VARCHAR(255) NOT NULL,
        position_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL,
        status ENUM('pending', 'completed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "Table 'employee_transfer_requests' created successfully.<br>";

    // Insert dummy data
    $dummyData = [
        ['Logistics Department', 'Driver', 2],
        ['Marketing Department', 'Graphic Designer', 1],
        ['Sales Department', 'Sales Associate', 3]
    ];

    $stmt = $conn->prepare("INSERT INTO employee_transfer_requests (department_name, position_name, quantity) VALUES (?, ?, ?)");

    foreach ($dummyData as $row) {
        $stmt->execute($row);
    }
    echo "Dummy data inserted successfully.<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>