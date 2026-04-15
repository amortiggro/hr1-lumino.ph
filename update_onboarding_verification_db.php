<?php
require_once 'config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Add verification status columns to onboarding_details table
    $sql = "ALTER TABLE onboarding_details
            ADD COLUMN IF NOT EXISTS verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
            ADD COLUMN IF NOT EXISTS verified_by INT NULL,
            ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL,
            ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL";

    $conn->exec($sql);
    echo "Added verification columns to 'onboarding_details' table successfully.<br>";

    // Add foreign key for verified_by
    $sql = "ALTER TABLE onboarding_details
            ADD CONSTRAINT fk_verified_by 
            FOREIGN KEY (verified_by) REFERENCES users(id)";

    try {
        $conn->exec($sql);
        echo "Added foreign key constraint successfully.<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key') !== false) {
            echo "Foreign key constraint already exists.<br>";
        } else {
            throw $e;
        }
    }

    echo "<br>Database update completed successfully!";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>