<?php
require_once 'config.php';
try {
    $conn = $pdo->open();
    $stmt = $conn->query("SELECT id, firstname, lastname, email, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2>Registered Users on Live Server</h2>";
    if (empty($users)) {
        echo "<p style='color:red;'>❌ NO USERS FOUND! The database is empty. Please run db_import_tool.php first.</p>";
    } else {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
        foreach ($users as $u) {
            echo "<tr>";
            echo "<td>" . $u['id'] . "</td>";
            echo "<td>" . $u['firstname'] . " " . $u['lastname'] . "</td>";
            echo "<td>" . $u['email'] . "</td>";
            echo "<td>" . $u['role'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ ERROR: " . $e->getMessage() . "</p>";
}
?>