<?php
session_start();
require_once 'config.php';

echo "<h3>Session Debug</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['user_id'])) {
    $conn = $pdo->open();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    echo "<h3>User Data Debug</h3>";
    if ($user) {
        echo "<pre>";
        print_r($user);
        echo "</pre>";
    } else {
        echo "<p style='color:red;'>User record NOT FOUND in 'users' table for ID: " . $_SESSION['user_id'] . "</p>";

        // Check if user exists in another table maybe?
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "<h4>Tables in DB:</h4><ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    }
} else {
    echo "<p style='color:red;'>Session 'user_id' is NOT SET.</p>";
}
?>