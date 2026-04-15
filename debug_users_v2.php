<?php
require_once 'config.php';
// $conn is already opened in config.php

echo "--- All Users Analysis ---\n";
$stmt = $conn->query("SELECT id, firstname, lastname, role, status FROM users");
$all = $stmt->fetchAll();

foreach ($all as $u) {
    echo sprintf(
        "ID: %d | Role: %s | Status: %s | Name: [%s %s] | Hex: %s %s\n",
        $u['id'],
        $u['role'],
        $u['status'],
        $u['firstname'],
        $u['lastname'],
        bin2hex($u['firstname']),
        bin2hex($u['lastname'])
    );
}

echo "\n--- Searching for specific users ---\n";
foreach (['Yumel', 'Harry', 'Mangawang'] as $search) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE firstname LIKE ? OR lastname LIKE ?");
    $stmt->execute(["%$search%", "%$search%"]);
    $found = $stmt->fetchAll();
    echo "Search '$search': " . count($found) . " found\n";
    foreach ($found as $f) {
        echo " - Found: {$f['firstname']} {$f['lastname']} (ID: {$f['id']}, Role: {$f['role']})\n";
    }
}
?>