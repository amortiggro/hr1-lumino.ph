<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$conn = $pdo->open();
$userId = $_SESSION['user_id'];

/* ============================
   INITIALIZATION
   ============================ */

$totalApps = 0;
$totalInterviews = 0;
$totalBadges = 0;
$tStatus = 'NONE';
$activities = [];
$peerReviewsList = [];

// Fetch initial data for PHP rendering (optional, but good for SEO/No-JS fallback if needed)
// For now we rely on JS for the stats, but we can fetch the timeline/reviews in PHP if we want immediate render
// or just rely on the existing PHP logic in the file I'm replacing? 
// The previous file had PHP fetching logic. I should probably keep it if I want server-side render, 
// OR I can fully switch to JS fetching.
// The previous file mixed PHP fetching for the timeline/reviews and JS for the counters/charts.
// I'll keep the PHP fetching for the timeline and reviews so they appear immediately.

// ... (PHP Fetching Logic from previous file) ...
$stmt = $conn->prepare("
    SELECT 
        ja.id AS app_id, ja.applied_at, j.title AS job_title, ja.status, 
        sa.interview_result, sa.schedule_date, sa.schedule_time, sa.schedule_location, 
        sa.hiring_request_sent, hr.status AS hiring_decision,
        os_o.schedule_date AS orientation_date, os_o.schedule_time AS orientation_time, os_o.location AS orientation_loc,
        os_t.schedule_date AS training_date, os_t.schedule_time AS training_time, os_t.location AS training_loc
    FROM job_applications ja
    JOIN jobs j ON j.id = ja.job_id
    LEFT JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
    LEFT JOIN hiring_requests hr ON hr.scheduled_appointment_id = sa.id
    LEFT JOIN onboarding_schedules os_o ON os_o.scheduled_appointment_id = sa.id AND os_o.type = 'orientation'
    LEFT JOIN onboarding_schedules os_t ON os_t.scheduled_appointment_id = sa.id AND os_t.type = 'training'
    WHERE ja.user_id = ?
    ORDER BY ja.applied_at DESC
");
$stmt->execute([$userId]);
$apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($apps as $app) {
    // 1. Application Submitted
    $activities[] = [
        'date' => $app['applied_at'],
        'icon' => 'fe-file-plus',
        'color' => 'bg-primary',
        'text' => 'Applied for <strong>' . htmlspecialchars($app['job_title']) . '</strong>'
    ];
    // 2. Interview Scheduled
    if ($app['schedule_date']) {
        $activities[] = [
            'date' => $app['schedule_date'] . ' ' . $app['schedule_time'],
            'icon' => 'fe-calendar',
            'color' => 'bg-info',
            'text' => 'Interview scheduled for <strong>' . htmlspecialchars($app['job_title']) . '</strong>'
        ];
    }
    // 3. Interview Result
    if ($app['interview_result']) {
        $color = $app['interview_result'] === 'passed' ? 'bg-success' : 'bg-danger';
        $activities[] = [
            'date' => $app['schedule_date'],
            'icon' => $app['interview_result'] === 'passed' ? 'fe-check-circle' : 'fe-x-circle',
            'color' => $color,
            'text' => 'Interview result: <strong>' . strtoupper($app['interview_result']) . '</strong>'
        ];
    }
    // 4. Hiring Decision
    if ($app['hiring_decision']) {
        $color = $app['hiring_decision'] === 'approved' ? 'bg-success' : 'bg-secondary';
        $activities[] = [
            'date' => $app['schedule_date'],
            'icon' => 'fe-briefcase',
            'color' => $color,
            'text' => 'Hiring Decision: <strong>' . ucfirst($app['hiring_decision']) . '</strong>'
        ];
    }
    // 5. Orientation
    if ($app['orientation_date']) {
        $activities[] = [
            'date' => $app['orientation_date'] . ' ' . $app['orientation_time'],
            'icon' => 'fe-map-pin',
            'color' => 'bg-info',
            'text' => 'Orientation Scheduled at <strong>' . htmlspecialchars($app['orientation_loc']) . '</strong>'
        ];
    }
    // 6. Training
    if ($app['training_date']) {
        $activities[] = [
            'date' => $app['training_date'] . ' ' . $app['training_time'],
            'icon' => 'fe-book-open',
            'color' => 'bg-warning',
            'text' => 'Training Scheduled at <strong>' . htmlspecialchars($app['training_loc']) . '</strong>'
        ];
    }
}

// Badges
$mb_acts = $conn->prepare("SELECT mb.badge_name, ub.awarded_at FROM user_badges ub JOIN milestone_badges mb ON mb.id = ub.badge_id WHERE ub.user_id = ?");
$mb_acts->execute([$userId]);
foreach ($mb_acts->fetchAll() as $r) {
    if (!empty($r['awarded_at'])) {
        $activities[] = [
            'date' => $r['awarded_at'],
            'icon' => 'fe-award',
            'color' => 'bg-warning',
            'text' => 'Earned the <strong>' . htmlspecialchars($r['badge_name']) . '</strong> badge!'
        ];
    }
}

// Sort activities
usort($activities, function ($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Peer Reviews
$peerReviews = $conn->prepare("
    SELECT pr.id, CONCAT_WS(' ', r.firstname, r.lastname) AS reviewer_name, pr.review_text, pr.rating, pr.created_at
    FROM peer_reviews pr INNER JOIN users r ON r.id = pr.reviewer_id
    WHERE pr.reviewee_id = :user_id ORDER BY pr.created_at DESC
");
$peerReviews->execute(['user_id' => $userId]);
$peerReviewsList = $peerReviews->fetchAll(PDO::FETCH_ASSOC);


include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php';
        include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        
                        <!-- Header & Date Picker (Admin Style) -->
                        <div class="row align-items-center mb-2">
                            <div class="col">
                                <h2 class="h5 page-title">Applicant Dashboard</h2>
                                <p class="text-muted mb-0">Welcome back, <?= explode(' ', $_SESSION['fullname'])[0] ?>!</p>
                            </div>
                            <div class="col-auto">
                                <form class="form-inline">
                                    <div class="form-group d-none d-lg-inline">
                                        <label for="reportrange" class="sr-only">Date Ranges</label>
                                        <div id="reportrange" class="px-2 py-2 text-muted">
                                            <span class="small"></span>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <button type="button" class="btn btn-sm"><span class="fe fe-refresh-ccw fe-16 text-muted"></span></button>
                                        <button type="button" class="btn btn-sm mr-2"><span class="fe fe-filter fe-16 text-muted"></span></button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Top 4 Metric Cards (Admin Style) -->
                        <div class="row my-4">
                            <div class="col-md-3">
                                <div class="card shadow mb-4">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <small class="text-muted mb-1">Applications</small>
                                                <h3 class="card-title mb-0" id="stats-apps">0</h3>
                                                <p class="small text-muted mb-0"><span class="fe fe-file-text fe-12 text-primary"></span><span>Active Cases</span></p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar-blue"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card shadow mb-4">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <small class="text-muted mb-1">Interviews</small>
                                                <h3 class="card-title mb-0" id="stats-interviews">0</h3>
                                                <p class="small text-muted mb-0"><span class="fe fe-calendar fe-12 text-success"></span><span>Upcoming</span></p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar-green"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card shadow mb-4">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <small class="text-muted mb-1">Training</small>
                                                <div id="trainingGauge" style="min-height: 50px;"></div>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="fe fe-book-open fe-32 text-warning"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card shadow mb-4">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <small class="text-muted mb-1">Badges</small>
                                                <h3 class="card-title mb-0" id="stats-badges">0</h3>
                                                <p class="small text-muted mb-0"><span class="fe fe-award fe-12 text-warning"></span><span>Earned</span></p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar-warn"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Main Content Rows -->
                        <div class="row">
                            
                            <!-- Application Activity (Main Chart) -->
                            <div class="col-md-8">
                                <div class="card shadow mb-4">
                                    <div class="card-header">
                                        <strong class="card-title">Application Activity</strong>
                                    </div>
                                    <div class="card-body">
                                        <div id="activityTimeline" style="min-height: 350px;"></div>
                                    </div>
                                </div>
                                
                                <!-- Timeline -->
                                <div class="card shadow mb-4">
                                    <div class="card-header">
                                        <strong class="card-title">Career Journey</strong>
                                    </div>
                                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                        <div id="journeyTimeline" class="list-group list-group-flush section bg-transparent">
                                            <!-- List Group Items for Timeline -->
                                            <?php foreach ($activities as $act): ?>
                                                <div class="list-group-item list-group-item-action bg-transparent">
                                                    <div class="row align-items-center">
                                                        <div class="col-auto">
                                                            <span class="circle circle-sm <?= $act['color'] ?>"><i class="fe <?= $act['icon'] ?> fe-16 text-white"></i></span>
                                                        </div>
                                                        <div class="col ml-n2">
                                                            <p class="mb-0 text-truncate"><?= $act['text'] ?></p>
                                                            <small class="text-muted"><?= date('M d, Y', strtotime($act['date'])) ?></small>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Config/Status Column -->
                            <div class="col-md-4">
                                
                                <!-- Status Donut -->
                                <div class="card shadow mb-4">
                                    <div class="card-header">
                                        <strong class="card-title">Application Status</strong>
                                    </div>
                                    <div class="card-body">
                                        <div id="statusChart" style="min-height: 250px; display: flex; justify-content: center;"></div>
                                    </div>
                                </div>

                                <!-- Action Center -->
                                <div class="card shadow mb-4">
                                    <div class="card-body text-center">
                                        <div class="avatar avatar-lg mt-4 mb-3">
                                            <a href="#!" class="d-inline-block">
                                                <span class="avatar-title rounded-circle border border-2 border-white shadow-sm bg-primary">
                                                    <i class="fe fe-navigation fe-24 text-white"></i>
                                                </span>
                                            </a>
                                        </div>
                                        <div class="card-text my-2">
                                            <strong class="card-title my-0">What's Next?</strong>
                                            <p class="small text-muted mb-0">Explore new opportunities or recognize a peer.</p>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <div class="row align-items-center justify-content-between">
                                            <div class="col-auto">
                                                <a href="../job_finder.php" class="small text-muted"><i class="fe fe-search fe-12 mr-1"></i> Jobs</a>
                                            </div>
                                            <div class="col-auto">
                                                <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#leaveReviewModal">Recognition</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Bottom Row: Recognition Table (Admin Table Style) -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card shadow mb-4">
                                    <div class="card-header">
                                        <strong class="card-title">Peer Recognition Received</strong>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-hover table-borderless table-striped mt-n3 mb-n1">
                                            <thead>
                                                <tr>
                                                    <th>Reviewer</th>
                                                    <th>Review</th>
                                                    <th>Rating</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($peerReviewsList)): ?>
                                                    <tr><td colspan="4" class="text-center text-muted">No recognitions yet.</td></tr>
                                                <?php else: ?>
                                                    <?php foreach ($peerReviewsList as $r): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($r['reviewer_name']) ?></td>
                                                            <td><?= htmlspecialchars($r['review_text']) ?></td>
                                                            <td>
                                                                <span class="badge badge-pill badge-warning"><?= $r['rating'] ?> Stars</span>
                                                            </td>
                                                            <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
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
            </div>
        </main>
    </div>

    <!-- MODALS -->
    <div class="modal fade" id="leaveReviewModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="leaveReviewForm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Leave a Review</h5><button type="button" class="close"
                            data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group"><label>Colleague</label><select name="reviewee_id" class="form-control"
                                required><?php $usersStmt = $conn->prepare("SELECT id, firstname, lastname FROM users WHERE role='applicant' AND id != ? ORDER BY firstname");
                                $usersStmt->execute([$userId]);
                                foreach ($usersStmt->fetchAll() as $u)
                                    echo "<option value='{$u['id']}'>{$u['firstname']} {$u['lastname']}</option>"; ?></select>
                        </div>
                        <div class="form-group"><label>Review</label><textarea name="review_text" class="form-control"
                                required></textarea></div>
                        <div class="form-group"><label>Rating (1-5)</label><input type="number" name="rating" min="1"
                                max="5" value="5" class="form-control" required></div>
                    </div>
                    <div class="modal-footer"><button class="btn btn-primary">Submit</button></div>
                </div>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <style>
        .card:hover {
            transform: translateY(-5px);
        }

        .img-fluid {
            max-width: 100%;
            height: auto;
        }
    </style>

<script>
        $(document).ready(function () {
            var trainingGauge = null, statusChart = null, activityChart = null;
            var primaryColor = '#1b68ff', successColor = '#3ad29f', warningColor = '#fd7e14';

            // Date Range Picker Initialization
            var start = moment().subtract(29, 'days');
            var end = moment();

            function cb(start, end) {
                $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
                fetchApplicantStats(start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
            }

            $('#reportrange').daterangepicker({
                startDate: start,
                endDate: end,
                ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                }
            }, cb);

            function updateSparklines() {
                $(".inlinebar-blue").sparkline([3, 2, 7, 5, 4, 6, 8], { type: "bar", width: "100%", height: "32", barColor: primaryColor });
                $(".inlinebar-green").sparkline([2, 5, 3, 7, 4, 6, 8], { type: "bar", width: "100%", height: "32", barColor: successColor });
                $(".inlinebar-warn").sparkline([2, 7, 5, 3, 4, 6, 8], { type: "bar", width: "100%", height: "32", barColor: warningColor });
            }

            function fetchApplicantStats(startDate, endDate) {
                // Build URL with params if they exist (handling the auto-refresh case)
                var url = 'api_dashboard_stats.php';
                if (startDate && endDate) {
                    url += '?start_date=' + startDate + '&end_date=' + endDate;
                } else {
                    var drp = $('#reportrange').data('daterangepicker');
                    if (drp) {
                        url += '?start_date=' + drp.startDate.format('YYYY-MM-DD') + '&end_date=' + drp.endDate.format('YYYY-MM-DD');
                    }
                }

                $.getJSON(url, function (data) {
                    $('#stats-apps').text(data.totalApps);
                    $('#stats-interviews').text(data.totalInterviews);
                    $('#stats-badges').text(data.totalBadges);
                    $('#notif-count').text(data.unreadNotifs);

                    // Render Journey Timeline
                    if (data.activities) {
                        var timelineHtml = '';
                        data.activities.forEach(function(act) {
                           timelineHtml += `
                            <div class="pb-4 d-flex">
                                <div class="mr-4 text-center mt-1" style="width: 40px;">
                                    <div class="circle circle-sm ${act.color} text-white mx-auto shadow">
                                        <i class="fe ${act.icon} fe-16"></i>
                                    </div>
                                    <div class="h-100 border-left mx-auto my-2 opacity-25" style="width: 2px;"></div>
                                </div>
                                <div class="flex-grow-1 pl-2">
                                    <small class="text-muted d-block font-weight-bold mb-1" style="font-size: 0.75rem;">${act.date_formatted}</small>
                                    <p class="mb-0 text-dark h6 font-weight-normal" style="font-size: 0.95rem;">${act.text}</p>
                                </div>
                            </div>
                           `;
                        });
                        $('#journeyTimeline').html(timelineHtml);
                    }

                    // Training Progress Gauge (Modernized)
                    var tStatus = (data.tStatus || 'NONE').toUpperCase();
                    var tPercent = 0;
                    if (tStatus === 'COMPLETED' || tStatus === 'VERIFIED') tPercent = 100;
                    else if (tStatus === 'IN_PROGRESS' || tStatus === 'ROUND_1' || tStatus === 'REVIEWING') tPercent = 50;
                    else if (tStatus === 'PENDING' || tStatus === 'SCHEDULED') tPercent = 25;

                    if (trainingGauge) { trainingGauge.updateSeries([tPercent]); }
                    else {
                        trainingGauge = new ApexCharts(document.querySelector("#trainingGauge"), {
                            series: [tPercent],
                            chart: { type: 'radialBar', height: 160, toolbar: { show: false } },
                            plotOptions: {
                                radialBar: {
                                    hollow: { size: '60%', background: 'transparent' },
                                    track: { background: '#f1f5f9', strokeWidth: '100%' },
                                    dataLabels: {
                                        name: { show: false },
                                        value: { fontSize: '18px', fontWeight: '700', color: primaryColor, offsetY: 7 }
                                    }
                                }
                            },
                            colors: [successColor],
                            stroke: { lineCap: 'round' }
                        });
                        trainingGauge.render();
                    }

                    // Status Chart (Modernized Donut)
                    var sLabels = data.appStatusStats.map(s => s.status.toUpperCase());
                    var sCounts = data.appStatusStats.map(s => parseInt(s.count));
                    if (statusChart) { statusChart.updateOptions({ labels: sLabels, series: sCounts }); }
                    else {
                        statusChart = new ApexCharts(document.querySelector("#statusChart"), {
                            series: sCounts,
                            labels: sLabels,
                            chart: { type: 'donut', height: 250, toolbar: { show: false } },
                            stroke: { show: false },
                            dataLabels: { enabled: false },
                            legend: { position: 'bottom', fontSize: '12px', fontWeight: '500', labels: { colors: '#64748b' } },
                            colors: [primaryColor, successColor, warningColor, '#818cf8', '#38bdf8'],
                            plotOptions: { pie: { donut: { size: '75%', labels: { show: true, total: { show: true, label: 'Applications', color: '#64748b' } } } } }
                        });
                        statusChart.render();
                    }

                    // Activity Timeline Chart
                    if (data.timeline && data.timeline.length > 0) {
                        var tDates = data.timeline.map(t => t.date);
                        var tCounts = data.timeline.map(t => parseInt(t.count));

                        if (activityChart) {
                            activityChart.updateOptions({ xaxis: { categories: tDates }, series: [{ data: tCounts }] });
                        } else {
                            activityChart = new ApexCharts(document.querySelector("#activityTimeline"), {
                                series: [{ name: 'Applications', data: tCounts }],
                                chart: { type: 'line', height: 200, toolbar: { show: false }, sparkline: { enabled: false } },
                                stroke: { curve: 'smooth', width: 3 },
                                colors: [primaryColor],
                                xaxis: { categories: tDates, labels: { style: { fontSize: '11px' } } },
                                yaxis: { labels: { style: { fontSize: '11px' } } },
                                tooltip: { theme: 'light' },
                                grid: { borderColor: '#f1f1f1' }
                            });
                            activityChart.render();
                        }
                    }

                    updateSparklines();
                });
            }

            // Initial Call
            cb(start, end);
            
            // Refresh every 30 seconds
            setInterval(function() {
                fetchApplicantStats();
            }, 30000);
            
            $('#leaveReviewForm').on('submit', function (e) {
                e.preventDefault();
                $.post('../peer_recognition/save_peer_review.php', $(this).serialize(), function (res) {
                    if (res.status === 'success') { $('#leaveReviewModal').modal('hide'); location.reload(); } else { alert(res.message); }
                }, 'json');
            });
        });
    </script>
</body>

</html>