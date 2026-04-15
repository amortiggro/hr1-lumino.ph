<?php
require_once '../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic auth check
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
        header("Location: ../index.php");
        exit();
    }

    $id = $_SESSION['user_id'];
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);

    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    try {
        $conn->beginTransaction();

        // 1. Update Profile Info
        $stmt = $conn->prepare("UPDATE users SET firstname = ?, lastname = ?, email = ? WHERE id = ?");
        $stmt->execute([$firstname, $lastname, $email, $id]);

        // 2. Update Password if provided
        if (!empty($password)) {
            if ($password !== $confirm) {
                $_SESSION['error'] = "Passwords do not match.";
                header("Location: profile.php");
                exit();
            }
            if (strlen($password) < 6) {
                $_SESSION['error'] = "Password must be at least 6 characters.";
                header("Location: profile.php");
                exit();
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $id]);
        }

        $conn->commit();

        // Update Session Vars
        $_SESSION['firstname'] = $firstname;
        $_SESSION['lastname'] = $lastname;
        $_SESSION['fullname'] = $firstname . ' ' . $lastname;
        $_SESSION['email'] = $email; // Ensure email is also updated in session

        $_SESSION['success'] = "Profile updated successfully.";

    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
    }

    header("Location: profile.php");
    exit();
}
?>