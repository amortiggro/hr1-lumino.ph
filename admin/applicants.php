<?php
require_once '../config.php';   // ← ADD THIS
require_once '../auth/role_guard.php';
requireRole(['admin']);




include 'header.php';
?>

<div class="modal fade" id="screeningModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    Screening Results – <span id="applicantName"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="screeningContent" class="text-center text-muted">
                    Loading...
                </div>
            </div>

        </div>
    </div>
</div>



<body class="vertical light">
    <div class="wrapper">
        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <h1 class="page-title">Applicants</h1>
                    </div>
                </div>
            </div>


            <div class="col-12">
                <div class="card card-fill">

                    <div class="card-body">

                        <ul class="nav nav-tabs mb-3" id="applicantTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#all" role="tab">
                                    All Applicants
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#pending" role="tab">
                                    Pending
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#assigned" role="tab">
                                    Assigned
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#passed" role="tab">
                                    Passed
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#failed" role="tab">
                                    Failed
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content">


                            <?php
                            function getApplicantsByStatus(PDO $conn, $status)
                            {
                                $sql = "
                                    SELECT ja.*, u.firstname, u.lastname, 
                                    CONCAT_WS(' ', t.lastname, t.firstname, t.middlename, t.suffix) AS assigned_hr_name
                                    FROM job_applications ja
                                    LEFT JOIN users u ON ja.user_id = u.id
                                    LEFT JOIN users t ON ja.assigned_hr = t.id
                                    WHERE 1=1
                                ";

                                if ($status === 'passed') {
                                    $sql .= " AND ja.status IN ('passed', 'scheduled_initial', 'passed_initial', 'scheduled_final', 'hired')";
                                } elseif ($status === 'failed') {
                                    $sql .= " AND ja.status IN ('failed', 'failed_initial', 'rejected')";
                                } elseif ($status === 'pending') {
                                    $sql .= " AND (ja.status = 'pending' OR (ja.status = 'passed_screening' AND ja.assigned_hr IS NULL))";
                                } elseif ($status === 'assigned') {
                                    $sql .= " AND (ja.status = 'assigned' OR (ja.status = 'passed_screening' AND ja.assigned_hr IS NOT NULL))";
                                } elseif ($status !== 'all') {
                                    $sql .= " AND ja.status = :status";
                                }

                                $sql .= " ORDER BY ja.applied_at DESC";

                                $stmt = $conn->prepare($sql);

                                if ($status !== 'all' && $status !== 'passed' && $status !== 'failed') {
                                    $stmt->execute([':status' => $status]);
                                } else {
                                    $stmt->execute();
                                }

                                return $stmt->fetchAll(PDO::FETCH_ASSOC);
                            }
                            ?>

                            <!-- ALL -->
                            <div class="tab-pane fade show active" id="all" role="tabpanel">
                                <?php $pending = getApplicantsByStatus($conn, 'all'); ?>
                                <?php include 'partials/applicant_table.php'; ?>
                            </div>

                            <!-- PENDING -->
                            <div class="tab-pane fade" id="pending" role="tabpanel">
                                <?php $pending = getApplicantsByStatus($conn, 'pending'); ?>
                                <?php include 'partials/applicant_table.php'; ?>
                            </div>

                            <!-- ASSIGNED -->
                            <div class="tab-pane fade" id="assigned" role="tabpanel">
                                <?php $pending = getApplicantsByStatus($conn, 'assigned'); ?>
                                <?php include 'partials/applicant_table.php'; ?>
                            </div>

                            <!-- PASSED -->
                            <div class="tab-pane fade" id="passed" role="tabpanel">
                                <?php $pending = getApplicantsByStatus($conn, 'passed'); ?>
                                <?php include 'partials/applicant_table.php'; ?>
                            </div>

                            <!-- FAILED -->
                            <div class="tab-pane fade" id="failed" role="tabpanel">
                                <?php $pending = getApplicantsByStatus($conn, 'failed'); ?>
                                <?php include 'partials/applicant_table.php'; ?>
                            </div>

                        </div>

                    </div>
                </div>
            </div>
        </main>
    </div>

    <div class="modal fade" id="assignHRModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">

                <form id="assignHRForm">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Assign Applicant to HR
                        </h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>

                    <div class="modal-body px-4 text-center">
                        <input type="hidden" name="job_application_id" id="jobApplicationId">

                        <div class="avatar avatar-md mx-auto mb-3">
                            <span class="avatar-title rounded-circle bg-secondary-light">
                                <i class="fe fe-users fe-24 text-secondary"></i>
                            </span>
                        </div>

                        <div class="form-group text-left mt-4">
                            <label class="font-weight-bold">Select Designated HR Representative</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fe fe-user-check"></i></span>
                                </div>
                                <select name="hr_id" id="hrSelect" class="form-control" required>
                                    <option value="">Loading HRs...</option>
                                </select>
                            </div>
                            <p class="small text-muted mt-2">
                                <i class="fe fe-info mr-1"></i> Selection is limited to HR personnel with fewer than 10
                                active assignments.
                            </p>
                        </div>
                    </div>

                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary rounded-pill"
                            data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Assign Representative</button>
                    </div>
                </form>

            </div>
        </div>
    </div>


    <?php include 'footer.php'; ?>
    <script>
        $(document).on('click', '.assign-hr', function () {
            const applicationId = $(this).data('id');

            $('#jobApplicationId').val(applicationId);
            $('#hrSelect').html('<option>Loading HRs...</option>');
            $('#assignHRModal').modal('show');

            $.get('fetch_available_hrs.php', function (res) {
                $('#hrSelect').html(res);
            });
        });

        // Submit assignment
        $('#assignHRForm').on('submit', function (e) {
            e.preventDefault();

            $.post('assign_hr.php', $(this).serialize(), function (res) {
                if (res.status === 'success') {
                    $('#assignHRModal').modal('hide');
                    location.reload(); // or reloadApplicants()
                } else {
                    ModalHelper.showAlert(res.message);
                }
            }, 'json');
        });


        $(document).on('click', '.view-screening', function () {
            const applicationId = $(this).data('id');
            const name = $(this).data('name');

            $('#applicantName').text(name);

            // Modern AI Neural Scan UI
            const loaderHtml = `
                <div class="ai-modern-container">
                    <div class="ai-orb-wrapper">
                        <div class="ai-scan-ring"></div>
                        <div class="ai-orb">
                            <i class="fe fe-cpu"></i>
                            <div class="ai-scan-bar"></div>
                        </div>
                    </div>
                    <h4 class="ai-processing-title">AI Neural Analysis in Progress...</h4>
                    <div class="ai-modern-steps">
                        <div class="ai-modern-step" id="step1">
                            <i class="fe fe-file-text"></i>
                            <span>Extracting Resume Data</span>
                        </div>
                        <div class="ai-modern-step" id="step2">
                            <i class="fe fe-target"></i>
                            <span>Matching Qualifications</span>
                        </div>
                        <div class="ai-modern-step" id="step3">
                            <i class="fe fe-activity"></i>
                            <span>Calculating Fit Score</span>
                        </div>
                    </div>
                </div>
            `;

            $('#screeningContent').html(loaderHtml);
            $('#screeningModal').modal('show');

            // Staggered sequence for the premium steps
            setTimeout(() => { $('#step1').addClass('active'); }, 400);
            setTimeout(() => { $('#step1').removeClass('active').addClass('done'); $('#step1 i').attr('class', 'fe fe-check'); $('#step2').addClass('active'); }, 1400);
            setTimeout(() => { $('#step2').removeClass('active').addClass('done'); $('#step2 i').attr('class', 'fe fe-check'); $('#step3').addClass('active'); }, 2400);

            // Fetch results after the scan feels "complete"
            setTimeout(() => {
                $.post('fetch_screening_results.php', {
                    job_application_id: applicationId
                }, function (res) {
                    $('#screeningContent').fadeOut(300, function () {
                        $(this).html(res).fadeIn(400);
                    });
                });
            }, 3800);
        });

        // Handle Status Update Buttons (Forward to Interview / Failed)
        $(document).on('click', '.update-status-btn', function () {
            const appId = $(this).data('id');
            const status = $(this).data('status');
            const actionText = status === 'passed' ? 'forward this applicant to interview' : 'mark this applicant as failed';

            const titleText = status === 'passed' ? 'Forward to Interview?' : 'Mark as Failed?';
            const confirmBtnText = status === 'passed' ? 'Yes, Forward' : 'Yes, Fail';

            Swal.fire({
                title: titleText,
                text: 'Are you sure you want to ' + actionText + '?',
                icon: status === 'passed' ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: status === 'passed' ? '#28a745' : '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('update_application_status.php', {
                        job_application_id: appId,
                        status: status
                    }, function (res) {
                        if (res.status === 'success') {
                            $('#screeningModal').modal('hide');
                            location.reload();
                        } else {
                            ModalHelper.showAlert('Error: ' + res.message);
                        }
                    }, 'json')
                        .fail(function () {
                            ModalHelper.showAlert('Server error occurred.');
                        });
                }
            });
        });
    </script>

</body>

</html>