<?php
session_start();
require_once 'config.php';
require_once 'helper.php';

$response = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $password = $_POST['password'] ?? '';

    if (isset($_POST['register_final'])) {
        if (!$firstname || !$lastname || !$email || !$password) {
            $response = ['status' => 'error', 'message' => 'All fields are required.'];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response = ['status' => 'error', 'message' => 'Invalid email address.'];
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $response = ['status' => 'error', 'message' => 'Email already exists.'];
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users 
                    (firstname, lastname, email, password, role, is_setup, status, created_at)
                    VALUES (:firstname, :lastname, :email, :password, 'applicant', 0, 1, NOW())");
                $stmt->execute([
                    ':firstname' => $firstname,
                    ':lastname' => $lastname,
                    ':email' => $email,
                    ':password' => $hash
                ]);
                $newUserId = $conn->lastInsertId();

                $_SESSION['user_id'] = $newUserId;
                $_SESSION['fullname'] = $firstname . ' ' . $lastname;
                $_SESSION['firstname'] = $firstname;
                $_SESSION['lastname'] = $lastname;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'applicant';
                $_SESSION['is_setup'] = 0;

                header("Location: applicant/setup_account.php");
                exit();
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Register - <?= htmlspecialchars($sys_name) ?></title>
    <link rel="stylesheet" href="css/simplebar.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Overpass:ital,wght@0,100;0,200;0,300;0,400;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/feather.css">
    <link rel="stylesheet" href="css/app-light.css" id="lightTheme">
    <style>
        .btn-google {
            background: #fff;
            color: #2d2d2d;
            border: 1px solid #d4d2d0;
            font-weight: 600;
            padding: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            border-radius: 4px;
            width: 100%;
            margin-bottom: 20px;
            transition: background 0.2s;
        }

        .btn-google:hover {
            background: #f8f9fa;
            text-decoration: none;
            color: #2d2d2d;
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            color: #767676;
            margin-bottom: 20px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #dee2e6;
        }

        .divider:not(:empty)::before {
            margin-right: .5em;
        }

        .divider:not(:empty)::after {
            margin-left: .5em;
        }

        .step-2 {
            display: none;
        }
    </style>
</head>

<body class="light">
    <div class="wrapper vh-100">
        <div class="row align-items-center h-100">
            <div class="col-lg-4 col-md-6 col-10 mx-auto">
                <div class="mx-auto text-center my-4">
                    <h2 class="my-3">Ready to take the next step?</h2>
                    <p class="text-muted">Create an account or sign in.</p>
                </div>

                <div class="card shadow p-4">
                    <p class="small text-muted mb-4">
                        By clicking any of the 'Continue' options below, you understand and agree to
                        <?= htmlspecialchars($sys_name) ?>'s
                        <a href="#" data-toggle="modal" data-target="#termsModal">Terms</a>. You also acknowledge our
                        <a href="#" data-toggle="modal" data-target="#termsModal">Cookie</a> and
                        <a href="#" data-toggle="modal" data-target="#termsModal">Privacy</a> policies.
                    </p>

                    <a href="auth/google_login.php" class="btn-google">
                        <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" width="18"
                            height="18" alt="Google">
                        Continue with Google
                    </a>

                    <div class="divider">or</div>

                    <?php if ($response): ?>
                        <div class="alert alert-danger"><?= $response['message'] ?></div>
                    <?php endif; ?>

                    <form method="POST" id="registerForm">
                        <div class="step-1">
                            <div class="form-group mb-4">
                                <label for="email">Email address *</label>
                                <input type="email" name="email" id="email" class="form-control form-control-lg"
                                    placeholder="Email address" required autofocus>
                            </div>
                            <button type="button" class="btn btn-lg btn-primary btn-block" id="btnContinue">Continue
                                &rarr;</button>
                        </div>

                        <div class="step-2">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="firstname">First Name *</label>
                                    <input type="text" name="firstname" id="firstname" class="form-control">
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="lastname">Last Name *</label>
                                    <input type="text" name="lastname" id="lastname" class="form-control">
                                </div>
                            </div>
                            <div class="form-group mb-4">
                                <label for="password">Password *</label>
                                <input type="password" name="password" id="password" class="form-control">
                            </div>
                            <input type="hidden" name="register_final" value="1">
                            <button type="submit" class="btn btn-lg btn-primary btn-block">Create Account</button>
                            <button type="button" class="btn btn-link btn-block mt-2 text-muted"
                                id="btnBack">Back</button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <p class="small">
                            Already have an account? <a href="index.php">Login here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terms & Data Privacy</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>We adhere to the Data Privacy Act of 2012. Your data is secure and will only be used for
                        recruitment purposes.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="js/jquery.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#btnContinue').click(function () {
                var email = $('#email').val();
                if (email && email.includes('@')) {
                    $('.step-1').hide();
                    $('.step-2').fadeIn();
                } else {
                    alert('Please enter a valid email address.');
                }
            });

            $('#btnBack').click(function () {
                $('.step-2').hide();
                $('.step-1').fadeIn();
            });
        });
    </script>
</body>

</html>