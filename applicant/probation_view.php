<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$pageTitle = "My Probation Status";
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
                <div class="row justify-content-center">
                    <div class="col-12 col-lg-10">
                        <div class="row align-items-center mb-4">
                            <div class="col">
                                <h1 class="h3 mb-1 fw-bold">Probation Journey</h1>
                                <p class="text-muted mb-0">Monitor your performance and feedback during your first 90
                                    days.</p>
                            </div>
                        </div>

                        <div id="loading" class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                        </div>

                        <div id="probationContent" style="display:none;">
                            <!-- Status Card -->
                            <div class="card glass-card mb-4 border-0">
                                <div class="card-body p-4">
                                    <div class="row align-items-center mb-4">
                                        <div class="col-md-6">
                                            <small class="text-muted text-uppercase fw-600"
                                                style="font-size: 0.7rem;">Current Phase</small>
                                            <h2 class="h3 mb-1 fw-bold" id="probationStatusText">Active</h2>
                                            <p class="text-muted mb-0 small">Started on <span id="startDate"
                                                    class="font-weight-bold"><?= date('M d, Y') ?></span></p>
                                        </div>
                                        <div class="col-md-6 text-md-right mt-3 mt-md-0">
                                            <div class="d-inline-block text-center">
                                                <h2 class="h2 mb-0 font-weight-bold text-primary" id="daysLeft">0</h2>
                                                <small class="text-muted text-uppercase fw-600">Days Remaining</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="progress mb-3 shadow-sm"
                                        style="height: 12px; border-radius: 10px; background: #f1f5f9;">
                                        <div id="progressBar" class="progress-bar" role="progressbar"
                                            style="width: 0%; background: linear-gradient(90deg, var(--primary), var(--primary-light));"
                                            aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted font-weight-bold" id="progressText">0% Journey
                                            Completed</small>
                                        <small class="text-muted">Target: 90 Days</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Reviews Section -->
                            <div class="row">
                                <div class="col-12">
                                    <h5 class="mb-3">Reviews & Feedback</h5>
                                    <div id="reviewsList">
                                        <!-- Reviews specific cards will go here -->
                                    </div>
                                    <div id="noReviews" class="alert alert-info" style="display:none;">
                                        No reviews have been conducted yet.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="errorState" class="alert alert-warning" style="display:none;">
                            Your probation details could not be found. If you recently joined, please wait for HR to
                            verify your onboarding.
                        </div>

                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function () {
            // Load Probation Data
            $.getJSON('get_my_probation.php', function (resp) {
                $('#loading').hide();

                if (resp.status === 'not_found') {
                    $('#errorState').show();
                    return;
                }

                if (resp.status === 'success') {
                    const p = resp.probation;
                    const reviews = resp.reviews;

                    $('#probationContent').show();

                    // Populate Header
                    $('#probationStatusText').text(p.probation_status);
                    if (p.probation_status === 'Active') $('#probationStatusText').addClass('text-success');
                    else if (p.probation_status === 'Regular') $('#probationStatusText').addClass('text-primary');
                    else $('#probationStatusText').addClass('text-danger');

                    $('#startDate').text(moment(p.start_date).format('MMM D, YYYY'));
                    $('#daysLeft').text(p.days_remaining > 0 ? p.days_remaining : 0);

                    // Progress Bar
                    $('#progressBar').css('width', p.progress_percent + '%').attr('aria-valuenow', p.progress_percent);
                    $('#progressText').text(p.progress_percent + '% of 90 Days Completed');

                    // Reviews
                    if (reviews.length > 0) {
                        let html = '';
                        reviews.forEach(r => {
                            let statusColor = r.hr_status === 'Pass' ? 'success' : 'danger';
                            html += `
                                <div class="card glass-card mb-3 border-0">
                                    <div class="card-body p-4">
                                        <div class="row align-items-center">
                                            <div class="col-md-2 text-center border-right">
                                                <h3 class="mb-0 font-weight-bold">${r.review_day}</h3>
                                                <small class="text-muted text-uppercase fw-600" style="font-size: 0.65rem;">Day Milestone</small>
                                            </div>
                                            <div class="col-md-7 pl-md-4 mt-3 mt-md-0">
                                                <p class="mb-1 small text-muted text-uppercase fw-600">Performance Feedback:</p>
                                                <p class="text-dark mb-0 h6 font-weight-normal" style="line-height: 1.5;">"${r.hr_notes}"</p>
                                            </div>
                                            <div class="col-md-3 text-md-right mt-3 mt-md-0">
                                                <span class="badge badge-${statusColor} px-3 py-2" style="border-radius: 2rem;">Decision: ${r.hr_status.toUpperCase()}</span>
                                                <br>
                                                <small class="text-muted d-block mt-2">Evaluated on ${moment(r.review_date).format('MMM D, YYYY')}</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        $('#reviewsList').html(html);
                    } else {
                        $('#noReviews').show();
                    }
                }
            }).fail(function () {
                $('#loading').hide();
                $('#errorState').text('Failed to load data.').show();
            });
        });
    </script>
</body>

</html>