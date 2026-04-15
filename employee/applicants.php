<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']); // Only HR can view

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
                <div class="row justify-content-between mb-3">
                    <div class="col-6">
                        <h1 class="page-title">Screening Applicants</h1>
                    </div>
                    <div class="col-6 text-right">
                        <input type="text" id="searchName" class="form-control form-control-sm d-inline-block w-auto"
                            placeholder="Search name...">
                        <button class="btn btn-sm btn-primary" onclick="loadApplicants()">Search</button>
                    </div>
                </div>

                <div class="card card-fill">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" id="statusTabs">
                            <li class="nav-item">
                                <a class="nav-link active" href="#" data-status="screening">For Screening</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#" data-status="passed">Passed</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#" data-status="failed">Failed</a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped" id="applicantsTable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Job Applied</th>
                                    <th>Resume</th>
                                    <th>Status</th>
                                    <th>Applied At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>

    <!-- DataTables & AJAX -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- Modal for Screening -->
    <div class="modal fade" id="screeningModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Screening Results – <span id="applicantName"></span></h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="screeningContent" class="text-center text-muted">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let hr_id = "<?php echo $_SESSION['user_id'] ?>";
        let currentStatus = 'screening';

        function loadApplicants(name = '') {
            $('#applicantsTable').DataTable({
                destroy: true,
                processing: true,
                serverSide: false, // Client-side processing for simplicity with this data volume
                ajax: {
                    url: 'applicant_list_ajax.php',
                    data: { name: name, hr_id: hr_id, status_filter: currentStatus },
                    dataSrc: 'data'
                },
                columns: [
                    { data: 'id' },
                    { data: 'fullname' },
                    { data: 'email' },
                    { data: 'job_title' },
                    {
                        data: 'resume',
                        render: function (data) {
                            if (data) {
                                return `<a href="../${data}" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>`;
                            } else {
                                return 'N/A';
                            }
                        }
                    },
                    {
                        data: 'status',
                        render: function (data) {
                            let badgeClass = 'bg-warning text-dark';
                            let label = data.replace(/_/g, ' ').toUpperCase();

                            if (data === 'assigned') { label = 'Assigned'; badgeClass = 'bg-info text-white'; }
                            else if (data === 'passed_screening') { label = 'Reviewed'; badgeClass = 'bg-primary text-white'; }
                            else if (['passed', 'scheduled_initial', 'passed_initial', 'scheduled_final', 'hired'].includes(data)) {
                                label = data.replace(/_/g, ' ').toUpperCase();
                                if (data === 'passed') label = 'PASSED SCREENING';
                                badgeClass = 'bg-success text-white';
                            }
                            else if (['failed', 'failed_initial', 'rejected'].includes(data)) {
                                label = data.replace(/_/g, ' ').toUpperCase();
                                badgeClass = 'bg-danger text-white';
                            }

                            return `<span class="badge ${badgeClass}">${label}</span>`;
                        }
                    },
                    { data: 'applied_at' },
                    {
                        data: 'id',
                        render: function (data, type, row) {
                            let name = row.fullname.replace(/'/g, "\\'");
                            let btnText = 'AI Screening';
                            let btnClass = 'btn-primary';

                            if (row.status === 'passed' || row.status === 'failed') {
                                btnText = 'View Results';
                                btnClass = 'btn-secondary';
                            }

                            return `<button class="btn btn-sm ${btnClass} view-screening" 
                            onclick="openScreening(${data}, '${name}')">
                            ${btnText}
                            </button>`;
                        }
                    }
                ],
                order: [[6, 'desc']]
            });
        }

        // Tab Handling
        $('#statusTabs .nav-link').on('click', function (e) {
            e.preventDefault();
            $('#statusTabs .nav-link').removeClass('active');
            $(this).addClass('active');

            currentStatus = $(this).data('status');
            loadApplicants($('#searchName').val());
        });

        function openScreening(id, name) {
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
                $.post('../admin/fetch_screening_results.php', {
                    job_application_id: id
                }, function (res) {
                    $('#screeningContent').fadeOut(300, function () {
                        $(this).html(res).fadeIn(400);
                    });
                });
            }, 3800);
        }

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
                    $.post('../admin/update_application_status.php', {
                        job_application_id: appId,
                        status: status
                    }, function (res) {
                        if (res.status === 'success') {
                            $('#screeningModal').modal('hide');
                            loadApplicants();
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

        // Search button
        $('#searchName').on('keyup', function () {
            let name = $(this).val();
            loadApplicants(name);
        });

        // Load initially
        $(document).ready(function () {
            loadApplicants();
        });
    </script>