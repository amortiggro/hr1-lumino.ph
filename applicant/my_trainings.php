<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

include 'header.php';

$conn = $pdo->open();
$applicantId = $_SESSION['user_id'];

/**
 * FETCH APPLICANT TRAININGS
 */
$stmt = $conn->prepare("
    SELECT 
        t.id AS training_id,
        t.schedule_date,
        t.schedule_time,
        t.orientation_status,

        ta.file_name AS hr_file_name,
        ta.file_path AS hr_file_path,

        ts.file_name AS applicant_file_name,
        ts.file_path AS applicant_file_path

    FROM onboarding_schedules t

    LEFT JOIN training_attachments ta
        ON ta.onboarding_schedule_id = t.id

    LEFT JOIN training_submissions ts
        ON ts.onboarding_schedule_id = t.id

    INNER JOIN scheduled_appointments sa
        ON sa.id = t.scheduled_appointment_id

    INNER JOIN job_applications ja
        ON ja.id = sa.job_application_id

    WHERE t.type = 'training'
      AND ja.user_id = :user_id
      AND t.admin_approved = 1

    ORDER BY t.schedule_date ASC, t.schedule_time ASC
");
$stmt->execute(['user_id' => $applicantId]);
$trainings = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
                        <h1 class="page-title">My Trainings</h1>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">

                        <?php if (empty($trainings)): ?>
                            <p class="text-muted text-center">No training records found.</p>
                        <?php else: ?>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th width="180">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        <?php foreach ($trainings as $row): ?>
                                            <tr>

                                                <td>
                                                    <?= date('F d, Y', strtotime($row['schedule_date'])) ?><br>
                                                    <small class="text-muted">
                                                        <?= date('h:i A', strtotime($row['schedule_time'])) ?>
                                                    </small>
                                                </td>

                                                <td>
                                                    <?php
                                                    $status = $row['orientation_status'] ?? 'PENDING';
                                                    $badge = [
                                                        'PENDING' => 'secondary',
                                                        'IN PROGRESS' => 'warning',
                                                        'COMPLETED' => 'success'
                                                    ][$status] ?? 'secondary';
                                                    ?>
                                                    <span class="badge badge-<?= $badge ?>">
                                                        <?= $status ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <button class="btn btn-sm btn-primary open-training-btn"
                                                        data-id="<?= $row['training_id'] ?>"
                                                        data-hr-file="<?= htmlspecialchars($row['hr_file_path'] ?? '') ?>"
                                                        data-hr-name="<?= htmlspecialchars($row['hr_file_name'] ?? '') ?>"
                                                        data-app-file="<?= htmlspecialchars($row['applicant_file_path'] ?? '') ?>"
                                                        data-app-name="<?= htmlspecialchars($row['applicant_file_name'] ?? '') ?>"
                                                        <?= $status === 'COMPLETED' ? 'disabled' : '' ?>>
                                                        View Training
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
        </main>
    </div>

    <!-- TRAINING MODAL -->
    <div class="modal fade" id="trainingModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="submitTrainingForm" enctype="multipart/form-data">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">Training Module</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>

                    <div class="modal-body">

                        <input type="hidden" name="training_id" id="training_id">

                        <!-- HR ATTACHMENT -->
                        <div id="hrAttachmentSection" class="mb-3 d-none">
                            <label><strong>Training Module (HR)</strong></label>
                            <div class="border rounded p-2 bg-light">
                                <a id="hrAttachmentLink" target="_blank">
                                    📎 <span></span>
                                </a>
                            </div>
                        </div>

                        <!-- APPLICANT ATTACHMENT -->
                        <div id="appAttachmentSection" class="mb-3 d-none">
                            <label><strong>Your Submission</strong></label>
                            <div class="border rounded p-2 bg-light">
                                <a id="appAttachmentLink" target="_blank">
                                    📎 <span></span>
                                </a>
                            </div>
                        </div>

                        <!-- UPLOAD -->
                        <div id="uploadSection">
                            <label>Upload Your Completed Training</label>
                            <input type="file" name="training_file" class="form-control" required>
                            <small class="text-muted">PDF, DOCX, PPTX, ZIP</small>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">
                            Submit Training
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).on('click', '.open-training-btn', function () {

            $('#training_id').val($(this).data('id'));

            const hrFile = $(this).data('hr-file');
            const hrName = $(this).data('hr-name');
            const appFile = $(this).data('app-file');
            const appName = $(this).data('app-name');

            if (hrFile) {
                $('#hrAttachmentLink')
                    .attr('href', '../uploads/training/' + hrFile)
                    .find('span').text(hrName);
                $('#hrAttachmentSection').removeClass('d-none');
            }

            if (appFile) {
                $('#appAttachmentLink')
                    .attr('href', '../uploads/submissions/' + appFile)
                    .find('span').text(appName);
                $('#appAttachmentSection').removeClass('d-none');
                $('#uploadSection').hide();
            } else {
                $('#appAttachmentSection').addClass('d-none');
                $('#uploadSection').show();
            }

            $('#trainingModal').modal('show');
        });

        $('#submitTrainingForm').on('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);

            $.ajax({
                url: 'submit_training.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        ModalHelper.showAlert('Training submitted successfully.', function () {
                            location.reload();
                        });
                    } else {
                        ModalHelper.showAlert(res.message);
                    }
                },
                error: function () {
                    ModalHelper.showAlert('Upload failed.');
                }
            });
        });
    </script>

</body>

</html>