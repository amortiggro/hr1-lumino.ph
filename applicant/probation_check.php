<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$conn = $pdo->open();

// Get current applicant's user ID
$applicant_id = $_SESSION['user_id'];

// Fetch training IDs assigned to this applicant
$stmt = $conn->prepare("
    SELECT t.id AS training_id, t.schedule_date, CONCAT_WS(' ', u.firstname, u.lastname) AS fullname
    FROM onboarding_schedules t
    INNER JOIN scheduled_appointments sa ON sa.id = t.scheduled_appointment_id
    INNER JOIN job_applications ja ON ja.id = sa.job_application_id
    INNER JOIN users u ON u.id = ja.user_id
    WHERE t.type = 'training' AND t.orientation_status = 'COMPLETED' AND u.id = :applicant_id
    ORDER BY t.schedule_date DESC
");
$stmt->execute(['applicant_id' => $applicant_id]);
$trainings = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

                <div class="row mb-4">
                    <div class="col-12">
                        <h1 class="page-title">Your Probation Checklist</h1>
                        <p class="text-muted">Here are the checklist items assigned to you by HR. Follow these to
                            complete your probation requirements.</p>
                    </div>
                </div>

                <?php if (empty($trainings)): ?>
                    <div class="col-12">
                        <div class="card card-fill">
                            <div class="card-body text-center text-muted">
                                No probation checklist available yet.
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($trainings as $training): ?>
                        <?php
                        // Fetch checklist items for this training
                        $checkStmt = $conn->prepare("
                            SELECT item_text
                            FROM probation_checklist
                            WHERE training_id = :training_id
                            ORDER BY id ASC
                        ");
                        $checkStmt->execute(['training_id' => $training['training_id']]);
                        $items = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
                        ?>
                        <div class="col-12 mb-3">
                            <div class="card card-fill">
                                <div class="card-header">
                                    <strong>Checklist Items</strong>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($items)): ?>
                                        <p class="text-muted mb-0">No checklist assigned for this training yet.</p>
                                    <?php else: ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($items as $item): ?>
                                                <li class="list-group-item"><?= htmlspecialchars($item) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>