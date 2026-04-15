<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
require_once '../performance_helper.php';
requireRole(['admin']);

$conn = $pdo->open();
$admin_rating = PerformanceHelper::getAdminRating($conn);

// Fetch all HR - show all, including old (inactive)
$hrStmt = $conn->prepare("
    SELECT MIN(id) as id, TRIM(firstname) as firstname, TRIM(lastname) as lastname 
    FROM users 
    WHERE role = 'hr'
    GROUP BY LOWER(TRIM(firstname)), LOWER(TRIM(lastname))
");
$hrStmt->execute();
$hrList = $hrStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($hrList as $key => $hr) {
    $hrList[$key]['rating'] = PerformanceHelper::getHRRating($conn, $hr['id']);
}

// Fetch all Applicants - show all
$appStmt = $conn->prepare("
    SELECT MIN(u.id) as id, TRIM(u.firstname) as firstname, TRIM(u.lastname) as lastname, MAX(j.title) as job_title
    FROM users u
    LEFT JOIN job_applications ja ON ja.user_id = u.id
    LEFT JOIN jobs j ON j.id = ja.job_id
    WHERE u.role = 'applicant'
    GROUP BY LOWER(TRIM(u.firstname)), LOWER(TRIM(u.lastname))
");
$appStmt->execute();
$appList = $appStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($appList as $key => $app) {
    $appList[$key]['rating'] = PerformanceHelper::getApplicantRating($conn, $app['id']);
}

// Fetch all Admins for individual responsiveness tracking
$adminStmt = $conn->prepare("
    SELECT MIN(id) as id, TRIM(firstname) as firstname, TRIM(lastname) as lastname 
    FROM users 
    WHERE role = 'admin'
    GROUP BY LOWER(TRIM(firstname)), LOWER(TRIM(lastname))
");
$adminStmt->execute();
$adminList = $adminStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($adminList as $key => $adm) {
    $adminList[$key]['rating'] = PerformanceHelper::getAdminRating($conn, $adm['id']);
}

include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php';
        include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <div class="row align-items-center mb-4">
                            <div class="col">
                                <h2 class="h5 page-title">Performance Monitoring</h2>
                                <p class="text-muted">Automated real-time performance ratings for all roles.</p>
                            </div>
                        </div>

                        <!-- Main Cards -->
                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <div class="card shadow border-0 text-center py-5">
                                    <div class="card-body">
                                        <div class="circle circle-lg bg-primary-light mx-auto mb-4">
                                            <i class="fe fe-shield fe-32 text-primary"></i>
                                        </div>
                                        <h6 class="text-muted text-uppercase mb-3 font-weight-bold" style="letter-spacing: 1px;">Admin Speed</h6>
                                        <h1 class="display-3 mb-0 font-weight-bold text-dark"><?= number_format($admin_rating, 1) ?></h1>
                                        <div class="progress mt-4 mx-auto" style="height: 10px; width: 80px; border-radius: 10px;">
                                            <div class="progress-bar bg-primary" style="width: <?= ($admin_rating / 5) * 100 ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-4">
                                <div class="card shadow border-0 text-center py-5">
                                    <div class="card-body">
                                        <div class="circle circle-lg bg-success-light mx-auto mb-4">
                                            <i class="fe fe-user-check fe-32 text-success"></i>
                                        </div>
                                        <h6 class="text-muted text-uppercase mb-3 font-weight-bold" style="letter-spacing: 1px;">Total HRs</h6>
                                        <h1 class="display-3 mb-0 font-weight-bold text-dark"><?= count($hrList) ?></h1>
                                        <p class="text-muted mt-3 mb-0 h5">Workforce Strength</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-4">
                                <div class="card shadow border-0 text-center py-5">
                                    <div class="card-body">
                                        <div class="circle circle-lg bg-info-light mx-auto mb-4">
                                            <i class="fe fe-users fe-32 text-info"></i>
                                        </div>
                                        <h6 class="text-muted text-uppercase mb-3 font-weight-bold" style="letter-spacing: 1px;">Total Applicants</h6>
                                        <h1 class="display-3 mb-0 font-weight-bold text-dark"><?= count($appList) ?></h1>
                                        <p class="text-muted mt-3 mb-0 h5">Active Pipeline</p>
                                    </div>
                                </div>
                            </div>
                        </div> <!-- end cards -->

                        <div class="row mt-4">
                            <!-- Admin Performance Table -->
                            <div class="col-md-12 col-lg-4 mb-4">
                                <div class="card shadow h-100">
                                    <div class="card-header py-3">
                                        <strong class="card-title h5 mb-0">Admin Performance</strong>
                                    </div>
                                    <div class="card-body p-0">
                                        <table class="table table-hover mb-0">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th class="px-4 py-3 border-0">Admin Name</th>
                                                    <th class="py-3 border-0 text-center">Rating</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($adminList as $adm): ?>
                                                    <tr>
                                                        <td class="px-4 py-3 align-middle">
                                                            <div class="d-flex align-items-center">
                                                                <div class="avatar avatar-sm mr-2">
                                                                    <span
                                                                        class="avatar-title rounded-circle bg-secondary-light text-secondary"><?= substr($adm['firstname'], 0, 1) ?></span>
                                                                </div>
                                                                <span
                                                                    class="font-weight-bold h6 mb-0"><?= htmlspecialchars(ucwords($adm['firstname'] . ' ' . $adm['lastname'])) ?></span>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 align-middle text-center">
                                                            <div class="h5 mb-0 badge badge-pill badge-primary px-3 py-2">
                                                                <?= number_format($adm['rating'], 1) ?>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- HR Performance Table -->
                            <div class="col-md-12 col-lg-4 mb-4">
                                <div class="card shadow h-100">
                                    <div class="card-header py-3">
                                        <strong class="card-title h5 mb-0">HR Performance</strong>
                                    </div>
                                    <div class="card-body p-0">
                                        <table class="table table-hover mb-0">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th class="px-4 py-3 border-0">Representative</th>
                                                    <th class="py-3 border-0 text-center">Score</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($hrList as $hr): ?>
                                                    <tr>
                                                        <td class="px-4 py-3 align-middle">
                                                            <div class="d-flex align-items-center">
                                                                <div class="avatar avatar-sm mr-3">
                                                                    <span
                                                                        class="avatar-title rounded-circle bg-success-light text-success"><?= substr($hr['firstname'], 0, 1) ?></span>
                                                                </div>
                                                                <span
                                                                    class="font-weight-bold h6 mb-0"><?= htmlspecialchars(ucwords($hr['firstname'] . ' ' . $hr['lastname'])) ?></span>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 align-middle text-center">
                                                            <div class="h5 mb-0 badge badge-pill badge-success px-3 py-2">
                                                                <?= number_format($hr['rating'], 1) ?>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Applicant Performance Table -->
                            <div class="col-md-12 col-lg-4 mb-4">
                                <div class="card shadow h-100">
                                    <div class="card-header py-3">
                                        <strong class="card-title h5 mb-0">Applicant Performance</strong>
                                    </div>
                                    <div class="card-body p-0">
                                        <table class="table table-hover mb-0">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th class="px-4 py-3 border-0">Applicant</th>
                                                    <th class="py-3 border-0 text-center">Rating</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($appList as $app): ?>
                                                    <tr>
                                                        <td class="px-4 py-3 align-middle"
                                                            title="<?= htmlspecialchars($app['job_title']) ?>">
                                                            <div class="d-flex flex-column">
                                                                <span
                                                                    class="font-weight-bold h6 mb-1"><?= htmlspecialchars(ucwords($app['firstname'] . ' ' . $app['lastname'])) ?></span>
                                                                <span
                                                                    class="text-primary small font-weight-bold"><?= htmlspecialchars(strtoupper($app['job_title'] ?: 'General')) ?></span>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 align-middle text-center">
                                                            <div class="h5 mb-0 badge badge-pill badge-info px-3 py-2">
                                                                <?= number_format($app['rating'], 1) ?>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </main>
    </div>
    <?php include 'footer.php'; ?>
</body>

</html>