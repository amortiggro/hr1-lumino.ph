<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();

// Fetch all employees who completed probation (training completed)
$stmt = $conn->prepare("
    SELECT 
        t.id AS training_id,
        CONCAT_WS(' ', u.firstname, u.lastname) AS fullname,
        j.title AS job_title,
        t.schedule_date AS training_completed_date,
        t.id AS schedule_id
    FROM onboarding_schedules t
    INNER JOIN scheduled_appointments sa ON sa.id = t.scheduled_appointment_id
    INNER JOIN job_applications ja ON ja.id = sa.job_application_id
    INNER JOIN users u ON u.id = ja.user_id
    INNER JOIN jobs j ON j.id = ja.job_id
    WHERE t.type = 'training'
      AND t.orientation_status = 'COMPLETED'
      AND ja.assigned_hr = :assigned_hr
    ORDER BY t.schedule_date DESC
");
$stmt->execute(['assigned_hr'=> $_SESSION['user_id']]);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                    <h1 class="page-title">Early Performance Monitoring</h1>
                    <p class="text-muted">
                        Under Early Performance Monitoring, the HR checklist will be generated after the probation period. 
                        The dashboard shows the status of each new hire's probation.
                    </p>
                </div>
            </div>

            <div class="col-12">
                <div class="card card-fill">
                    <div class="card-header">
                        <strong class="card-title">Employees under Early Performance Monitoring</strong>
                    </div>
                    <div class="card-body">

                        <?php if (empty($employees)): ?>
                            <p class="text-center text-muted mb-0">No employees available for monitoring yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Employee Name</th>
                                            <th>Job Title</th>
                                            <th>Training Completed</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($employees as $emp): ?>
                                            <?php
                                            // Check probation checklist completion
                                            $checkStmt = $conn->prepare("
                                                SELECT COUNT(*) AS total_items,
                                                       SUM(CASE WHEN completed = 1 THEN 1 ELSE 0 END) AS completed_items
                                                FROM probation_checklist
                                                WHERE training_id = :training_id
                                            ");
                                            $checkStmt->execute(['training_id' => $emp['training_id']]);
                                            $check = $checkStmt->fetch();

                                            $status = ($check['total_items'] == $check['completed_items']) ? 'Complete' : 'INC';
                                            ?>
                                            <tr>
                                                <td><?= htmlspecialchars($emp['fullname']) ?></td>
                                                <td><?= htmlspecialchars($emp['job_title']) ?></td>
                                                <td><?= date('M d, Y', strtotime($emp['training_completed_date'])) ?></td>
                                                <td>
                                                    <span class="badge badge-<?= $status === 'Complete' ? 'success' : 'warning' ?>">
                                                        <?= $status ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <button class="btn btn-sm btn-primary view-epm-btn"
                                                            data-training-id="<?= $emp['training_id'] ?>">
                                                        View Checklist
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- Modal for viewing checklist -->
<!-- EPM Checklist Modal -->
<div class="modal fade" id="epmChecklistModal" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Early Performance Monitoring Checklist</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <ul class="list-group" id="epmChecklistItems">
                    <!-- Checklist items will be appended here -->
                </ul>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<?php include 'footer.php'; ?>

<script>
$(document).on('click', '.view-epm-btn', function() {
    const trainingId = $(this).data('training-id');
    $('#epmChecklistItems').empty();

    $.get('fetch_probation_checklist.php', { training_id: trainingId }, function(res) {
        if (res.status === 'success' && res.items.length) {
            res.items.forEach(item => {
                // Use completed column to show checkmark or style
                const completedClass = item.completed == 1 ? 'list-group-item-success' : 'list-group-item-warning';
                const checkIcon = item.completed == 1 ? '✔️' : '❌';
                const html = `
                    <li class="list-group-item ${completedClass}">
                        ${checkIcon} ${item.item_text}
                    </li>
                `;
                $('#epmChecklistItems').append(html);
            });
        } else {
            $('#epmChecklistItems').append('<li class="list-group-item text-muted">No checklist assigned.</li>');
        }

        $('#epmChecklistModal').modal('show');
    }, 'json');
});

</script>

</body>
</html>
