<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load current config
require_once 'config.php';

echo "<h2>Database Import Tool</h2>";

try {
    // 1. Test Connection
    $pdo = new Database();
    $conn = $pdo->open();
    echo "<p style='color:green;'>✅ Database connection successful!</p>";

    // 2. Check for SQL files
    $sqlFiles = ['database/recruitment9_2.sql', 'database/final.sql'];
    $targetFile = '';

    foreach ($sqlFiles as $file) {
        if (file_exists($file)) {
            $targetFile = $file;
            break;
        }
    }

    if (!$targetFile) {
        die("<p style='color:red;'>❌ No SQL files found in database/ folder. Please upload recruitment9_2.sql to that folder.</p>");
    }

    echo "<p>Found SQL file: <b>$targetFile</b></p>";

    // 3. Import logic (Simple version for small-medium files)
    if (isset($_GET['action']) && $_GET['action'] == 'import') {
        $query = file_get_contents($targetFile);

        // REMOVE CREATE DATABASE and USE statements that cause errors on shared hosting
        $query = preg_replace('/CREATE DATABASE.*?;/i', '', $query);
        $query = preg_replace('/USE `.*?`;/i', '', $query);
        $query = preg_replace('/USE .*?;/i', '', $query);

        $conn->exec($query);
        echo "<p style='color:blue;'>🎉 DATABASE IMPORTED SUCCESSFULLY!</p>";
        echo "<p><a href='index.php'>Go to Login Page</a></p>";
    } else {
        echo "<p><a href='?action=import' style='padding:10px; background:blue; color:white; text-decoration:none;'>CLICK HERE TO IMPORT THE DATABASE</a></p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<h3>Check your config.php:</h3>";
    echo "<ul>
            <li>Is the host correct? (Most use 'localhost')</li>
            <li>Is the DB name correct? (Usually looks like: <i>username_dbname</i>)</li>
            <li>Is the DB User correct? (Usually looks like: <i>username_dbuser</i>)</li>
            <li>Is the Password correct?</li>
          </ul>";
}
?>