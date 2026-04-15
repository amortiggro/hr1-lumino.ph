<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();

// Fetch Onboarding Applicants
$stmt = $conn->prepare("
    SELECT 
        ja.id AS application_id,
        CONCAT(u.firstname, ' ', u.lastname) AS fullname,
        j.title AS position,
        jo.signed_at,
        od.id AS details_id,
        od.updated_at AS details_submitted_at,
        
        -- Check scheduled sessions (Decoupled logic)
        (SELECT COUNT(*) FROM onboarding_schedules os 
         WHERE os.job_application_id = ja.id AND os.type = 'orientation') AS has_orientation,
         
        (SELECT COUNT(*) FROM onboarding_schedules os 
         WHERE os.job_application_id = ja.id AND os.type = 'training') AS has_training

    FROM job_offers jo
    JOIN job_applications ja ON jo.job_application_id = ja.id
    JOIN users u ON ja.user_id = u.id
    JOIN jobs j ON ja.job_id = j.id
    LEFT JOIN onboarding_details od ON od.user_id = u.id
    WHERE jo.status = 'signed' AND ja.assigned_hr = ?
    ORDER BY jo.signed_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                        <h1 class="page-title">Onboarding Dashboard</h1>
                        <p class="text-muted">Manage new hires, check their submitted requirements, and ensure schedules are set.</p>
                    </div>
                </div>

                <div class="card shadow">
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Position</th>
                                    <th>Contract Signed</th>
                                    <th>Form Status</th>
                                    <th>Schedule Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applicants as $row): ?>
                                    <tr>
                                        <td>
                                            <div class="avatar avatar-sm mr-2 d-inline-block">
                                                <span class="avatar-title rounded-circle bg-primary text-white"><?= substr($row['fullname'], 0, 1) ?></span>
                                            </div>
                                            <strong><?= htmlspecialchars($row['fullname']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($row['position']) ?></td>
                                        <td><?= date('M d, Y', strtotime($row['signed_at'])) ?></td>
                                        <td>
                                            <?php if ($row['details_id']): ?>
                                                <span class="badge badge-success">Submitted</span>
                                                <small class="d-block"><?= date('M d', strtotime($row['details_submitted_at'])) ?></small>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['has_orientation']): ?>
                                                <span class="badge badge-primary">Orientation Set</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Not Scheduled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary view-details-btn" 
                                                data-id="<?= $row['details_id'] ?>" 
                                                <?= !$row['details_id'] ? 'disabled' : '' ?>>
                                                View Form
                                            </button>
                                            
                                            <button class="btn btn-sm btn-info run-scheduler-btn" 
                                                data-app-id="<?= $row['application_id'] ?>"
                                                <?= (!$row['details_id'] || $row['has_orientation']) ? 'disabled' : '' ?>
                                                title="<?= !$row['details_id'] ? 'Applicant must submit form first' : ($row['has_orientation'] ? 'Already scheduled' : 'Ready to schedule') ?>">
                                                Auto-Schedule
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- AI Schedule Modal -->
    <div class="modal fade" id="aiScheduleModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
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

    <!-- View Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Onboarding Details</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <p class="text-center text-muted">Loading...</p>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function() {
            // View Form Details
            $('.view-details-btn').click(function() {
                const id = $(this).data('id');
                $('#detailsModal').modal('show');
                $('#detailsContent').load('get_onboarding_details_view.php?id=' + id);
            });

            // Trigger Auto-Scheduler
            $('.run-scheduler-btn').click(function() {
                const appId = $(this).data('app-id');
                const btn = $(this);
                
                ModalHelper.showConfirm("Run AI Auto-Scheduler for this applicant?", function() {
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
                            <h5 class="ai-title">AI Onboarding Assistant</h5>
                            <div class="ai-steps-container">
                                <div class="ai-step" id="step1">
                                    <i class="fe fe-file-text"></i> Validating submitted forms...
                                </div>
                                <div class="ai-step" id="step2">
                                    <i class="fe fe-calendar"></i> Syncing with orientation venue...
                                </div>
                                <div class="ai-step" id="step3">
                                    <i class="fe fe-cpu"></i> Allocating training resources...
                                </div>
                                <div class="ai-step" id="step4">
                                    <i class="fe fe-check-circle"></i> Deploying onboarding plan...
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

                    // Execute Backend Process
                    setTimeout(() => {
                        $.get('../admin/auto_schedule_process.php', { application_id: appId }, function(res) {
                            $('#step4').removeClass('active').addClass('done');
                            
                            setTimeout(() => {
                                $('#aiScheduleModal').modal('hide');
                                const response = typeof res === 'string' ? JSON.parse(res) : res;
                                ModalHelper.showAlert(response.message || 'Scheduler ran successfully.', function() {
                                    location.reload();
                                });
                            }, 1000);
                        }).fail(function() {
                            $('#aiScheduleModal').modal('hide');
                            ModalHelper.showAlert('Server Error or Access Denied');
                        });
                    }, 6000);
                });
            });
        });
    </script>
</body>
</html>
