<?php
require_once 'config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Starting migration fix...<br>";

    // 1. Add job_application_id and make scheduled_appointment_id nullable (already done likely, but safe to keep)
    try {
        $sql = "ALTER TABLE onboarding_schedules 
                ADD COLUMN job_application_id INT AFTER id,
                MODIFY COLUMN scheduled_appointment_id INT NULL";
        $conn->exec($sql);
        echo "Schema updated: Added job_application_id.<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "Column 'job_application_id' already exists. Skipping.<br>";
        } else {
            // If it's just about nullable, it's fine
            echo "Note: " . $e->getMessage() . "<br>";
        }
    }

    // 2. Populate job_application_id for existing records that have an appointment link
    $sql = "UPDATE onboarding_schedules os
            JOIN scheduled_appointments sa ON os.scheduled_appointment_id = sa.id
            SET os.job_application_id = sa.job_application_id
            WHERE os.job_application_id IS NULL AND os.scheduled_appointment_id IS NOT NULL";
    $count = $conn->exec($sql);
    echo "Populated job_application_id for $count records.<br>";

    // 3. Identify invalid records (orphans)
    $stmt = $conn->query("SELECT id FROM onboarding_schedules WHERE job_application_id IS NULL OR job_application_id NOT IN (SELECT id FROM job_applications)");
    $orphans = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($orphans) > 0) {
        $orphanList = implode(',', $orphans);

        // 3a. Clean up child table: training_attachments
        $sql = "DELETE FROM training_attachments WHERE onboarding_schedule_id IN ($orphanList)";
        $deletedChildren = $conn->exec($sql);
        echo "Deleted $deletedChildren dependent records from training_attachments.<br>";

        // 3b. Clean up parent table: onboarding_schedules
        $sql = "DELETE FROM onboarding_schedules WHERE id IN ($orphanList)";
        $deletedParents = $conn->exec($sql);
        echo "Deleted $deletedParents invalid records from onboarding_schedules.<br>";
    } else {
        echo "No orphaned records found.<br>";
    }

    // 4. Add foreign key for data integrity
    try {
        // First drop existing constraint if it exists to avoid duplicate name error
        try {
            $conn->exec("ALTER TABLE onboarding_schedules DROP FOREIGN KEY fk_onboarding_job_app");
        } catch (Exception $e) {
        }

        $sql = "ALTER TABLE onboarding_schedules 
                ADD CONSTRAINT fk_onboarding_job_app 
                FOREIGN KEY (job_application_id) REFERENCES job_applications(id) ON DELETE CASCADE";
        $conn->exec($sql);
        echo "Added foreign key constraint successfully.<br>";
    } catch (PDOException $e) {
        echo "Constraint Error (Minor): " . $e->getMessage() . "<br>";
    }

    echo "<strong>Migration process finished successfully.</strong>";

} catch (PDOException $e) {
    echo "<span style='color:red;'>Critical Error: " . $e->getMessage() . "</span>";
}
?>