<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: ../index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['otp_code']);
    $userId = $_SESSION['temp_user_id'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['two_factor_code'] == $code) {
            if (strtotime($user['two_factor_expires_at']) > time()) {
                // SUCCESS! Clear 2FA temp code
                $conn->prepare("UPDATE users SET two_factor_code = NULL, two_factor_expires_at = NULL WHERE id = ?")->execute([$userId]);

                // Set Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['fullname'] = $user['firstname'] . ' ' . $user['lastname'];
                $_SESSION['lastname'] = $user['lastname'];
                $_SESSION['firstname'] = $user['firstname'];
                $_SESSION['role'] = $user['role'];

                unset($_SESSION['temp_user_id']); // Remove temp session

                // Redirect
                switch ($user['role']) {
                    case 'admin':
                        header("Location: ../admin/dashboard.php");
                        break;
                    case 'hr':
                        header("Location: ../employee/dashboard.php");
                        break;
                    case 'applicant':
                        header("Location: ../job_finder.php");
                        break;
                    default:
                        header("Location: ../index.php");
                }
                exit();
            } else {
                $error = "Code has expired. Please request a new one.";
            }
        } else {
            $error = "Invalid OTP Code.";
        }
    } else {
        $error = "User not found.";
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>2FA Verification</title>
    <link rel="stylesheet" href="../css/simplebar.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Overpass:ital,wght@0,100;0,200;0,300;0,400;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,600;1,700;1,800;1,900&amp;display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/feather.css">
    <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
</head>

<body class="light">
    <div class="wrapper vh-100">
        <div class="row align-items-center h-100 justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow mb-5 d-flex flex-column align-items-center justify-content-center"
                    style="min-height: 400px;">
                    <div class="card-body w-100">
                        <div class="text-center mb-4">
                            <span class="fe fe-shield fe-48 text-primary"></span>
                        </div>
                        <h3 class="text-center mb-4">Verification Required</h3>
                        <p class="text-muted text-center mb-4">Please enter the 6-digit code sent to your email.</p>

                        <?php if ($error): ?>
                            <div class="alert alert-danger text-center"><?= $error ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="form-group mb-4">
                                <label for="otp" class="sr-only">OTP Code</label>
                                <input type="text" id="otp" name="otp_code"
                                    class="form-control form-control-lg text-center"
                                    style="letter-spacing: 5px; font-size: 24px;" maxlength="6" required autofocus
                                    placeholder="• • • • • •">
                            </div>
                            <button class="btn btn-lg btn-primary btn-block" type="submit">Verify Code</button>
                        </form>
                        <div class="mt-4 text-center">
                            <a href="../index.php" class="text-muted"><span class="fe fe-arrow-left mr-1"></span> Back
                                to Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>