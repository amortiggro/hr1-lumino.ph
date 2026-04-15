<?php
/**
 * Script: fix_or_create_globaluserdb.php
 * Purpose: Ensure GlobalUserDB exists, remove duplicates, enforce unique usernames
 * Usage: Upload to hosting and run once via browser
 */

// ---------- DATABASE CONFIG ----------
$host = 'localhost';          // use localhost if running on hosting server
$db   = 'hr1_recruitment';    // your database name
$user = 'hr1_rave';           // your database username
$pass = '123';   // your database password
$charset = 'utf8mb4';

// ---------- CONNECT ----------
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "Connected to database.<br>";
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// ---------- STEP 1: Check if table exists ----------
$tableCheck = $pdo->query("SHOW TABLES LIKE 'GlobalUserDB'")->fetch();
if (!$tableCheck) {
    echo "GlobalUserDB does not exist. Creating table...<br>";

    $createTableSQL = "
        CREATE TABLE GlobalUserDB (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(255) NOT NULL,
            password VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $pdo->exec($createTableSQL);
    echo "GlobalUserDB created successfully.<br>";
} else {
    echo "GlobalUserDB exists.<br>";
}

// ---------- STEP 2: Find duplicates ----------
$sql = "SELECT username, COUNT(*) as count
        FROM GlobalUserDB
        GROUP BY username
        HAVING count > 1";
$stmt = $pdo->query($sql);
$duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$duplicates) {
    echo "No duplicates found.<br>";
} else {
    echo "Found duplicates:<br>";
    foreach ($duplicates as $dup) {
        echo "- " . $dup['username'] . " appears " . $dup['count'] . " times<br>";

        // Get all IDs for this username
        $stmt2 = $pdo->prepare("SELECT id FROM GlobalUserDB WHERE username = ? ORDER BY id ASC");
        $stmt2->execute([$dup['username']]);
        $ids = $stmt2->fetchAll(PDO::FETCH_COLUMN);

        // Keep first ID, delete rest
        $keep = array_shift($ids);
        if (!empty($ids)) {
            $ids_to_delete = implode(',', $ids);
            $pdo->exec("DELETE FROM GlobalUserDB WHERE id IN ($ids_to_delete)");
            echo "Deleted duplicates for username: " . $dup['username'] . "<br>";
        }
    }
}

// ---------- STEP 3: Add UNIQUE constraint ----------
try {
    $pdo->exec("ALTER TABLE GlobalUserDB ADD UNIQUE (username)");
    echo "Uniqueness enforced on username.<br>";
} catch (PDOException $e) {
    echo "Unique constraint may already exist: " . $e->getMessage() . "<br>";
}

echo "<br> Script completed. phpMyAdmin should now open without errors.";
?>