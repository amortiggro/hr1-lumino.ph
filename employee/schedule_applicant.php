<?php
require_once '../config.php';   // ← ADD THIS
require_once '../auth/role_guard.php';
requireRole(['hr']);

include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">
        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>
        <div class="modal fade" id="scheduleModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">

                    <form id="scheduleForm">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                Schedule Appointment – <span id="applicantName"></span>
                            </h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>

                        <div class="modal-body">
                            <input type="hidden" name="job_application_id" id="scheduleAppId">

                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" name="schedule_date" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label>Time</label>
                                <input type="time" name="schedule_time" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label>Location</label>
                                <input type="text" name="schedule_location" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Notes</label>
                                <textarea name="notes" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="submit" class="btn btn-success" id="scheduleSubmitBtn">
                                Save Schedule
                            </button>

                        </div>
                    </form>

                </div>
            </div>
        </div>

        <main role="main" class="main-content">
            <div class="row align-items-center mb-4">
                <div class="col">
                    <h1 class="page-title">Schedule Applicant</h1>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary" id="aiScheduleBtn">
                        <span class="fe fe-cpu mr-2"></span>AI Auto-Schedule
                    </button>
                </div>
            </div>


            <div class="col-12">
                <div class="col-12">
                    <div class="card card-fill">
                        <div class="card-header">
                            <ul class="nav nav-tabs card-header-tabs" id="myTab" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="pending-tab" data-toggle="tab" href="#pending"
                                        role="tab" aria-controls="pending" aria-selected="true">Pending</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="history-tab" data-toggle="tab" href="#history" role="tab"
                                        aria-controls="history" aria-selected="false">Schedule History</a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body">

                            <?php
                            $hrId = $_SESSION['user_id'];

                            // 1. Fetch Pending (Applicants ready to be scheduled)
                            $pendingSql = "
                            SELECT 
                                ja.id AS application_id,
                                ja.applied_at,
                                ja.resume,
                                u.firstname,
                                u.lastname
                            FROM job_applications ja
                            INNER JOIN users u ON ja.user_id = u.id
                            WHERE ja.assigned_hr = :hr_id
                              AND ja.status = 'passed'
                            ORDER BY ja.applied_at DESC
                        ";
                            $stmt = $conn->prepare($pendingSql);
                            $stmt->execute([':hr_id' => $hrId]);
                            $pendingApplicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            // 2. Fetch History (Already Scheduled)
                            $historySql = "
                            SELECT 
                                sa.id,
                                sa.schedule_date,
                                sa.schedule_time,
                                sa.schedule_location,
                                sa.created_at,
                                sa.interview_result,
                                u.firstname,
                                u.lastname
                            FROM scheduled_appointments sa
                            INNER JOIN job_applications ja ON sa.job_application_id = ja.id
                            INNER JOIN users u ON ja.user_id = u.id
                            WHERE ja.assigned_hr = :hr_id
                            ORDER BY sa.created_at DESC
                        ";
                            $schedStmt = $conn->prepare($historySql);
                            $schedStmt->execute([':hr_id' => $hrId]);
                            $historyRecords = $schedStmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>

                            <div class="tab-content" id="myTabContent">

                                <!-- Pending Tab -->
                                <div class="tab-pane fade show active" id="pending" role="tabpanel"
                                    aria-labelledby="pending-tab">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Applicant</th>
                                                    <th>Resume</th>
                                                    <th>Screening</th>
                                                    <th>Applied At</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if ($pendingApplicants): ?>
                                                    <?php foreach ($pendingApplicants as $row): ?>
                                                        <tr>
                                                            <td><?= $row['application_id'] ?></td>
                                                            <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>
                                                            </td>
                                                            <td>
                                                                <a href="../<?= $row['resume'] ?>" target="_blank"
                                                                    class="btn btn-sm btn-outline-primary">
                                                                    View Resume
                                                                </a>
                                                            </td>
                                                            <td>
                                                                <span class="badge badge-success">
                                                                    Screening Completed
                                                                </span>
                                                            </td>
                                                            <td><?= date('M d, Y h:i A', strtotime($row['applied_at'])) ?></td>
                                                            <td>
                                                                <button class="btn btn-sm btn-primary schedule-btn"
                                                                    data-id="<?= $row['application_id'] ?>"
                                                                    data-name="<?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>">
                                                                    Schedule Appointment
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted">
                                                            No applicants waiting for schedule
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- History Tab -->
                                <div class="tab-pane fade" id="history" role="tabpanel" aria-labelledby="history-tab">
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Applicant</th>
                                                    <th>Schedule Date</th>
                                                    <th>Time</th>
                                                    <th>Location</th>
                                                    <th>Status</th>
                                                    <th>Date Scheduled</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if ($historyRecords): ?>
                                                    <?php foreach ($historyRecords as $rec): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($rec['firstname'] . ' ' . $rec['lastname']) ?>
                                                            </td>
                                                            <td>
                                                                <span class="badge badge-primary">
                                                                    <?= date('M d, Y', strtotime($rec['schedule_date'])) ?>
                                                                </span>
                                                            </td>
                                                            <td><?= date('h:i A', strtotime($rec['schedule_time'])) ?></td>
                                                            <td><?= htmlspecialchars($rec['schedule_location']) ?></td>
                                                            <td>
                                                                <?php if ($rec['interview_result'] == 'passed'): ?>
                                                                    <span class="badge badge-success">Passed</span>
                                                                <?php elseif ($rec['interview_result'] == 'failed'): ?>
                                                                    <span class="badge badge-danger">Failed</span>
                                                                <?php elseif ($rec['schedule_date'] >= date('Y-m-d') && $rec['interview_result'] == null): ?>
                                                                    <span class="badge badge-warning">Upcoming</span>
                                                                <?php else: ?>
                                                                    <span class="badge badge-secondary">Pending Result</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-muted small">
                                                                <?= date('M d, Y h:i A', strtotime($rec['created_at'])) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted">No schedule history
                                                            found</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            </div> <!-- End Tab Content -->

                        </div>
                    </div>
                </div>
        </main>
    </div>
    <?php include 'footer.php'; ?>
    <!-- AI Schedule Modal -->
    <div class="modal fade" id="aiScheduleModal" tabindex="-1" role="dialog" data-backdrop="static"
        data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-body p-5">
                    <div id="aiScheduleContent" class="text-center">
                        <!-- Content injected via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).on('click', '.schedule-btn', function () {
            $('#scheduleAppId').val($(this).data('id'));
            const name = $(this).data('name');
            const formatted = name.replace(/\b\w/g, c => c.toUpperCase());
            $('#applicantName').text(formatted);

            $('#scheduleModal').modal('show');
        });


        $('#scheduleForm').on('submit', function (e) {
            e.preventDefault();

            const $btn = $('#scheduleSubmitBtn');
            const originalText = $btn.html();

            // Set loading state
            $btn.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm mr-2"></span>Please wait...'
            );

            $.post('save_schedule.php', $(this).serialize(), function (res) {
                if (res.status === 'success') {
                    $('#scheduleModal').modal('hide');
                    ModalHelper.showAlert('Appointment scheduled and email sent.', function () {
                        location.reload();
                    });
                } else {
                    ModalHelper.showAlert(res.message);
                    // Restore button on error
                    $btn.prop('disabled', false).html(originalText);
                }
            }, 'json')
                .fail(function () {
                    ModalHelper.showAlert('Something went wrong. Please try again.');
                    $btn.prop('disabled', false).html(originalText);
                });
        });

        $('#aiScheduleBtn').click(function () {
            ModalHelper.showConfirm('Let AI automatically assign and schedule pending/passed applicants?', function () {

                // Show AI Modal
                $('#aiScheduleModal').modal('show');

                const loaderHtml = `
                    <div class="ai-loader-container">
                        <div class="ai-glow"></div>
                        <div class="ai-core-container">
                            <div class="ai-core-ring ring-outer"></div>
                            <div class="ai-core-ring ring-inner"></div>
                            <div class="ai-core-center"></div>
                        </div>
                        <h5 class="ai-title">AI System Initializing...</h5>
                        <div class="ai-steps-container">
                            <div class="ai-step" id="step1">
                                <i class="fe fe-users"></i> Scanning pending evaluations...
                            </div>
                            <div class="ai-step" id="step2">
                                <i class="fe fe-calendar"></i> Matching interviewer schedules...
                            </div>
                            <div class="ai-step" id="step3">
                                <i class="fe fe-zap"></i> Balancing workload...
                            </div>
                            <div class="ai-step" id="step4">
                                <i class="fe fe-mail"></i> Dispatched final notifications...
                            </div>
                        </div>
                    </div>
                `;
                $('#aiScheduleContent').html(loaderHtml);

                // Animation Sequence
                setTimeout(() => { $('#step1').addClass('active'); }, 500);
                setTimeout(() => { $('#step1').removeClass('active').addClass('done'); $('#step2').addClass('active'); }, 2000);
                setTimeout(() => { $('#step2').removeClass('active').addClass('done'); $('#step3').addClass('active'); }, 3500);
                setTimeout(() => { $('#step3').removeClass('active').addClass('done'); $('#step4').addClass('active'); }, 5000);

                // Execute Backend Process after animation
                setTimeout(() => {
                    $.get('../admin/auto_schedule_process.php', function (res) {
                        $('#step4').removeClass('active').addClass('done');

                        setTimeout(() => {
                            $('#aiScheduleModal').modal('hide');
                            if (res.status === 'success' || res.message) {
                                ModalHelper.showAlert(res.message || 'Auto-scheduling complete.', function () {
                                    location.reload();
                                });
                            }
                        }, 1000);

                    }).fail(function () {
                        $('#aiScheduleModal').modal('hide');
                        ModalHelper.showAlert('Server Error or Access Denied');
                    });
                }, 6000); // Wait for steps to finish
            });
        });
    </script>

</body>

</html>