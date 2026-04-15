<?php
require 'config.php';
try {
    $stmt = $conn->query("SELECT id, firstname, lastname, email, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    foreach ($users as $u) {
        echo "<tr>";
        echo "<td>" . $u['id'] . "</td>";
        echo "<td>" . $u['firstname'] . " " . $u['lastname'] . "</td>";
        echo "<td>[" . $u['email'] . "]</td>"; // Brackets to see if empty or whitespace
        echo "<td>" . $u['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo $e->getMessage();
}
?>