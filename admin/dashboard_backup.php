<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

/* ============================
   INITIALIZATION
   ============================ */

$pendingCount = 0;
$onboardingCount = 0;
$jobsCount = 0;
$systemSpeed = 0;

$pendingList = [];
$onboardingList = [];
$recentJobs = [];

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

                <!-- PAGE HEADER -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h1 class="page-title">Admin Dashboard</h1>
                        <p class="text-muted">Overview of recruitment and onboarding activities</p>
                    </div>
                </div>

                <!-- DASHBOARD CARDS -->
                <div class="row mb-4">

                    <!-- Pending Applicants -->
                    <div class="col-md-3">
                        <div class="card shadow border-0 bg-warning text-white rounded-lg cursor-pointer"
                            data-toggle="modal" data-target="#pendingApplicantsModal">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="circle circle-md bg-white-transparent mr-3">
                                        <i class="fe fe-users fe-20 text-white"></i>
                                    </div>
                                    <h6 class="mb-0 text-white opacity-8 text-uppercase small font-weight-bold">Pending
                                    </h6>
                                </div>
                                <h2 class="h1 mb-0 font-weight-bold" id="stats-pending"><?= $pendingCount ?></h2>
                                <p class="small mb-0 mt-2 opacity-7">Waiting for action</p>
                            </div>
                        </div>
                    </div>

                    <!-- Onboarding Applicants -->
                    <div class="col-md-3">
                        <div class="card shadow border-0 bg-success text-white rounded-lg cursor-pointer"
                            data-toggle="modal" data-target="#onboardingApplicantsModal">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="circle circle-md bg-white-transparent mr-3">
                                        <i class="fe fe-user-check fe-20 text-white"></i>
                                    </div>
                                    <h6 class="mb-0 text-white opacity-8 text-uppercase small font-weight-bold">
                                        Onboarding</h6>
                                </div>
                                <h2 class="h1 mb-0 font-weight-bold" id="stats-onboarding"><?= $onboardingCount ?></h2>
                                <p class="small mb-0 mt-2 opacity-7">Passed & Ready</p>
                            </div>
                        </div>
                    </div>

                    <!-- Total Jobs -->
                    <div class="col-md-3">
                        <div class="card shadow border-0 bg-info text-white rounded-lg">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="circle circle-md bg-white-transparent mr-3">
                                        <i class="fe fe-briefcase fe-20 text-white"></i>
                                    </div>
                                    <h6 class="mb-0 text-white opacity-8 text-uppercase small font-weight-bold">Jobs
                                    </h6>
                                </div>
                                <h2 class="h1 mb-0 font-weight-bold" id="stats-jobs"><?= $jobsCount ?></h2>
                                <p class="small mb-0 mt-2 opacity-7">Open positions</p>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Speed -->
                    <div class="col-md-3">
                        <div class="card shadow border-0 bg-primary text-white rounded-lg">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="circle circle-md bg-white-transparent mr-3">
                                        <i class="fe fe-zap fe-20 text-white"></i>
                                    </div>
                                    <h6 class="mb-0 text-white opacity-8 text-uppercase small font-weight-bold">Speed
                                    </h6>
                                </div>
                                <h2 class="h1 mb-0 font-weight-bold"><?= number_format($systemSpeed, 1) ?></h2>
                                <p class="small mb-0 mt-2 opacity-7">Efficiency Score</p>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- CHARTS ROW -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card shadow mb-4">
                            <div class="card-header">
                                <strong class="card-title">Job Applications by Category</strong>
                            </div>
                            <div class="card-body">
                                <canvas id="barChart" width="400" height="150"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow mb-4">
                            <div class="card-header">
                                <strong class="card-title">Hiring Success Rate</strong>
                            </div>
                            <div class="card-body">
                                <canvas id="doughnutChart" width="400" height="300"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RECENT JOB POSTINGS -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow border-0 rounded-lg">
                            <div
                                class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                                <strong class="card-title h5 mb-0 text-dark font-weight-bold">Recent Job
                                    Postings</strong>
                                <a href="jobs.php" class="btn btn-sm btn-outline-primary rounded-pill px-4">Manage
                                    Vacancies</a>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead
                                            class="bg-light-lighter text-uppercase small font-weight-bold text-muted">
                                            <tr>
                                                <th class="border-0 px-4">Title</th>
                                                <th class="border-0">Category</th>
                                                <th class="border-0 text-center">Posted Date</th>
                                                <th class="border-0 text-right px-4">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody id="recent-jobs-body">
                                            <?php if (empty($recentJobs)): ?>
                                                <tr>
                                                    <td colspan="4" class="text-center py-5 text-muted h6">No job postings
                                                        available.</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($recentJobs as $job): ?>
                                                    <tr>
                                                        <td class="px-4 align-middle">
                                                            <div class="d-flex align-items-center">
                                                                <div class="badge badge-light-primary mr-2 p-2 rounded-circle">
                                                                    <i class="fe fe-file-text"></i>
                                                                </div>
                                                                <span
                                                                    class="font-weight-bold text-dark"><?= htmlspecialchars($job['title']) ?></span>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle"><span
                                                                class="badge badge-light px-3 py-2 text-primary font-weight-bold shadow-sm"><?= htmlspecialchars(ucwords(str_replace('-', ' ', $job['jobType']))) ?></span>
                                                        </td>
                                                        <td class="align-middle text-center"><small
                                                                class="text-muted font-weight-bold"><i
                                                                    class="fe fe-calendar mr-1"></i>
                                                                <?= date('M d, Y', strtotime($job['created_at'])) ?></small>
                                                        </td>
                                                        <td class="align-middle text-right px-4">
                                                            <span
                                                                class="badge badge-pill badge-<?= $job['status'] == 1 ? 'success' : 'danger' ?> px-3 shadow-sm">
                                                                <?= $job['status'] == 1 ? 'Active' : 'Draft' ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- ============================
     PENDING APPLICANTS MODAL
============================ -->
    <div class="modal fade" id="pendingApplicantsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Pending Applicants</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>

                <div class="modal-body p-0">
                    <table class="table table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Applicant</th>
                                <th>Job Applied</th>
                                <th>Date Applied</th>
                            </tr>
                        </thead>
                        <tbody id="pending-list-body">
                            <?php if (empty($pendingList)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted p-3">
                                        No pending applicants
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pendingList as $p): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($p['fullname']) ?></td>
                                        <td><?= htmlspecialchars($p['job_title']) ?></td>
                                        <td><?= date('M d, Y h:i A', strtotime($p['applied_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <!-- ============================
     ONBOARDING APPLICANTS MODAL
============================ -->
    <div class="modal fade" id="onboardingApplicantsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Applicants Ready for Onboarding</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>

                <div class="modal-body p-0">
                    <table class="table table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Applicant</th>
                                <th>Job Position</th>
                            </tr>
                        </thead>
                        <tbody id="onboarding-list-body">
                            <?php if (empty($onboardingList)): ?>
                                <tr>
                                    <td colspan="2" class="text-center text-muted p-3">
                                        No onboarding candidates
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($onboardingList as $o): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($o['fullname']) ?></td>
                                        <td><?= htmlspecialchars($o['job_title']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <style>
        .cursor-pointer {
            cursor: pointer;
        }
    </style>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function () {
            // Charts
            var barChartCtx = document.getElementById('barChart').getContext('2d');
            var doughnutChartCtx = document.getElementById('doughnutChart').getContext('2d');
            var myBarChart, myDoughnutChart;

            function fetchDashboardStats() {
                $.getJSON('api_dashboard_stats.php', function (data) {
                    // Update Counts
                    $('#stats-pending').text(data.pendingCount);
                    $('#stats-onboarding').text(data.onboardingCount);
                    $('#stats-jobs').text(data.jobsCount);

                    // --- BAR CHART: Job Categories ---
                    if (!data.jobCategories || data.jobCategories.length === 0) {
                        if (myBarChart) {
                            myBarChart.destroy();
                            myBarChart = null;
                        }
                        let ctx = document.getElementById('barChart').getContext('2d');
                        ctx.clearRect(0, 0, 400, 150);
                        ctx.font = "14px Arial";
                        ctx.fillStyle = "#888";
                        ctx.textAlign = "center";
                        ctx.fillText("No application data by category", 200, 75);
                    } else {
                        let labels = data.jobCategories.map(item => item.category);
                        let counts = data.jobCategories.map(item => item.count);

                        if (myBarChart) {
                            myBarChart.data.labels = labels;
                            myBarChart.data.datasets[0].data = counts;
                            myBarChart.update();
                        } else {
                            myBarChart = new Chart(barChartCtx, {
                                type: 'bar',
                                data: {
                                    labels: labels,
                                    datasets: [{
                                        label: 'Applications',
                                        data: counts,
                                        backgroundColor: '#2f80ed',
                                        borderColor: '#2f80ed',
                                        borderWidth: 1
                                    }]
                                },
                                options: {
                                    scales: {
                                        yAxes: [{
                                            ticks: { beginAtZero: true }
                                        }]
                                    }
                                }
                            });
                        }
                    }

                    // --- DOUGHNUT CHART: Hiring Stats ---
                    if (!data.hiringStats || data.hiringStats.length === 0) {
                         if (myDoughnutChart) {
                            myDoughnutChart.destroy();
                            myDoughnutChart = null;
                        }
                        let ctx = document.getElementById('doughnutChart').getContext('2d');
                        ctx.clearRect(0, 0, 400, 300);
                        ctx.font = "14px Arial";
                        ctx.fillStyle = "#888";
                        ctx.textAlign = "center";
                        ctx.fillText("No hiring data yet", 200, 150);
                    } else {
                        let hLabels = data.hiringStats.map(item => item.status.charAt(0).toUpperCase() + item.status.slice(1));
                        let hCounts = data.hiringStats.map(item => item.count);
                        let hColors = data.hiringStats.map(item => item.status === 'hired' ? '#10b981' : '#ef4444');

                        if (myDoughnutChart) {
                            myDoughnutChart.data.labels = hLabels;
                            myDoughnutChart.data.datasets[0].data = hCounts;
                            myDoughnutChart.data.datasets[0].backgroundColor = hColors;
                            myDoughnutChart.update();
                        } else {
                            myDoughnutChart = new Chart(doughnutChartCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: hLabels,
                                    datasets: [{
                                        data: hCounts,
                                        backgroundColor: hColors,
                                        borderColor: '#ffffff',
                                        borderWidth: 2
                                    }]
                                },
                                options: {
                                    cutoutPercentage: 70,
                                    legend: { position: 'bottom' }
                                }
                            });
                        }
                    }

                    // Update Recent Jobs Table
                    let jobsHtml = '';
                    if (!data.recentJobs || data.recentJobs.length === 0) {
                        jobsHtml = '<tr><td colspan="4" class="text-center py-5 text-muted h6">No job postings available.</td></tr>';
                    } else {
                        data.recentJobs.forEach(job => {
                            let statusBadge = job.status == 1
                                ? '<span class="badge badge-pill badge-success px-3 shadow-sm">Active</span>'
                                : '<span class="badge badge-pill badge-danger px-3 shadow-sm">Draft</span>';

                            jobsHtml += `
                            <tr>
                                <td class="px-4 align-middle">
                                    <div class="d-flex align-items-center">
                                        <div class="badge badge-light-primary mr-2 p-2 rounded-circle">
                                            <i class="fe fe-file-text"></i>
                                        </div>
                                        <span class="font-weight-bold text-dark">${job.title}</span>
                                    </div>
                                </td>
                                <td class="align-middle"><span class="badge badge-light px-3 py-2 text-primary font-weight-bold shadow-sm">${job.job_type.replace('-', ' ')}</span></td>
                                <td class="align-middle text-center"><small class="text-muted font-weight-bold"><i class="fe fe-calendar mr-1"></i> ${new Date(job.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</small></td>
                                <td class="align-middle text-right px-4">${statusBadge}</td>
                            </tr>
                        `;
                        });
                    }
                    $('#recent-jobs-body').html(jobsHtml);

                    // Update Pending Modal List
                    let pendingHtml = '';
                    if (!data.pendingList || data.pendingList.length === 0) {
                        pendingHtml = '<tr><td colspan="3" class="text-center text-muted p-3">No pending applicants</td></tr>';
                    } else {
                        data.pendingList.forEach(p => {
                            pendingHtml += `
                            <tr>
                                <td>${p.fullname}</td>
                                <td>${p.job_title}</td>
                                <td>${p.applied_formatted}</td>
                            </tr>
                        `;
                        });
                    }
                    $('#pending-list-body').html(pendingHtml);

                    // Update Onboarding Modal List
                    let onboardingHtml = '';
                    if (!data.onboardingList || data.onboardingList.length === 0) {
                        onboardingHtml = '<tr><td colspan="2" class="text-center text-muted p-3">No onboarding candidates</td></tr>';
                    } else {
                        data.onboardingList.forEach(o => {
                            onboardingHtml += `
                            <tr>
                                <td>${o.fullname}</td>
                                <td>${o.job_title}</td>
                            </tr>
                        `;
                        });
                    }
                    $('#onboarding-list-body').html(onboardingHtml);

                }).fail(function (jqxhr, textStatus, error) {
                    console.error("Dashboard Stats Fetch Failed: " + textStatus + ", " + error);
                });
            }

            // Poll every 5 seconds
            setInterval(fetchDashboardStats, 5000);
            // Initial fetch
            fetchDashboardStats();
        });
    </script>
</body>

</html>