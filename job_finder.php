<?php
session_start();
require_once 'config.php';
include_once 'helper.php';

$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['role']);
$isApplicant = $isLoggedIn && $_SESSION['role'] === 'applicant';
?>

<!doctype html>
<html lang="en">

<!-- Mirrored from themewagon.github.io/tinydash/dashboard-analytics.html by HTTrack Website Copier/3.x [XR&CO'2014], Thu, 14 Aug 2025 11:47:03 GMT -->
<!-- Added by HTTrack -->
<meta http-equiv="content-type" content="text/html;charset=utf-8" /><!-- /Added by HTTrack -->

<title><?php echo htmlspecialchars($sys_name); ?></title>
<!-- Simple bar CSS -->
<link rel="stylesheet" href="css/simplebar.css">
<!-- Fonts CSS -->
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<!-- Icons CSS -->
<link rel="stylesheet" href="css/feather.css">
<!-- Date Range Picker CSS -->
<link rel="stylesheet" href="css/daterangepicker.css">
<!-- App CSS -->
<link rel="stylesheet" href="css/app-light.css" id="lightTheme">
<link rel="stylesheet" href="css/applicant_modern.css?v=1.2">
<style>
    .wrapper .main-content {
        margin-left: 0 !important;
        padding-top: 0 !important;
    }

    .hero-section {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        padding: 80px 0;
        margin-bottom: -40px;
    }

    .search-container {
        position: relative;
        z-index: 10;
    }
</style>

<body class="vertical light">
    <div class="wrapper">
        <header class="border-bottom bg-white shadow-sm">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center py-3">

                    <!-- Brand -->
                    <div class="d-flex align-items-center">
                        <h5 class="mb-0 font-weight-bold text-primary">
                            <?= htmlspecialchars($sys_name); ?>
                        </h5>
                        <span class="badge badge-light ml-2">Careers</span>
                    </div>

                    <!-- User / Auth -->
                    <div>
                        <?php if ($isLoggedIn): ?>
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center" type="button"
                                    data-toggle="dropdown">
                                    <i class="fe fe-user mr-2"></i>
                                    <span><?= htmlspecialchars(ucwords($_SESSION['fullname'])); ?></span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow">
                                    <?php if ($_SESSION['role'] === 'applicant'): ?>
                                        <a class="dropdown-item" href="applicant/dashboard.php">
                                            <i class="fe fe-grid mr-2"></i> My Dashboard
                                        </a>
                                        <a class="dropdown-item" href="applicant/profile.php">
                                            <i class="fe fe-settings mr-2"></i> My Profile
                                        </a>
                                    <?php endif; ?>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item text-danger" href="auth/logout">
                                        <i class="fe fe-log-out mr-2"></i> Logout
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="index.php?t=apply" class="btn btn-primary btn-sm">
                                Sign In
                            </a>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </header>
        <section class="hero-section">
            <div class="container">
                <div class="text-center">
                    <h1 class="display-4 fw-bold mb-3 text-dark">
                        Find Your Next Career Opportunity
                    </h1>
                    <p class="text-muted lead mb-4 mx-auto" style="max-width: 600px;">
                        Discover open positions and apply directly to
                        <strong><?= htmlspecialchars($sys_name); ?></strong>. Your journey starts here.
                    </p>

                    <?php if (!$isLoggedIn): ?>
                        <div class="mt-4">
                            <a href="index.php?t=apply" class="btn btn-primary btn-lg px-5 mr-3">
                                <i class="fe fe-log-in mr-2"></i> Sign In
                            </a>
                            <a href="register.php" class="btn btn-outline-primary btn-lg px-5">
                                <i class="fe fe-user-plus mr-2"></i> Register
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="mt-3">
                            <span class="badge badge-primary px-4 py-2" style="font-size: 0.9rem;">
                                <i class="fe fe-check-circle mr-2"></i> Logged in as Applicant
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <main role="main" class="main-content">
            <div class="container search-container">

                <div class="card glass-card mb-5 border-0 shadow-lg">
                    <div class="card-body p-4 p-lg-5">
                        <h5 class="mb-4 font-weight-bold text-center text-primary text-uppercase"
                            style="letter-spacing: 1px; font-size: 0.85rem;">
                            Search Available Jobs
                        </h5>

                        <div class="row align-items-end">
                            <div class="col-md-5 mb-3 mb-md-0">
                                <label class="small text-muted font-weight-bold ml-1">What position?</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-transparent border-right-0"><i
                                                class="fe fe-briefcase text-muted"></i></span>
                                    </div>
                                    <input type="text" id="searchTitle" class="form-control border-left-0 pl-0"
                                        placeholder="Job title or keyword">
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <label class="small text-muted font-weight-bold ml-1">Where?</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-transparent border-right-0"><i
                                                class="fe fe-map-pin text-muted"></i></span>
                                    </div>
                                    <input type="text" id="searchLocation" class="form-control border-left-0 pl-0"
                                        placeholder="Location">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary btn-block py-2 fw-600" onclick="loadJobs()">
                                    <i class="fe fe-search mr-2"></i> Search Jobs
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center mb-4 mt-5">
                    <h4 class="mb-0 fw-bold">Available Jobs</h4>
                    <div class="flex-grow-1 border-bottom ml-4 opacity-10"></div>
                </div>

                <div id="jobsList" class="row">
                    <!-- Jobs loaded via AJAX -->
                </div>

            </div>
        </main>

    </div>

    <script src="js/jquery.min.js"></script>
    <script src="js/popper.min.js"></script>
    <script src="js/moment.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/simplebar.min.js"></script>
    <script src='js/daterangepicker.js'></script>
    <script src='js/jquery.stickOnScroll.js'></script>
    <script src="js/tinycolor-min.js"></script>
    <script src="js/config.js"></script>
    <script src="js/d3.min.js"></script>
    <script src="js/topojson.min.js"></script>
    <script src="js/datamaps.all.min.js"></script>
    <script src="js/datamaps-zoomto.js"></script>
    <script src="js/datamaps.custom.js"></script>
    <script src="js/Chart.min.js"></script>
    <script>
        /* defind global options */
        Chart.defaults.global.defaultFontFamily = base.defaultFontFamily;
        Chart.defaults.global.defaultFontColor = colors.mutedColor;
    </script>
    <script src="js/gauge.min.js"></script>
    <script src="js/jquery.sparkline.min.js"></script>
    <script src="js/apexcharts.min.js"></script>
    <script src="js/apexcharts.custom.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/apps.js"></script>
    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=UA-56159088-1"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }
        gtag('js', new Date());
        gtag('config', 'UA-56159088-1');
    </script>

    <!-- Apply Modal -->
    <div class="modal fade" id="applyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-card border-0">
                <form id="applyForm">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Apply for Position</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" name="job_id" id="applyJobId">

                        <div class="d-flex align-items-center mb-4 p-3 rounded"
                            style="background: rgba(var(--primary-rgb), 0.05); border: 1px solid rgba(var(--primary-rgb), 0.1);">
                            <div class="avatar avatar-sm mr-3">
                                <img src="<?= $avatar_path ?? 'assets/avatars/face-1.jpg' ?>" alt="..."
                                    class="avatar-img rounded-circle">
                            </div>
                            <div>
                                <small class="text-muted d-block line-height-1">Applying as</small>
                                <strong
                                    class="text-dark"><?= htmlspecialchars(ucwords($_SESSION['fullname'] ?? 'Applicant')) ?></strong>
                            </div>
                        </div>

                        <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?>">

                        <div class="form-group mb-0">
                            <label class="font-weight-bold small text-muted text-uppercase mb-2">Resume / CV
                                (Optional)</label>
                            <div class="custom-file">
                                <input type="file" name="resume" class="custom-file-input" id="resumeFile">
                                <label class="custom-file-label" for="resumeFile">Choose file...</label>
                            </div>
                            <small class="text-muted mt-2 d-block">PDF, DOCX or image files accepted.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-white px-4" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Submit Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Job Details Modal -->
    <div class="modal fade" id="jobDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content glass-card border-0">
                <div class="modal-header border-0">
                    <div class="d-flex flex-column">
                        <small class="text-primary font-weight-bold text-uppercase" style="letter-spacing: 1px;"
                            id="jobDetailCategory">Hiring Now</small>
                        <h4 class="modal-title fw-bold mt-1" id="jobDetailTitle">Job Details</h4>
                    </div>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-5">
                                <h6 class="font-weight-bold text-dark mb-3">
                                    <i class="fe fe-info mr-2 text-primary"></i>Description
                                </h6>
                                <div id="jobDetailDesc" class="text-muted text-justify line-height-lg"
                                    style="font-size: 0.95rem;"></div>
                            </div>

                            <div>
                                <h6 class="font-weight-bold text-dark mb-3">
                                    <i class="fe fe-list mr-2 text-primary"></i>Qualifications / Requirements
                                </h6>
                                <div id="jobDetailQual" class="text-muted text-justify line-height-lg"
                                    style="font-size: 0.95rem;"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="bg-light p-4 rounded-lg shadow-sm border">
                                <h6 class="font-weight-bold text-dark mb-3 small text-uppercase">Summary</h6>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Location</small>
                                    <span class="text-dark fw-600" id="jobDetailLoc">---</span>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Job Type</small>
                                    <span class="badge badge-light px-2" id="jobDetailType">---</span>
                                </div>
                                <div class="mb-0">
                                    <small class="text-muted d-block">Salary Range</small>
                                    <span class="text-success fw-bold" id="jobDetailSalary">---</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-white px-4" data-dismiss="modal">Close</button>
                    <?php if ($isLoggedIn && $_SESSION['role'] === 'applicant'): ?>
                        <button type="button" class="btn btn-primary px-5" id="btnApplyFromModal">Apply Now</button>
                    <?php else: ?>
                        <a href="index.php?t=apply" class="btn btn-primary px-5">Login to Apply</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="js/modal_helper.js"></script>
    <script>
        function loadJobs() {
            let title = $('#searchTitle').val();
            let location = $('#searchLocation').val();

            $.get('job_finder_ajax.php', { title, location }, function (data) {
                $('#jobsList').html(data);
            });
        }

        function applyJob(jobId) {
            $('#applyJobId').val(jobId);
            $('#jobDetailsModal').modal('hide'); // Close details if open
            $('#applyModal').modal('show');
        }

        function viewJobDetails(id, title_enc, desc_enc, qual_enc, location, type, salary) {
            // Decode encoded strings
            let title = decodeURIComponent(title_enc);
            let desc = decodeURIComponent(desc_enc);
            let qual = decodeURIComponent(qual_enc);

            $('#jobDetailTitle').text(title);
            $('#jobDetailDesc').html(desc);
            $('#jobDetailQual').html(qual);
            $('#jobDetailLoc').text(location);
            $('#jobDetailType').text(type);
            $('#jobDetailSalary').text(salary);

            // Setup Apply button in modal
            $('#btnApplyFromModal').off('click').on('click', function () {
                applyJob(id);
            });

            $('#jobDetailsModal').modal('show');
        }

        $('#applyForm').submit(function (e) {
            e.preventDefault();

            Swal.fire({
                title: 'Confirm Application?',
                text: 'Are you sure you want to submit your application for this position?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Submit it!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    let formData = new FormData(this);

                    // Show loading
                    Swal.fire({
                        title: 'Submitting...',
                        text: 'Please wait while we process your application.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: 'job_apply.php',
                        method: 'POST',
                        data: formData,
                        contentType: false,
                        processData: false,
                        dataType: 'json',
                        success: function (res) {
                            if (res.status === 'success') {
                                $('#applyModal').modal('hide');
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: 'Your application has been submitted successfully.',
                                    confirmButtonColor: '#3085d6'
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Oops...',
                                    text: res.message || 'Something went wrong!'
                                });
                            }
                        },
                        error: function (xhr, status, error) {
                            console.error(xhr.responseText);
                            Swal.fire({
                                icon: 'error',
                                title: 'System Error',
                                text: "An error occurred while submitting. Please try again later."
                            });
                        }
                    });
                }
            });
        });

        // Custom file input label update
        $(document).on('change', '.custom-file-input', function (e) {
            let fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').addClass("selected").html(fileName);
        });

        // Load jobs initially
        $(document).ready(loadJobs);
    </script>