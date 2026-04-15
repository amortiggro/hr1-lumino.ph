<?php
require_once 'config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. ALTER Onboarding Details (Add Full Personal Info)
    // We use a try-catch block for each ALTER specifically to handle cases where columns might already exist
    // MySQL (depending on version) might throw error on duplicate column

    $alterStatements = [
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS current_address TEXT",
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS permanent_address TEXT",
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS birth_date DATE",
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS birth_place VARCHAR(255)",
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS civil_status VARCHAR(50)",
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS gender VARCHAR(20)",
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS nationality VARCHAR(100)",
        "ALTER TABLE onboarding_details ADD COLUMN IF NOT EXISTS mobile_number VARCHAR(20)"
    ];

    foreach ($alterStatements as $sql) {
        try {
            // "IF NOT EXISTS" syntax for ADD COLUMN works in MariaDB 10.2+ and MySQL 8.0+
            // If the server is older, we might need a stored procedure or just catch the error.
            // Simplified approach: Run it, catch error if column exists.
            $conn->exec($sql);
            echo "Executed: " . htmlspecialchars($sql) . "<br>";
        } catch (PDOException $e) {
            // Ignore "Duplicate column name" error (Code 42S21)
            if ($e->getCode() != '42S21') {
                echo "Warning/Error on: " . htmlspecialchars($sql) . " -> " . $e->getMessage() . "<br>";
            } else {
                echo "Skipped (Column exists): " . htmlspecialchars($sql) . "<br>";
            }
        }
    }

    echo "Table 'onboarding_details' updated successfully.<br>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>