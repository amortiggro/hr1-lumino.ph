<?php
require_once 'config.php';

try {
    $conn = $pdo->open();

    $email = 'johnrave3303@gmail.com';
    $password = 'admin123'; // Default password for setup
    $hash = password_hash($password, PASSWORD_DEFAULT);

    // Check if exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "User already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (firstname, lastname, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Rave', 'User', $email, $hash, 'admin', 1]);
        echo "✅ Admin user created successfully!<br>";
        echo "Email: $email<br>";
        echo "Password: $password<br>";
        echo "<a href='index.php'>Go to Login</a>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>