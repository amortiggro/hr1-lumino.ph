<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();
$hrId = $_SESSION['user_id'];

/* ============================
   INITIALIZATION
   ============================ */

$totalAssigned = 0;
$totalInterviews = 0;
$totalTrainings = 0;
$totalFeedbacks = 0;

$todayList = [];
$assignedList = [];
$interviewList = [];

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
                        <!-- Header -->
                        <div class="row align-items-center mb-2">
                            <div class="col">
                                <h2 class="h5 page-title">HR Operations Hub</h2>
                                <p class="text-muted mb-0">Assigned Applicants, Productivity Trends & Outcomes</p>
                            </div>
                            <div class="col-auto">
                                <form class="form-inline">
                                    <div id="reportrange" class="px-2 py-2 text-muted">
                                        <span class="small"></span>
                                    </div>
                                    <button type="button" class="btn btn-sm"><span
                                            class="fe fe-refresh-ccw fe-16 text-muted"></span></button>
                                </form>
                            </div>
                        </div>

                        <!-- Top Row: Core Metrics (Analytics style) -->
                        <div class="row my-4">
                            <div class="col-md-3">
                                <div class="card shadow mb-4 clickable-card" data-toggle="modal"
                                    data-target="#assignedModal">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <small class="text-muted mb-1">Assigned</small>
                                                <h3 class="card-title mb-0" id="stats-assigned">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-users fe-12 text-primary"></span><span>Total</span>
                                                </p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar-blue"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card shadow mb-4 clickable-card" data-toggle="modal"
                                    data-target="#interviewModal">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <small class="text-muted mb-1">Interviews</small>
                                                <h3 class="card-title mb-0" id="stats-interviews">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-calendar fe-12 text-success"></span><span>Upcoming</span>
                                                </p>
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
                                                <small class="text-muted mb-1">Trainings</small>
                                                <h3 class="card-title mb-0" id="stats-trainings">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-book-open fe-12 text-info"></span><span>Active</span>
                                                </p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar-info"></span>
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
                                                <small class="text-muted mb-1">Decisions</small>
                                                <h3 class="card-title mb-0" id="stats-feedbacks">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-check-square fe-12 text-warning"></span><span>Pending</span>
                                                </p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar-warn"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Mid Row: Trends & Gauges (System + SaaS style) -->
                        <div class="row">
                            <div class="col-md-8">
                                <div class="card shadow mb-4">
                                    <div class="card-header"><strong class="card-title">Productivity Trends (Interviews
                                            Scheduled)</strong></div>
                                    <div class="card-body">
                                        <div id="trendChart"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card shadow mb-4">
                                    <div class="card-header"><strong class="card-title">Performance Metrics</strong>
                                    </div>
                                    <div class="card-body text-center">
                                        <div id="completionGauge"></div>
                                        <p class="text-muted small mt-n3">Interview Completion Rate</p>
                                        <div class="row mt-4">
                                            <div class="col-6 border-right">
                                                <h4 class="mb-0" id="perf-completed">0</h4>
                                                <p class="small text-muted mb-0">Completed</p>
                                            </div>
                                            <div class="col-6">
                                                <h4 class="mb-0" id="perf-total">0</h4>
                                                <p class="small text-muted mb-0">Total Past</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Row: Schedules & Pipeline -->
                        <div class="row">
                            <div class="col-md-7">
                                <div class="card shadow mb-4">
                                    <div class="card-header"><strong class="card-title">Today's Interview
                                            Schedule</strong></div>
                                    <div class="card-body my-n2">
                                        <table class="table table-striped table-hover table-borderless">
                                            <thead>
                                                <tr>
                                                    <th>Applicant</th>
                                                    <th>Time</th>
                                                    <th>Location</th>
                                                    <th class="text-right">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody id="today-interviews-body"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="card shadow mb-4">
                                    <div class="card-header"><strong class="card-title">Conversion Funnel</strong>
                                    </div>
                                    <div class="card-body">
                                        <div id="funnelChart"></div>
                                        <div class="mt-3 text-center">
                                            <small class="text-muted">Assigned → Interviewed → Passed → Hired</small>
                                        </div>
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
    <div class="modal fade" id="assignedModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Your Assigned Applicants</h5><button class="close"
                        data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body table-responsive">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>Applicant</th>
                                <th>Status</th>
                                <th>Applied Date</th>
                            </tr>
                        </thead>
                        <tbody id="assigned-list-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="interviewModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upcoming Interviews</h5><button class="close"
                        data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body table-responsive">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>Applicant</th>
                                <th>Schedule</th>
                            </tr>
                        </thead>
                        <tbody id="interview-list-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <style>
        .clickable-card {
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .clickable-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, .12);
        }
    </style>


<script>
        $(document).ready(function () {
            var trendChart = null, completionGauge = null, pipelineChart = null;
            var primaryColor = '#1b68ff', successColor = '#3ad29f', infoColor = '#17a2b8', warningColor = '#fd7e14';

            // Date Range Picker Initialization
            var start = moment().subtract(29, 'days');
            var end = moment();

            function cb(start, end) {
                $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
                fetchHRStats(start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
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
                $(".inlinebar-info").sparkline([5, 3, 7, 2, 4, 6, 8], { type: "bar", width: "100%", height: "32", barColor: infoColor });
                $(".inlinebar-warn").sparkline([2, 7, 5, 3, 4, 6, 8], { type: "bar", width: "100%", height: "32", barColor: warningColor });
            }

            function fetchHRStats(startDate, endDate) {
                // Build URL with params if they exist (handling the auto-refresh case)
                var url = 'api_dashboard_stats.php';
                if (startDate && endDate) {
                    url += '?start_date=' + startDate + '&end_date=' + endDate;
                } else {
                    // If called without args (e.g. by setInterval/initial fallback), use current picker state
                    var drp = $('#reportrange').data('daterangepicker');
                    if (drp) {
                        url += '?start_date=' + drp.startDate.format('YYYY-MM-DD') + '&end_date=' + drp.endDate.format('YYYY-MM-DD');
                    }
                }

                $.getJSON(url, function (data) {
                    $('#stats-assigned').text(data.totalAssigned);
                    $('#stats-interviews').text(data.totalInterviews);
                    $('#stats-trainings').text(data.totalTrainings);
                    $('#stats-feedbacks').text(data.totalFeedbacks);

                    // Trend Chart (Area)
                    var tDates = data.trends.map(t => t.date);
                    var tCounts = data.trends.map(t => t.count);
                    var tOptions = { series: [{ name: 'Interviews', data: tCounts }], chart: { type: 'area', height: 280, toolbar: { show: false } }, stroke: { curve: 'smooth', width: 2 }, fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.7, opacityTo: 0.3 } }, xaxis: { categories: tDates }, colors: [primaryColor] };
                    // If chart instance exists, update it. If data is empty, we must still respect the update or handle it.
                    // ApexCharts updateOptions handles empty data gracefully usually.
                    if (trendChart) { 
                        trendChart.updateOptions({ xaxis: { categories: tDates }, series: [{ data: tCounts }] }); 
                    } else { 
                        trendChart = new ApexCharts(document.querySelector("#trendChart"), tOptions); 
                        trendChart.render(); 
                    }

                    // Completion Gauge (Radial)
                    $('#perf-completed').text(data.performance.completedCount);
                    $('#perf-total').text(data.performance.totalPast);
                    if (completionGauge) { completionGauge.updateSeries([data.performance.completionRate]); }
                    else { completionGauge = new ApexCharts(document.querySelector("#completionGauge"), { series: [data.performance.completionRate], chart: { type: 'radialBar', height: 250 }, plotOptions: { radialBar: { hollow: { size: '70%' }, dataLabels: { name: { show: false }, value: { fontSize: '22px', offsetY: 10, formatter: val => val + '%' } } } }, colors: [successColor] }); completionGauge.render(); }


                    // Funnel Chart (Conversion Analytics)
                    var funnelLabels = ['Assigned', 'Interviewed', 'Passed', 'Hired'];
                    var funnelValues = [
                        data.funnelData.assigned,
                        data.funnelData.interviewed,
                        data.funnelData.passed,
                        data.funnelData.hired
                    ];
                    
                    if (pipelineChart) { 
                        pipelineChart.updateOptions({ 
                            series: [{ data: funnelValues }] 
                        }); 
                    } else { 
                        pipelineChart = new ApexCharts(document.querySelector("#funnelChart"), { 
                            series: [{ 
                                name: 'Applicants', 
                                data: funnelValues 
                            }], 
                            chart: { 
                                type: 'bar', 
                                height: 280, 
                                toolbar: { show: false } 
                            }, 
                            plotOptions: { 
                                bar: { 
                                    horizontal: true, 
                                    barHeight: '70%', 
                                    borderRadius: 6,
                                    distributed: true
                                } 
                            }, 
                            dataLabels: { 
                                enabled: true,
                                style: {
                                    fontSize: '14px',
                                    fontWeight: 'bold'
                                }
                            }, 
                            xaxis: { 
                                categories: funnelLabels 
                            }, 
                            colors: [primaryColor, infoColor, successColor, warningColor],
                            legend: { show: false }
                        }); 
                        pipelineChart.render(); 
                    }

                    // Tables
                    let todayHtml = data.todayList.length ? data.todayList.map(t => `<tr><td>${t.fullname}</td><td><span class="text-muted"><i class="fe fe-clock mr-1"></i> ${t.time_formatted}</span></td><td><small class="text-muted">${t.schedule_location}</small></td><td class="text-right"><a href="applicants_schedule.php" class="btn btn-sm btn-primary">View</a></td></tr>`).join('') : '<tr><td colspan="4" class="text-center text-muted">No interviews scheduled today.</td></tr>';
                    $('#today-interviews-body').html(todayHtml);
                    $('#assigned-list-body').html(data.assignedList.map(a => `<tr><td>${a.fullname}</td><td><span class="badge badge-info">${a.status}</span></td><td>${a.applied_formatted}</td></tr>`).join(''));
                    $('#interview-list-body').html(data.interviewList.map(i => `<tr><td>${i.fullname}</td><td>${i.datetime_formatted}</td></tr>`).join(''));

                    updateSparklines();
                });
            }

            // Initial Call
            cb(start, end);
            
            // Refresh every 30 seconds
            setInterval(function() {
                fetchHRStats();
            }, 30000);
        });
    </script>
</body>

</html>