<?php

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$conn = $pdo->open();

$sql = "
    SELECT 
        os.id,
        os.type,
        os.schedule_date,
        os.schedule_time,
        os.location,
        os.notes,
        os.admin_approved,
        u.firstname,
        u.lastname,
        j.title AS job_title
    FROM onboarding_schedules os
    LEFT JOIN job_applications ja 
        ON ja.id = os.job_application_id
    LEFT JOIN scheduled_appointments sa 
        ON sa.id = os.scheduled_appointment_id
    LEFT JOIN job_applications ja2 
        ON ja2.id = sa.job_application_id
    INNER JOIN users u 
        ON u.id = COALESCE(ja.user_id, ja2.user_id)
    INNER JOIN jobs j 
        ON j.id = COALESCE(ja.job_id, ja2.job_id)
    ORDER BY os.schedule_date ASC, os.schedule_time ASC
";


$stmt = $conn->prepare($sql);
$stmt->execute();
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                    <div class="col-12 d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="page-title">Onboarding Schedules</h1>
                            <p class="text-muted">
                                Orientation and training schedules for hired applicants
                            </p>
                        </div>

                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body">

                        <table class="table table-bordered table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th>Applicant</th>
                                    <th>Job</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Location</th>
                                    <th>Notes</th>
                                    <th width="140">Action</th>

                                </tr>
                            </thead>
                            <tbody>

                                <?php if ($schedules): ?>
                                    <?php foreach ($schedules as $s): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($s['firstname'] . ' ' . $s['lastname']) ?></td>
                                            <td><?= htmlspecialchars($s['job_title']) ?></td>
                                            <td>
                                                <span
                                                    class="badge badge-<?= $s['type'] === 'orientation' ? 'info' : 'primary' ?>">
                                                    <?= ucfirst($s['type']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($s['schedule_date'])) ?></td>
                                            <td><?= date('h:i A', strtotime($s['schedule_time'])) ?></td>
                                            <td><?= htmlspecialchars($s['location']) ?></td>
                                            <td><?= nl2br(htmlspecialchars($s['notes'])) ?></td>
                                            <td>
                                                <?php if ($s['admin_approved']): ?>
                                                    <span class="badge badge-success">
                                                        Approved
                                                    </span>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-success approve-schedule"
                                                        data-id="<?= $s['id'] ?>">
                                                        Approve
                                                    </button>
                                                <?php endif; ?>
                                            </td>

                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            No onboarding schedules found.
                                        </td>
                                    </tr>
                                <?php endif; ?>

                            </tbody>
                        </table>

                    </div>
                </div>

            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>

</body>

</html>
<script>
    $(document).on('click', '.approve-schedule', function () {
        const id = $(this).data('id');

        ModalHelper.showConfirm('Approve this onboarding schedule?', function () {
            $.post(
                'approve_onboarding_schedule.php',
                { id },
                function (res) {
                    ModalHelper.showAlert(res.message, function () {
                        location.reload();
                    });
                },
                'json'
            );
        });
    });


</script>