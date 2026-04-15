<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

include 'header.php';

$conn = $pdo->open();
$user_id = $_SESSION['user_id'] ?? 0;

// Fetch user's earned badges
$stmt = $conn->prepare("
    SELECT ub.id AS user_badge_id, mb.badge_name, mb.description, mb.icon, ub.awarded_at as created_at
    FROM user_badges ub
    INNER JOIN milestone_badges mb
        ON mb.id = ub.badge_id
    WHERE ub.user_id = :user_id
    ORDER BY ub.awarded_at DESC
");
$stmt->execute(['user_id' => $user_id]);
$badges = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<body class="vertical light">
    <div class="wrapper">
        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">

                <div class="row align-items-center mb-4">
                    <div class="col">
                        <h1 class="h3 mb-1 fw-bold">My Career Badges</h1>
                        <p class="text-muted mb-0">Milestones you've achieved on your professional journey.</p>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card glass-card border-0">
                        <div class="card-header border-0 bg-transparent pt-4 px-4"><strong class="h5 mb-0">Earned
                                Milestones</strong></div>
                        <div class="card-body p-4">
                            <?php if (empty($badges)): ?>
                                <div class="text-center py-5 opacity-50">
                                    <i class="fe fe-award fe-32 mb-3 d-block"></i>
                                    <p class="mb-0">You haven't earned any badges yet.<br>Complete your training and
                                        probation to earn them!</p>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($badges as $b): ?>
                                        <div class="col-md-4 col-sm-6 mb-4">
                                            <div class="card glass-card text-center h-100 border-0 shadow-sm"
                                                style="transition: transform 0.3s ease;">
                                                <div class="card-body p-4">
                                                    <div class="circle circle-lg bg-light-primary text-primary mx-auto mb-3"
                                                        style="width: 64px; height: 64px; line-height: 64px;">
                                                        <?php if (!empty($b['icon'])): ?>
                                                            <i class="<?= htmlspecialchars($b['icon']) ?> fe-24"></i>
                                                        <?php else: ?>
                                                            <i class="fe fe-award fe-24"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <h5 class="font-weight-bold mb-2"><?= htmlspecialchars($b['badge_name']) ?>
                                                    </h5>
                                                    <p class="small text-muted mb-0"><?= htmlspecialchars($b['description']) ?>
                                                    </p>
                                                </div>
                                                <div class="card-footer bg-transparent border-0 pb-4">
                                                    <small class="text-muted">Earned on <span
                                                            class="font-weight-bold"><?= date('M d, Y', strtotime($b['created_at'])) ?></span></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>