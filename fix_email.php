<?php
require 'config.php';

try {
    // Fix typo from gmsil -> gmail for ID 8
    $stmt = $conn->prepare("UPDATE users SET email = 'yumel@gmail.com' WHERE id = 8");
    $stmt->execute();

    // Also ensuring no whitespace
    $stmt = $conn->prepare("UPDATE users SET email = TRIM(email)");
    $stmt->execute();

    echo "Fixed email for User ID 8 (yumel@gmail.com) and trimmed all emails.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>