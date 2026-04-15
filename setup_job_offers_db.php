<?php
require_once 'config.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS job_offers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        job_application_id INT NOT NULL,
        salary_offer DECIMAL(10, 2) NOT NULL,
        contract_text TEXT NULL,
        signature_data LONGTEXT NULL,
        status ENUM('pending', 'sent', 'accepted', 'rejected', 'signed') DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        signed_at DATETIME NULL,
        FOREIGN KEY (job_application_id) REFERENCES job_applications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    $conn->exec($sql);
    echo "Table 'job_offers' created successfully (or already exists).";
} catch (PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
?>