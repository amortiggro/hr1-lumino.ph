<?php
require_once 'config.php';

$email = "yumel@gmail.com";
$password = "yumel123";
$firstname = "Yumel";
$lastname = "HR";
$role = "hr";

// Hash the password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (firstname, lastname, email, password, role, status) VALUES (:firstname, :lastname, :email, :password, :role, 1)";
$stmt = $conn->prepare($sql);

try {
    $stmt->execute([
        ':firstname' => $firstname,
        ':lastname' => $lastname,
        ':email' => $email,
        ':password' => $hashed_password,
        ':role' => $role
    ]);
    echo "User $email created successfully with password '$password' and role '$role'.<br>";
    echo "You can now login at <a href='index.php'>Login Page</a>";
} catch (PDOException $e) {
    echo "Error creating user: " . $e->getMessage();
}
?>