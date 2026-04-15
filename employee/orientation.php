<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

include 'header.php';

$conn = $pdo->open();
$today = date('Y-m-d');

/**
 * TODAY'S ORIENTATION
 */
$stmtToday = $conn->prepare("
    SELECT a.*, CONCAT_WS(' ', b.firstname, b.lastname) as fullname
    FROM onboarding_schedules a
    INNER JOIN scheduled_appointments sa ON sa.id = a.scheduled_appointment_id
    INNER JOIN job_applications c ON c.id = sa.job_application_id
    INNER JOIN users b ON b.id = c.user_id
    WHERE a.type = 'orientation'
      AND a.admin_approved = 1
      AND a.schedule_date = :today
    ORDER BY a.schedule_time ASC
");
$stmtToday->execute(['today' => $today]);
$todaysOrientations = $stmtToday->fetchAll(PDO::FETCH_ASSOC);

/**
 * UPCOMING ORIENTATION
 */
$stmtUpcoming = $conn->prepare("
    SELECT a.*, CONCAT_WS(' ', b.firstname, b.lastname) as fullname
    FROM onboarding_schedules a
    INNER JOIN scheduled_appointments sa ON sa.id = a.scheduled_appointment_id
    INNER JOIN job_applications c ON c.id = sa.job_application_id
    INNER JOIN users b ON b.id = c.user_id
    WHERE a.type = 'orientation'
      AND a.admin_approved = 1
      AND a.schedule_date > :today
    ORDER BY a.schedule_date ASC, a.schedule_time ASC
");
$stmtUpcoming->execute(['today' => $today]);
$upcomingOrientations = $stmtUpcoming->fetchAll(PDO::FETCH_ASSOC);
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
                        <h1 class="page-title">Orientation Schedule</h1>
                    </div>
                </div>

                <!-- TABS -->
                <ul class="nav nav-tabs mb-3" id="orientationTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="today-tab" data-toggle="tab" href="#today" role="tab">
                            Today's Orientation
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="upcoming-tab" data-toggle="tab" href="#upcoming" role="tab">
                            Upcoming Orientation
                        </a>
                    </li>
                </ul>

                <div class="tab-content">

                    <!-- TODAY TAB -->
                    <div class="tab-pane fade show active" id="today" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <?php if (empty($todaysOrientations)): ?>
                                    <p class="text-muted text-center">No orientation scheduled today.</p>
                                <?php else: ?>
                                    <?php foreach ($todaysOrientations as $row): ?>
                                        <div class="border rounded p-3 mb-3">

                                            <h3 class="mb-1">
                                                Applicant Name: <?= htmlspecialchars(ucwords($row['fullname'])) ?>
                                            </h3>

                                            <h5 class="mb-1">
                                                <?= htmlspecialchars(ucwords($row['orientation_type'])) ?> Orientation
                                            </h5>

                                            <small class="text-muted">
                                                <?= date('F d, Y', strtotime($row['schedule_date'])) ?>
                                                • <?= date('h:i A', strtotime($row['schedule_time'])) ?>
                                            </small>

                                            <p class="mb-1 mt-2">
                                                <strong>Location:</strong> <?= htmlspecialchars($row['location']) ?>
                                            </p>

                                            <p class="mb-2">
                                                <strong>Notes:</strong> <?= nl2br(htmlspecialchars($row['notes'])) ?>
                                            </p>

                                            <?php if ($row['orientation_status'] !== 'DONE'): ?>
                                                <button class="btn btn-success btn-sm mark-attendance-btn"
                                                    data-id="<?= $row['id'] ?>">
                                                    ✔ Mark Attendance
                                                </button>
                                            <?php else: ?>
                                                <span class="badge badge-success">Orientation Completed</span>
                                            <?php endif; ?>

                                        </div>

                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- UPCOMING TAB -->
                    <div class="tab-pane fade" id="upcoming" role="tabpanel">
                        <div class="card">
                            <div class="card-body">
                                <?php if (empty($upcomingOrientations)): ?>
                                    <p class="text-muted text-center">No upcoming orientation schedules.</p>
                                <?php else: ?>
                                    <?php foreach ($upcomingOrientations as $row): ?>
                                        <div class="border rounded p-3 mb-3">

                                            <h3 class="mb-1">
                                                Applicant Name: <?= htmlspecialchars(ucwords($row['fullname'])) ?>
                                            </h3>

                                            <h5 class="mb-1">
                                                <?= htmlspecialchars(ucwords($row['orientation_type'])) ?> Orientation

                                            </h5>
                                            <small class="text-muted">
                                                <?= date('F d, Y', strtotime($row['schedule_date'])) ?>
                                                • <?= date('h:i A', strtotime($row['schedule_time'])) ?>
                                            </small>
                                            <p class="mb-1 mt-2">
                                                <strong>Location:</strong> <?= htmlspecialchars($row['location']) ?>
                                            </p>
                                            <p class="mb-0">
                                                <strong>Notes:</strong> <?= nl2br(htmlspecialchars($row['notes'])) ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).on('click', '.mark-attendance-btn', function () {
            const scheduleId = $(this).data('id');
            const button = $(this);

            ModalHelper.showConfirm('Are you sure you want to mark this orientation as DONE?', function () {
                $.ajax({
                    url: 'mark_orientation_done.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { id: scheduleId },
                    success: function (res) {
                        if (res.status === 'success') {
                            button.replaceWith(
                                '<span class="badge badge-success">Orientation Completed</span>'
                            );
                        } else {
                            ModalHelper.showAlert(res.message);
                        }
                    },
                    error: function () {
                        ModalHelper.showAlert('Something went wrong. Please try again.');
                    }
                });
            });
        });
    </script>

</body>

</html>