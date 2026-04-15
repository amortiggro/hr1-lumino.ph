<?php
$_SERVER['HTTP_HOST'] = 'localhost';
require_once 'config.php';

try {
    $db = new Database();
    $conn = $db->open();
    echo "Connected to DB.\n";

    // 1. probation_employees
    $sql1 = "CREATE TABLE IF NOT EXISTS probation_employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        start_date DATE NOT NULL,
        days_left INT DEFAULT 90,
        status ENUM('Active', 'Regular', 'Ended') DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user (user_id)
    )";
    $conn->exec($sql1);
    echo "Table 'probation_employees' created/checked.\n";

    // 2. probation_reviews
    $sql2 = "CREATE TABLE IF NOT EXISTS probation_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        review_day ENUM('30', '60', '90') NOT NULL,
        hr_notes TEXT,
        hr_status ENUM('Pass', 'Fail') DEFAULT 'Pass',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES probation_employees(id) ON DELETE CASCADE,
        UNIQUE KEY unique_review (employee_id, review_day)
    )";
    $conn->exec($sql2);
    echo "Table 'probation_reviews' created/checked.\n";

    // 3. probation_logs
    $sql3 = "CREATE TABLE IF NOT EXISTS probation_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        action VARCHAR(255) NOT NULL,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES probation_employees(id) ON DELETE CASCADE
    )";
    $conn->exec($sql3);
    echo "Table 'probation_logs' created/checked.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>