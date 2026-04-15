<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

include 'header.php';

$conn = $pdo->open();

/**
 * FETCH TRAINING RECORDS
 */
$stmt = $conn->prepare("
    SELECT 
        t.*,
        CONCAT_WS(' ', b.firstname, b.lastname) AS fullname,

        ta.id AS hr_attachment_id,
        ta.file_name AS hr_file_name,
        ta.file_path AS hr_file_path,

        ts.id AS applicant_attachment_id,
        ts.file_name AS applicant_file_name,
        ts.file_path AS applicant_file_path

    FROM onboarding_schedules t

    INNER JOIN scheduled_appointments sa
        ON sa.id = t.scheduled_appointment_id

    INNER JOIN job_applications c 
        ON c.id = sa.job_application_id

    INNER JOIN users b 
        ON b.id = c.user_id

    LEFT JOIN onboarding_schedules o
        ON o.scheduled_appointment_id = t.scheduled_appointment_id
        AND o.type = 'orientation'
        
    LEFT JOIN training_attachments ta
        ON ta.id = (
            SELECT id 
            FROM training_attachments 
            WHERE onboarding_schedule_id = t.id
            ORDER BY uploaded_at DESC
            LIMIT 1
        )

    LEFT JOIN training_submissions ts
        ON ts.onboarding_schedule_id = t.id

    WHERE t.type = 'training'
    AND t.admin_approved = 1
    AND c.assigned_hr = :assigned_hr

    ORDER BY t.schedule_date ASC, t.schedule_time ASC
");

$stmt->execute(['assigned_hr' => $_SESSION['user_id']]);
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
                        <h1 class="page-title">Training Tracking</h1>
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
                                            <th>Applicant Name</th>
                                            <th>Date & Time</th>
                                            <th>Status</th>
                                            <th width="150">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        <?php foreach ($trainings as $row): ?>
                                            <tr>

                                                <td><?= htmlspecialchars(ucwords($row['fullname'])) ?></td>

                                                <td>
                                                    <?= date('F d, Y', strtotime($row['schedule_date'])) ?>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?= date('h:i A', strtotime($row['schedule_time'])) ?>
                                                    </small>
                                                </td>

                                                <td>
                                                    <?php
                                                    $trainingStatus = $row['orientation_status'] ?? 'PENDING';
                                                    $badgeClass = [
                                                        'PENDING' => 'secondary',
                                                        'IN PROGRESS' => 'warning',
                                                        'COMPLETED' => 'success'
                                                    ][$trainingStatus] ?? 'secondary';
                                                    ?>
                                                    <span class="badge badge-<?= $badgeClass ?>">
                                                        <?= strtoupper($trainingStatus) ?>

                                                    </span>
                                                </td>

                                                <td class="text-center">
                                                    <?php
                                                    $hasHrAttachment = !empty($row['hr_attachment_id']);
                                                    ?>

                                                    <button
                                                        class="btn btn-sm <?= $hasHrAttachment ? 'btn-info' : 'btn-primary' ?> assign-training-btn"
                                                        data-id="<?= $row['id'] ?>"
                                                        data-hr-name="<?= htmlspecialchars($row['hr_file_name'] ?? '') ?>"
                                                        data-hr-path="<?= htmlspecialchars($row['hr_file_path'] ?? '') ?>"
                                                        data-hr-orient-status="<?= htmlspecialchars($row['orientation_status'] ?? '') ?>"
                                                        data-app-name="<?= htmlspecialchars($row['applicant_file_name'] ?? '') ?>"
                                                        data-app-path="<?= htmlspecialchars($row['applicant_file_path'] ?? '') ?>">
                                                        <?= $hasHrAttachment ? 'View Details' : 'Assign Training Module' ?>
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
    <div class="modal fade" id="assignTrainingModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="assignTrainingForm" enctype="multipart/form-data">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">Training Module</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>

                    <div class="modal-body">

                        <input type="hidden" name="schedule_id" id="training_schedule_id">

                        <!-- SENT ATTACHMENT -->
                        <div id="sentAttachmentSection" class="mb-3 d-none">
                            <label><strong>Sent Attachment</strong></label>
                            <div class="border rounded p-2 bg-light">
                                <a href="#" id="sentAttachmentLink" target="_blank">
                                    📎 <span id="sentAttachmentName"></span>
                                </a>
                            </div>
                        </div>

                        <!-- APPLICANT ATTACHMENT -->
                        <div id="applicantAttachmentSection" class="mb-3 d-none">
                            <label><strong>Applicant Submission</strong></label>
                            <div class="border rounded p-2 bg-light">
                                <a href="#" id="applicantAttachmentLink" target="_blank">
                                    📎 <span id="applicantAttachmentName"></span>
                                </a>
                            </div>
                        </div>



                        <div class="form-group" id="fileUploadSection">
                            <label>Upload / Replace Training File</label>
                            <input type="file" name="training_file" class="form-control">
                            <small class="text-muted">
                                Allowed: PDF, DOCX, PPTX, ZIP
                            </small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary d-none" id="closeOnlyBtn" data-dismiss="modal">
                            Close
                        </button>

                        <button type="submit" class="btn btn-primary" id="saveTrainingBtn">
                            Save
                        </button>

                        <button type="button" class="btn btn-success d-none" id="markCompletedBtn">
                            Mark Training as Completed
                        </button>
                    </div>


                </div>
            </form>
        </div>
    </div>


    <?php include 'footer.php'; ?>

    <script>

        $(document).on('click', '.assign-training-btn', function () {

            const scheduleId = $(this).data('id');

            const hrName = $(this).data('hr-name');
            const hrPath = $(this).data('hr-path');
            const hrOrientStatus = $(this).data('hr-orient-status');


            const appName = $(this).data('app-name');
            const appPath = $(this).data('app-path');



            $('#training_schedule_id').val(scheduleId);

            /** HR ATTACHMENT */
            if (hrName && hrPath) {
                $('#sentAttachmentName').text(hrName);
                $('#sentAttachmentLink').attr('href', '../uploads/training/' + hrPath);
                $('#sentAttachmentSection').removeClass('d-none');

                $('#fileUploadSection').addClass('d-none');
                $('#saveTrainingBtn').addClass('d-none');
            }

            /** APPLICANT ATTACHMENT */
            if (appName && appPath) {
                $('#applicantAttachmentName').text(appName);
                $('#applicantAttachmentLink').attr('href', '../uploads/submissions/' + appPath);
                $('#applicantAttachmentSection').removeClass('d-none');

                $('#markCompletedBtn').removeClass('d-none');
            } else {
                $('#applicantAttachmentSection').addClass('d-none');
                $('#markCompletedBtn').addClass('d-none');
            }

            $('#closeOnlyBtn').removeClass('d-none');
            $('#assignTrainingModal').modal('show');

            if (hrOrientStatus == "COMPLETED") {
                $("#markCompletedBtn").addClass("d-none");
            }
        });


        $('#assignTrainingModal').on('hidden.bs.modal', function () {
            $('#sentAttachmentSection').addClass('d-none');
            $('#fileUploadSection').removeClass('d-none');
            $('#saveTrainingBtn').removeClass('d-none');
            $('#closeOnlyBtn').addClass('d-none');
            $('#assignTrainingForm')[0].reset();
        });


        $('#assignTrainingForm').on('submit', function (e) {
            e.preventDefault();

            let formData = new FormData(this);

            $.ajax({
                url: 'upload_training_attachment.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        ModalHelper.showAlert('Training module assigned successfully.', function () {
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

        $('#markCompletedBtn').on('click', function () {

            ModalHelper.showConfirm('Mark this training as COMPLETED?', function () {
                $.ajax({
                    url: 'mark_training_completed.php',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        id: $('#training_schedule_id').val()
                    },
                    success: function (res) {
                        if (res.status === 'success') {
                            ModalHelper.showAlert('Training marked as completed.', function () {
                                location.reload();
                            });
                        } else {
                            ModalHelper.showAlert(res.message);
                        }
                    }
                });
            });
        });

    </script>


</body>

</html>