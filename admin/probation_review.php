<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$conn = $pdo->open();

$stmt = $conn->prepare("
    SELECT 
        os.id AS training_id,
        CONCAT_WS(' ', u.firstname, u.lastname) AS fullname,
        j.title AS job_title,
        os.schedule_date AS training_completed_date,
        os.orientation_status,
        u.id AS user_id,

        -- checklist progress
        (
            SELECT COUNT(*) 
            FROM probation_checklist pc 
            WHERE pc.training_id = os.id AND pc.completed = 1
        ) AS completed_items,
        (
            SELECT COUNT(*) 
            FROM probation_checklist pc 
            WHERE pc.training_id = os.id
        ) AS total_items,

        -- probation outcome (ADMIN decision)
        po.outcome,
        po.remarks

    FROM onboarding_schedules os
    LEFT JOIN job_applications ja ON ja.id = os.job_application_id
    LEFT JOIN scheduled_appointments sa ON sa.id = os.scheduled_appointment_id
    LEFT JOIN job_applications ja2 ON ja2.id = sa.job_application_id
    INNER JOIN users u ON u.id = COALESCE(ja.user_id, ja2.user_id)
    INNER JOIN jobs j ON j.id = COALESCE(ja.job_id, ja2.job_id)

    -- Left join for outcomes
    LEFT JOIN probation_outcomes po
        ON po.training_id = os.id

    WHERE os.type = 'training'
      AND (os.orientation_status = 'COMPLETED' OR os.orientation_status = 'DONE')

    ORDER BY os.schedule_date DESC
");

$stmt->execute();
$probationList = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                        <h1 class="page-title">Probation Review & Outcomes</h1>
                        <p class="text-muted">
                            Admin determines the new hire's probation outcome: regularization, extension, or
                            offboarding.
                            Checklist completion from HR is also displayed.
                        </p>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card shadow mb-4">
                        <div class="card-header">
                            <strong class="card-title">Probationary Employees</strong>
                        </div>
                        <div class="card-body">

                            <?php if (empty($probationList)): ?>
                                <p class="text-muted text-center mb-0">No probationary employees found.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Employee Name</th>
                                                <th>Job Title</th>
                                                <th>Training Completed</th>
                                                <th>Checklist Completed</th>
                                                <th>Status</th>
                                                <th width="300">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($probationList as $row): ?>

                                                <?php
                                                $hasChecklist = $row['total_items'] > 0;
                                                $isComplete = $hasChecklist && ($row['completed_items'] == $row['total_items']);
                                                $statusLabel = $isComplete ? 'Complete' : 'INC';
                                                $statusClass = $isComplete ? 'success' : 'warning';
                                                $progress = "{$row['completed_items']}/{$row['total_items']}";
                                                ?>

                                                <tr>
                                                    <td><?= htmlspecialchars($row['fullname']) ?></td>
                                                    <td><?= htmlspecialchars($row['job_title']) ?></td>
                                                    <td><?= date('M d, Y', strtotime($row['training_completed_date'])) ?></td>

                                                    <!-- Checklist progress -->
                                                    <td><?= $hasChecklist ? $progress : '—' ?></td>

                                                    <!-- Checklist status -->
                                                    <td>
                                                        <span class="badge badge-<?= $statusClass ?>">
                                                            <?= $statusLabel ?>
                                                        </span>
                                                    </td>

                                                    <!-- Actions -->
                                                    <td class="text-center">

                                                        <!-- View checklist button -->
                                                        <button class="btn btn-sm btn-info view-checklist-btn"
                                                            data-training-id="<?= $row['training_id'] ?>">
                                                            View Checklist
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-secondary view-logs-btn ml-1"
                                                            data-user-id="<?= $row['user_id'] ?>"
                                                            data-fullname="<?= htmlspecialchars($row['fullname']) ?>">
                                                            View Logs
                                                        </button>

                                                        <?php if (!empty($row['outcome'])): ?>
                                                            <span class="badge badge-success ml-1 px-3 py-1">
                                                                <?= htmlspecialchars($row['outcome']) ?>
                                                            </span>
                                                            <i class="fe fe-lock text-muted ml-1" title="Outcome is finalized"></i>
                                                        <?php else: ?>
                                                            <!-- Allow setting outcome -->
                                                            <button class="btn btn-sm btn-primary set-outcome-btn ml-1"
                                                                data-training-id="<?= $row['training_id'] ?>"
                                                                data-fullname="<?= htmlspecialchars($row['fullname']) ?>">
                                                                Set Outcome
                                                            </button>
                                                        <?php endif; ?>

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

    <!-- Checklist Modal -->
    <div class="modal fade" id="epmChecklistModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Probation Checklist</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <ul class="list-group" id="epmChecklistItems"></ul>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Training Logs Modal -->
    <div class="modal fade" id="trainingLogsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manual Training Logs for <span id="logEmployeeName"></span></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div id="trainingLogsContainer">
                        <div class="text-center p-4">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2">Loading logs...</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Outcome Modal -->
    <div class="modal fade" id="outcomeModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="outcomeForm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Set Probation Outcome</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="training_id" id="outcomeTrainingId">
                        <p id="employeeNameDisplay" class="font-weight-bold mb-3"></p>

                        <div class="form-group">
                            <label>Outcome</label>
                            <select name="outcome" class="form-control" required>
                                <option value="">Select Outcome</option>
                                <option value="Regularization">Regularization</option>
                                <option value="Extension">Extension</option>
                                <option value="Offboarding">Offboarding</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3"
                                placeholder="Explain the decision..."></textarea>
                            <small class="text-muted">This feedback will be sent via email.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary">Save Outcome</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function () {

            // View checklist
            $(document).on('click', '.view-checklist-btn', function () {
                const trainingId = $(this).data('training-id');
                $('#epmChecklistItems').empty();

                $.get('../employee/fetch_probation_checklist.php', { training_id: trainingId }, function (res) {
                    if (res.status === 'success' && res.items.length) {
                        res.items.forEach(item => {
                            const icon = item.completed ? '✔️' : '❌';
                            const cls = item.completed ? 'list-group-item-success' : 'list-group-item-warning';
                            $('#epmChecklistItems').append(`<li class="list-group-item ${cls}">${icon} ${item.item_text}</li>`);
                        });
                    } else {
                        $('#epmChecklistItems').append('<li class="list-group-item text-muted">No checklist assigned.</li>');
                    }
                    $('#epmChecklistModal').modal('show');
                }, 'json');
            });

            // View training logs
            $(document).on('click', '.view-logs-btn', function () {
                const userId = $(this).data('user-id');
                const fullname = $(this).data('fullname');

                $('#logEmployeeName').text(fullname);
                $('#trainingLogsContainer').html('<div class="text-center p-4"><div class="spinner-border text-primary"></div><p class="mt-2">Loading...</p></div>');
                $('#trainingLogsModal').modal('show');

                $.get('fetch_manual_logs.php', { user_id: userId }, function (html) {
                    $('#trainingLogsContainer').html(html);
                });
            });

            // Set outcome modal
            $(document).on('click', '.set-outcome-btn', function () {
                const trainingId = $(this).data('training-id');
                const fullname = $(this).data('fullname');

                $('#outcomeTrainingId').val(trainingId);
                $('#employeeNameDisplay').text(fullname);

                // reset form
                $('#outcomeForm')[0].reset();

                $('#outcomeModal').modal('show');
            });

            // Save outcome
            $('#outcomeForm').on('submit', function (e) {
                e.preventDefault();

                ModalHelper.showConfirm('Are you sure you want to finalize this decision and notify the employee?', function () {
                    $.post('save_probation_outcome.php', $('#outcomeForm').serialize(), function (res) {
                        if (res.status === 'success') {
                            ModalHelper.showAlert(res.message, function () {
                                $('#outcomeModal').modal('hide');
                                location.reload();
                            });
                        }
                        else {
                            ModalHelper.showAlert(res.message);
                        }
                    }, 'json');
                });
            });

        });
    </script>
</body>

</html>