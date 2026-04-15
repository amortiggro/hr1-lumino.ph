<?php
session_start();
require_once __DIR__ . '/../config.php';

$tr = (isset($_POST['tr']) && $_POST['tr'] != "") ? "?tr=apply" : "";

$email = trim($_POST['email']);
$password = $_POST['password'];

$sql = "SELECT id, firstname, lastname, email, password, role, is_setup
        FROM users
        WHERE email = :email AND status = 1
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {

    // --- DIRECT LOGIN ---
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['fullname'] = $user['firstname'] . ' ' . $user['lastname'];
    $_SESSION['lastname'] = $user['lastname'];
    $_SESSION['firstname'] = $user['firstname'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['is_setup'] = $user['is_setup'];

    // Redirect
    switch ($user['role']) {
        case 'admin':
            header("Location: ../admin/dashboard.php");
            break;
        case 'hr':
            header("Location: ../employee/dashboard.php");
            break;
        case 'applicant':
            if ($user['is_setup'] == 0) {
                header("Location: ../applicant/setup_account.php");
            } else {
                header("Location: ../job_finder.php");
            }
            break;
        default:
            header("Location: ../index.php");
    }
    exit();


} else {
    $_SESSION['error'] = 'Invalid email or password';
    header("Location: ../index.php"); // Redirect back to login
    exit();
}
?>