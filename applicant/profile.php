<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$conn = $pdo->open();
$user_id = $_SESSION['user_id'];

// Fetch current user
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $user = false;
}

// Fallback if user not found in DB (e.g. transient issue) but session exists
if (!$user) {
    $user = [
        'firstname' => $_SESSION['firstname'] ?? '',
        'lastname' => $_SESSION['lastname'] ?? '',
        'email' => $_SESSION['email'] ?? '', // Note: email might not be in session, check login_process.php
        'avatar' => ''
    ];
}

include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">

        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">

                <!-- PAGE HEADER -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h1 class="page-title">My Profile</h1>
                        <p class="text-muted">Manage your account settings</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="card shadow mb-4">
                            <div class="card-header">
                                <strong class="card-title">Profile Picture</strong>
                            </div>
                            <div class="card-body text-center">
                                <div class="avatar avatar-xl mb-3">
                                    <?php
                                    $avatar = !empty($user['avatar']) ? '../uploads/avatars/' . $user['avatar'] : '../assets/avatars/face-1.jpg';
                                    ?>
                                    <img src="<?= $avatar ?>" alt="Avatar" class="avatar-img rounded-circle"
                                        id="avatarPreview" style="width: 150px; height: 150px; object-fit: cover;">
                                </div>
                                <div class="form-group mb-0">
                                    <label for="avatarInput" class="btn btn-outline-primary btn-sm">Change
                                        Picture</label>
                                    <input type="file" id="avatarInput" style="display: none;" accept="image/*">
                                    <p class="small text-muted mt-2">JPG, PNG or GIF. Max 2MB.</p>
                                </div>
                                <div id="uploadStatus" class="mt-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card shadow mb-4">
                            <div class="card-header">
                                <strong class="card-title">Profile Details</strong>
                            </div>
                            <div class="card-body">
                                <?php if (isset($_SESSION['success'])): ?>
                                    <div class="alert alert-success">
                                        <?= $_SESSION['success'];
                                        unset($_SESSION['success']); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($_SESSION['error'])): ?>
                                    <div class="alert alert-danger">
                                        <?= $_SESSION['error'];
                                        unset($_SESSION['error']); ?>
                                    </div>
                                <?php endif; ?>

                                <form action="profile_update.php" method="POST">
                                    <div class="form-row">
                                        <div class="form-group col-md-6">
                                            <label for="firstname">First Name</label>
                                            <input type="text" class="form-control" id="firstname" name="firstname"
                                                value="<?= htmlspecialchars($user['firstname']) ?>" required>
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label for="lastname">Last Name</label>
                                            <input type="text" class="form-control" id="lastname" name="lastname"
                                                value="<?= htmlspecialchars($user['lastname']) ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="email">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            value="<?= htmlspecialchars($user['email']) ?>" required>
                                    </div>

                                    <hr>
                                    <h5 class="mb-3">Change Password</h5>
                                    <p class="text-muted small">Leave blank if you don't want to change your password.
                                    </p>

                                    <div class="form-row">
                                        <div class="form-group col-md-6">
                                            <label for="password">New Password</label>
                                            <input type="password" class="form-control" id="password" name="password"
                                                minlength="6">
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label for="confirm_password">Confirm New Password</label>
                                            <input type="password" class="form-control" id="confirm_password"
                                                name="confirm_password" minlength="6">
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>
    <script>
        $(document).ready(function () {
            $('#avatarInput').change(function () {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        $('#avatarPreview').attr('src', e.target.result);
                    }
                    reader.readAsDataURL(file);

                    const formData = new FormData();
                    formData.append('avatar', file);

                    $('#uploadStatus').html('<span class="text-info small">Uploading...</span>');

                    fetch('../api/update_avatar.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok: ' + response.statusText);
                            }
                            return response.text(); // Get as text first for debugging
                        })
                        .then(text => {
                            console.log('Raw Server Response:', text);
                            try {
                                const data = JSON.parse(text);
                                if (data.success) {
                                    const timestamp = new Date().getTime();
                                    $('#uploadStatus').html('<span class="text-success small">Updated successfully!</span>');
                                    // Update ALL avatar images on the page with cache bursting
                                    $('.avatar-img').attr('src', '../uploads/avatars/' + data.filename + '?t=' + timestamp);
                                    console.log('Avatar updated:', data.filename);
                                } else {
                                    $('#uploadStatus').html('<span class="text-danger small">' + (data.message || 'Error') + '</span>');
                                    console.error('Upload Error Data:', data);
                                }
                            } catch (e) {
                                console.error('JSON Parse Error. Server outputted non-JSON:', text);
                                $('#uploadStatus').html('<span class="text-danger small">Server returned invalid response.</span>');
                 }
                        })
                        .catch(error => {
                            console.error('Fetch Error:', error);
                            $('#uploadStatus').html('<span class="text-danger small">Upload failed: ' + error.message + '</span>');
                        });
                }
            });
        });
    </script>
</body>

</html>