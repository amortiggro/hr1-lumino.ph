// Clean dashboard JavaScript - paste this to replace the existing script section

$(document).ready(function () {
    console.log('✅ Dashboard JavaScript loaded');

    var areaChart = null;
    var hiringChart = null;
    var gauges = [];
    var primaryColor = '#1b68ff';
    var successColor = '#3ad29f';
    var warningColor = '#fd7e14';
    var infoColor = '#17a2b8';

    function updateSparklines() {
        $(".inlinebar").sparkline([3, 2, 7, 5, 4, 6, 8], { type: "bar", width: "100%", height: "32", barColor: primaryColor });
        $(".inlineline").sparkline([2, 5, 4, 7, 5, 9, 10], { type: "line", width: "100%", height: "32", lineColor: warningColor, fillColor: "transparent" });
        $(".inlinepie").sparkline([5, 7, 4], { type: "pie", height: "32", width: "32", sliceColors: [primaryColor, warningColor, successColor] });
    }

    function fetchDashboardData() {
        console.log('🔄 Fetching dashboard data...');

        $.ajax({
            url: 'api_dashboard_stats.php',
            method: 'GET',
            dataType: 'json',
            timeout: 10000,
            success: function (data) {
                console.log('✅ API Success! Data:', data);

                // Update top widgets
                $('#stats-pending').text(data.pendingCount || 0);
                $('#stats-onboarding').text(data.onboardingCount || 0);
                $('#stats-training').text(data.trainingCount || 0);
                $('#stats-jobs').text(data.jobsCount || 0);

                // Update analytics metrics
                if (data.analytics) {
                    $('#stats-acceptance').text((data.analytics.acceptanceRate || 0) + '%');
                    $('#stats-time-hire').text((data.analytics.avgDaysToHire || 0) + ' days');
                }

                // Update summary
                if (data.summary) {
                    $('#summary-today').text(data.summary.today || 0);
                    $('#summary-yesterday').text(data.summary.yesterday || 0);
                    $('#summary-week').text(data.summary.thisWeek || 0);
                }

                // Update sparklines
                updateSparklines();

                console.log('✅ Dashboard updated successfully');
            },
            error: function (xhr, status, error) {
                console.error('❌ API Error!');
                console.error('Status:', xhr.status);
                console.error('Error:', error);
                console.error('Response:', xhr.responseText);

                // Show error to user
                alert('Dashboard API Error: ' + xhr.status + '\n' + error + '\n\nCheck console for details.');
            }
        });
    }

    // Initial fetch
    fetchDashboardData();

    // Refresh every 10 seconds
    setInterval(fetchDashboardData, 10000);

    console.log('✅ Dashboard auto-refresh enabled (every 10 seconds)');
});
