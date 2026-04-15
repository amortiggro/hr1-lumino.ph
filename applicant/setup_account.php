<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config.php';
require_once '../helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if already setup
$stmt = $conn->prepare("SELECT is_setup FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

if ($user && $user['is_setup'] == 1) {
    header("Location: dashboard.php");
    exit();
}

$response = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $middlename = trim($_POST['middlename']);
    $suffix = trim($_POST['suffix']);
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $address = trim($_POST['address']);

    $stmt = $conn->prepare("UPDATE users SET 
        middlename = :middlename, 
        suffix = :suffix, 
        gender = :gender, 
        dob = :dob, 
        address = :address, 
        is_setup = 1 
        WHERE id = :id");

    try {
        $stmt->execute([
            ':middlename' => $middlename,
            ':suffix' => $suffix,
            ':gender' => $gender,
            ':dob' => $dob,
            ':address' => $address,
            ':id' => $user_id
        ]);

        $_SESSION['is_setup'] = 1;
        header("Location: dashboard.php");
        exit();
    } catch (Exception $e) {
        $response = ['status' => 'error', 'message' => 'Failed to save details: ' . $e->getMessage()];
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Account Setup - <?= htmlspecialchars($sys_name) ?></title>
    <link rel="stylesheet" href="../css/simplebar.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Overpass:ital,wght@0,100;0,200;0,300;0,400;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/feather.css">
    <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
</head>

<body class="light">
    <div class="wrapper vh-100">
        <div class="row align-items-center h-100">
            <div class="col-lg-6 col-md-8 col-10 mx-auto">
                <div class="mx-auto text-center my-4">
                    <h2 class="my-3">Welcome! Let's set up your account</h2>
                    <p class="text-muted">Please provide a few more details to complete your profile.</p>
                </div>

                <div class="card shadow p-4">
                    <?php if ($response): ?>
                        <div class="alert alert-danger"><?= $response['message'] ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="middlename">Middle Name</label>
                                <input type="text" name="middlename" id="middlename" class="form-control">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="suffix">Suffix (e.g. Jr, III)</label>
                                <input type="text" name="suffix" id="suffix" class="form-control">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="gender">Gender *</label>
                                <select name="gender" id="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="dob">Date of Birth *</label>
                                <input type="date" name="dob" id="dob" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <label for="address">Complete Address *</label>
                            <textarea name="address" id="address" class="form-control" rows="3" required></textarea>
                        </div>

                        <div class="alert alert-info small mb-4">
                            <i class="fe fe-info mr-2"></i> We adhere to the Data Privacy Act. Your information is used
                            solely for your job applications.
                        </div>

                        <button type="submit" class="btn btn-lg btn-primary btn-block">Complete Setup &rarr;</button>
                    </form>
                </div>
                <p class="mt-5 mb-3 text-muted text-center">© <?= date('Y') ?></p>
            </div>
        </div>
    </div>
    <script src="../js/jquery.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>

</html>