<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

/* ============================
   INITIALIZATION
   ============================ 
   NOTE: Although we use AJAX for real-time updates, we initialize PHP variables 
   to prevent undefined variable errors on first load if JS hasn't fetched yet.
*/

$conn = $pdo->open();

// Initialize with zeros - will be updated by AJAX
$pendingCount = 0;
$onboardingCount = 0;
$trainingCount = 0;
$jobsCount = 0;

include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php'; ?>
        <?php include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <div class="row align-items-center mb-2">
                            <div class="col">
                                <h2 class="h5 page-title">Admin Command Center</h2>
                                <p class="text-muted mb-0">Hybrid Insights: Trends, Load, and Metrics</p>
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

                        <!-- Top 4 Metric Cards -->
                        <div class="row my-4">
                            <div class="col-md-3">
                                <div class="card shadow mb-4">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <small class="text-muted mb-1">Pending Applicants</small>
                                                <h3 class="card-title mb-0" id="stats-pending">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-user-check fe-12 text-primary"></span><span>Action
                                                        Required</span>
                                                </p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar"></span>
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
                                                <small class="text-muted mb-1">Onboarding</small>
                                                <h3 class="card-title mb-0" id="stats-onboarding">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-activity fe-12 text-success"></span><span>Active</span>
                                                </p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlineline"></span>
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
                                                <small class="text-muted mb-1">In Training</small>
                                                <h3 class="card-title mb-0" id="stats-training">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-book-open fe-12 text-warning"></span><span>Learning</span>
                                                </p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinepie"></span>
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
                                                <small class="text-muted mb-1">Open Positions</small>
                                                <h3 class="card-title mb-0" id="stats-jobs">0</h3>
                                                <p class="small text-muted mb-0"><span
                                                        class="fe fe-briefcase fe-12 text-primary"></span><span>Hiring</span>
                                                </p>
                                            </div>
                                            <div class="col-4 text-right">
                                                <span class="sparkline inlinebar"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Analytics Row (Trend Graph) -->
                        <div class="row my-4">
                            <div class="col-12">
                                <div class="card shadow mb-4">
                                    <div class="card-header">
                                        <strong class="card-title">Recruitment Activity Trends</strong>
                                    </div>
                                    <div class="card-body">
                                        <div id="adminTrendChart"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </main> <!-- .main-content -->
    </div> <!-- .wrapper -->
    
    <?php include 'footer.php'; ?>

<script>
    $(document).ready(function () {
        console.log('✅ Dashboard JavaScript loaded');
        
        var primaryColor = '#1b68ff';
        var successColor = '#3ad29f';
        var warningColor = '#fd7e14'; // Keep this for sparklines if needed, or remove if ApexCharts handles all.

        // ApexCharts Initialization
        var options = {
            series: [],
            chart: {
                height: 350,
                type: 'area', // Area chart looks nicer for trends
                toolbar: { show: false },
                zoom: { enabled: false }
            },
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth' },
            xaxis: {
                type: 'datetime',
                categories: []
            },
            tooltip: {
                x: { format: 'dd MMM yyyy' },
            },
            colors: ['#1b68ff', '#3ad29f', '#fd7e14'] // Blue (Apps), Green (Interviews), Orange (Offers)
        };

        var chart = new ApexCharts(document.querySelector("#adminTrendChart"), options);
        chart.render();

        // Date Range Picker Initialization
        var start = moment().subtract(29, 'days');
        var end = moment();

        function cb(start, end) {
            $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
            fetchDashboardData(start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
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
            $(".inlinebar").sparkline([3, 2, 7, 5, 4, 6, 8], { type: "bar", width: "100%", height: "32", barColor: primaryColor, barWidth: 4, barSpacing: 2 });
            $(".inlineline").sparkline([2, 5, 4, 7, 5, 9, 10], { type: "line", width: "100%", height: "32", lineColor: warningColor, fillColor: "transparent" });
            $(".inlinepie").sparkline([5, 7, 4], { type: "pie", height: "32", width: "32", sliceColors: [primaryColor, warningColor, successColor] });
        }

        function fetchDashboardData(startDate, endDate) {
            console.log('🔄 Fetching dashboard data...', startDate, endDate);
            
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
            
            $.ajax({
                url: url,
                method: 'GET',
                dataType: 'json',
                success: function (data) {
                    console.log('✅ API Success! Data:', data);
                    
                    // Update top widgets
                    $('#stats-pending').text(data.pendingCount || 0);
                    $('#stats-onboarding').text(data.onboardingCount || 0);
                    $('#stats-training').text(data.trainingCount || 0);
                    $('#stats-jobs').text(data.jobsCount || 0);

                    // Update analytics metrics (if they exist in the data)
                    if (data.analytics) {
                        // Assuming these elements exist in the HTML
                        // $('#stats-acceptance').text((data.analytics.acceptanceRate || 0) + '%');
                        // $('#stats-time-hire').text((data.analytics.avgDaysToHire || 0) + ' days');
                    }

                    // Update Activity Trends Graph
                    if (data.chartData) {
                        chart.updateOptions({
                            xaxis: {
                                categories: data.chartData.dates
                            }
                        });
                        chart.updateSeries([
                            { name: 'Applications', data: data.chartData.applications },
                            { name: 'Interviews Scheduled', data: data.chartData.interviews },
                            { name: 'Offers Made', data: data.chartData.offers }
                        ]);
                    }

                    // Recent Job Postings (assuming a table with id="recent-jobs-body" exists)
                    var jobsHtml = '';
                    if (data.recentJobs && data.recentJobs.length > 0) {
                        data.recentJobs.forEach(function (job) {
                            var badgeClass = job.status == 'open' ? 'badge-success' : 'badge-secondary';
                            jobsHtml += `
                                <tr>
                                    <td>${job.title}</td>
                                    <td>${job.job_type}</td>
                                    <td>${moment(job.created_at).format('MMM D, YYYY')}</td>
                                    <td><span class="badge badge-pill ${badgeClass}">${job.status}</span></td>
                                    <td><button class="btn btn-sm dropdown-toggle more-horizontal" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span class="text-muted sr-only">Action</span></button></td>
                                </tr>
                            `;
                        });
                    } else {
                        jobsHtml = '<tr><td colspan="5" class="text-center">No recent jobs found.</td></tr>';
                    }
                    $('#recent-jobs-body').html(jobsHtml);

                    // Update sparklines
                    updateSparklines();
                    
                    console.log('✅ Dashboard updated successfully');
                },
                error: function(xhr, status, error) {
                    console.error('❌ API Error!', xhr, status, error);
                }
            });
        }

        // Initial Call
        cb(start, end);
        
        // Refresh every 30 seconds (reduced frequency to avoid overwriting user interaction too often)
        setInterval(function() {
            fetchDashboardData();
        }, 30000);
    });
    </script>
</body>
</html>