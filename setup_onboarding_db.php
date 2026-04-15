<?php
require_once 'config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Onboarding Details (Bank Info, IDs, Emergency Contact)
    $sql = "CREATE TABLE IF NOT EXISTS onboarding_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        sss_number VARCHAR(50),
        tin_number VARCHAR(50),
        philhealth_number VARCHAR(50),
        pagibig_number VARCHAR(50),
        bank_name VARCHAR(100),
        bank_account_number VARCHAR(50),
        emergency_contact_name VARCHAR(100),
        emergency_contact_phone VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $conn->exec($sql);
    echo "Table 'onboarding_details' created successfully.<br>";

    // 2. Manual Training Logs (Physical events, e-signatures)
    $sql = "CREATE TABLE IF NOT EXISTS manual_training_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        date_conducted DATETIME NOT NULL,
        duration_hours DECIMAL(4, 2),
        location VARCHAR(255),
        trainer_name VARCHAR(100),
        status ENUM('Present', 'Absent', 'Completed', 'Failed') DEFAULT 'Completed',
        evidence_file VARCHAR(255), -- Path to photo/scan
        signature_data LONGTEXT, -- E-signature of applicant
        created_by INT NOT NULL, -- HR/Supervisor ID
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $conn->exec($sql);
    echo "Table 'manual_training_logs' created successfully.<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>