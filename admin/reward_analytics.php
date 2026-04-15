<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$conn = $pdo->open();

// Total badges awarded
$totalBadges = $conn->query("SELECT COUNT(*) FROM user_badges")->fetchColumn();

// Fetch employee rewards (badges & probation outcomes)
$employeeRewards = $conn->query("
    SELECT 
        u.id AS user_id,
        CONCAT_WS(' ', u.firstname, u.lastname) AS fullname,
        GROUP_CONCAT(DISTINCT mb.badge_name ORDER BY ub.awarded_at SEPARATOR ', ') AS badges_awarded,
        COUNT(ub.id) AS badges_earned,
        po_latest.outcome AS probation_outcome,
        MAX(ub.awarded_at) AS last_badge_date
    FROM user_badges ub
    INNER JOIN users u ON u.id = ub.user_id
    INNER JOIN milestone_badges mb ON mb.id = ub.badge_id
    LEFT JOIN (
        SELECT po1.user_id, po1.outcome
        FROM (
            SELECT po.*, t.scheduled_appointment_id, sa.job_application_id,
                   u.id AS user_id,
                   ROW_NUMBER() OVER (PARTITION BY u.id ORDER BY po.created_at DESC) AS rn
            FROM probation_outcomes po
            INNER JOIN onboarding_schedules t ON t.id = po.training_id
            INNER JOIN scheduled_appointments sa ON sa.id = t.scheduled_appointment_id
            INNER JOIN job_applications ja ON ja.id = sa.job_application_id
            INNER JOIN users u ON u.id = ja.user_id
        ) po1
        WHERE po1.rn = 1
    ) AS po_latest ON po_latest.user_id = u.id
    GROUP BY u.id, fullname, po_latest.outcome
    ORDER BY last_badge_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch peer recognition history
$peerRecognition = $conn->query("
    SELECT 
        u_rv.id AS reviewer_id,
        CONCAT_WS(' ', u_rv.firstname, u_rv.lastname) AS reviewer_name,
        u.id AS reviewee_id,
        CONCAT_WS(' ', u.firstname, u.lastname) AS reviewee_name,
        pr.review_text,
        pr.rating,
        pr.created_at
    FROM peer_reviews pr
    INNER JOIN users u ON u.id = pr.reviewee_id
    INNER JOIN users u_rv ON u_rv.id = pr.reviewer_id
    ORDER BY pr.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<body class="vertical light">
<div class="wrapper">

    <?php include 'topbar.php'; ?>
    <?php include 'sidebar.php'; ?>

    <main role="main" class="main-content">
        <div class="container-fluid">

            <!-- PAGE HEADER -->
            <div class="row mb-4">
                <div class="col-12">
                    <h1 class="page-title">Reward Analytics</h1>
                    <p class="text-muted">
                        Track employee achievements including badges, probation outcomes, and peer recognition.
                    </p>
                </div>
            </div>

            <!-- OVERVIEW CARDS -->
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <h4>Total Badges Awarded</h4>
                            <h2><?= $totalBadges ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EMPLOYEE REWARDS TABLE -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card card-fill">
                        <div class="card-header">
                            <strong class="card-title">Employee Rewards</strong>
                        </div>
                        <div class="card-body table-responsive">
                            <table class="table table-bordered table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Employee Name</th>
                                        <th>Badges Earned</th>
                                        <th>Badges Awarded</th>
                                        <th>Probation Outcome</th>
                                        <th>Last Badge Awarded</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($employeeRewards)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No rewards found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($employeeRewards as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['fullname']) ?></td>
                                                <td><?= $row['badges_earned'] ?></td>
                                                <td><?= $row['badges_awarded'] ?: '—' ?></td>
                                                <td><?= htmlspecialchars($row['probation_outcome'] ?? '—') ?></td>
                                                <td><?= $row['last_badge_date'] ? date('M d, Y', strtotime($row['last_badge_date'])) : '—' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PEER RECOGNITION TABLE -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card card-fill">
                        <div class="card-header">
                            <strong class="card-title">Peer Recognition History</strong>
                        </div>
                        <div class="card-body table-responsive">
                            <table class="table table-bordered table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Employee (Reviewee)</th>
                                        <th>Reviewer</th>
                                        <th>Rating</th>
                                        <th>Review</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($peerRecognition)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No peer recognition found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($peerRecognition as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['reviewee_name']) ?></td>
                                                <td><?= htmlspecialchars($row['reviewer_name']) ?></td>
                                                <td>
                                                    <?php for($i=1; $i<=5; $i++): ?>
                                                        <i class="fe fe-star <?= $i <= $row['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                                                    <?php endfor; ?>
                                                </td>
                                                <td><?= htmlspecialchars($row['review_text']) ?></td>
                                                <td><?= date('M d, Y h:i A', strtotime($row['created_at'])) ?></td>

                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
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
