<?php
session_start();
require_once 'config.php';

echo "<h2>Diagnosis</h2>";
echo "Session User ID: " . (isset($_SESSION['user_id']) ? "'" . $_SESSION['user_id'] . "'" : "NOT SET") . "<br>";
echo "Session Role: " . (isset($_SESSION['role']) ? $_SESSION['role'] : "NOT SET") . "<br>";

$conn = $pdo->open();

// 1. Check if table exists
$stmt = $conn->query("SHOW TABLES LIKE 'users'");
if ($stmt->fetch()) {
    echo "Table 'users' exists.<br>";
} else {
    echo "Table 'users' DOES NOT EXIST!<br>";
}

// 2. Check columns
$stmt = $conn->query("DESCRIBE users");
echo "<h3>Columns in 'users':</h3><ul>";
while ($row = $stmt->fetch()) {
    echo "<li>" . $row['Field'] . " (" . $row['Type'] . ")</li>";
}
echo "</ul>";

// 3. Try fetching the user
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if ($user) {
        echo "User record found successfully via script.<br>";
        echo "Firstname: " . $user['firstname'] . "<br>";
    } else {
        echo "User record NOT FOUND for ID " . $_SESSION['user_id'] . "<br>";

        // Let's count total users
        $count = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
        echo "Total users in table: $count<br>";

        // Show first 5 users
        $stmt = $conn->query("SELECT id, email, role FROM users LIMIT 5");
        echo "<h3>First 5 users:</h3><ul>";
        while ($u = $stmt->fetch()) {
            echo "<li>ID: " . $u['id'] . " | Email: " . $u['email'] . " | Role: " . $u['role'] . "</li>";
        }
        echo "</ul>";
    }
}
?>