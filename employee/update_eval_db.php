<?php
// Standalone DB connection for CLI usage
$host = "localhost";
$db = "recruitment";
$user = "root";
$pass = "";
$charset = "utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $conn = new PDO($dsn, $user, $pass, $options);

    echo "Connected to database: $db\n";

    // Check columns
    $stmt = $conn->query("SHOW COLUMNS FROM interview_evaluations");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('rating', $columns)) {
        echo "Adding 'rating' column...\n";
        $conn->exec("ALTER TABLE interview_evaluations ADD COLUMN rating INT DEFAULT 0 AFTER is_checked");
        echo "Added 'rating' column.\n";
    } else {
        echo "'rating' column exists.\n";
    }

    if (!in_array('recommendation', $columns)) {
        // Technically recommendation is per interview, not per step.
        // But the user requested a unified form.
        // Actually, recommendation "Advance / No" is overall.
        // I should check `scheduled_appointments` for 'interview_result', which covers this (hired/rejected/passed/failed).
        // So I don't need a specific column for recommendation if I map it to interview_result.
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>