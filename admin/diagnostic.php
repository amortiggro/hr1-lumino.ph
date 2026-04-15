<!DOCTYPE html>
<html>

<head>
    <title>Complete Dashboard Diagnostic</title>
    <style>
        body {
            font-family: monospace;
            padding: 20px;
            background: #1a1a1a;
            color: #0f0;
        }

        .section {
            background: #000;
            border: 1px solid #0f0;
            padding: 15px;
            margin: 10px 0;
        }

        .success {
            color: #0f0;
        }

        .error {
            color: #f00;
        }

        .warning {
            color: #ff0;
        }

        pre {
            background: #222;
            padding: 10px;
            overflow-x: auto;
        }
    </style>
</head>

<body>
    <h1>🔍 COMPLETE DASHBOARD DIAGNOSTIC</h1>

    <div class="section">
        <h2>1. PHP Database Connection Test</h2>
        <pre><?php
        require_once '../config.php';

        try {
            $conn = $pdo->open();
            echo "<span class='success'>✓ Database connected successfully</span>\n\n";

            // Test actual queries
            echo "Testing Admin API Queries:\n";
            echo "─────────────────────────────\n";

            $stmt = $conn->query("SELECT COUNT(*) FROM job_applications WHERE status NOT IN ('failed', 'rejected', 'hired', 'regular')");
            $pending = $stmt->fetchColumn();
            echo "Pending Count: <span class='success'>$pending</span>\n";

            $stmt = $conn->query("SELECT COUNT(*) FROM job_applications WHERE status IN ('passed', 'hired', 'passed_screening') OR (status = '' AND id IN (SELECT DISTINCT job_application_id FROM onboarding_schedules))");
            $onboarding = $stmt->fetchColumn();
            echo "Onboarding Count: <span class='success'>$onboarding</span>\n";

            $stmt = $conn->query("SELECT COUNT(*) FROM jobs WHERE status = 1");
            $jobs = $stmt->fetchColumn();
            echo "Jobs Count: <span class='success'>$jobs</span>\n";

            $stmt = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed FROM job_offers");
            $offers = $stmt->fetch(PDO::FETCH_ASSOC);
            $rate = $offers['total'] > 0 ? round(($offers['signed'] / $offers['total']) * 100, 1) : 0;
            echo "Acceptance Rate: <span class='success'>{$rate}%</span>\n";

        } catch (Exception $e) {
            echo "<span class='error'>✗ Database Error: " . $e->getMessage() . "</span>\n";
        }
        ?></pre>
    </div>

    <div class="section">
        <h2>2. Session Check</h2>
        <pre><?php
        session_start();
        echo "User ID: " . ($_SESSION['user_id'] ?? '<span class="error">NOT SET</span>') . "\n";
        echo "Role: " . ($_SESSION['role'] ?? '<span class="error">NOT SET</span>') . "\n";
        echo "Session ID: " . session_id() . "\n";
        ?></pre>
    </div>

    <div class="section">
        <h2>3. API Direct Call Test</h2>
        <button onclick="testAPI()" style="padding: 10px 20px; font-size: 16px; cursor: pointer;">🔄 Test API
            Call</button>
        <pre id="apiResult">Click button to test...</pre>
    </div>

    <div class="section">
        <h2>4. JavaScript Console Errors</h2>
        <pre id="consoleErrors">Checking...</pre>
    </div>

    <script src="../js/jquery.min.js"></script>
    <script>
        // Capture console errors
        window.onerror = function (msg, url, line) {
            document.getElementById('consoleErrors').innerHTML =
                '<span class="error">✗ JavaScript Error:\n' + msg + '\nLine: ' + line + '</span>';
        };

        function testAPI() {
            document.getElementById('apiResult').innerHTML = '<span class="warning">⏳ Testing API...</span>';

            $.ajax({
                url: 'api_dashboard_stats.php',
                method: 'GET',
                dataType: 'json',
                success: function (data) {
                    var output = '<span class="success">✓ API Call Successful!</span>\n\n';
                    output += 'Response Data:\n';
                    output += '─────────────────\n';
                    output += 'Pending: ' + data.pendingCount + '\n';
                    output += 'Onboarding: ' + data.onboardingCount + '\n';
                    output += 'Jobs: ' + data.jobsCount + '\n';
                    output += 'Training: ' + data.trainingCount + '\n';
                    if (data.analytics) {
                        output += 'Acceptance Rate: ' + data.analytics.acceptanceRate + '%\n';
                        output += 'Avg Days to Hire: ' + data.analytics.avgDaysToHire + '\n';
                    }
                    output += '\n<span class="warning">Full JSON:</span>\n';
                    output += JSON.stringify(data, null, 2);
                    document.getElementById('apiResult').innerHTML = output;
                },
                error: function (xhr, status, error) {
                    var output = '<span class="error">✗ API Call Failed!</span>\n\n';
                    output += 'HTTP Status: ' + xhr.status + '\n';
                    output += 'Status Text: ' + xhr.statusText + '\n';
                    output += 'Error: ' + error + '\n\n';
                    output += 'Response:\n' + xhr.responseText;
                    document.getElementById('apiResult').innerHTML = output;
                }
            });
        }

        // Auto-run on load
        $(document).ready(function () {
            testAPI();
            document.getElementById('consoleErrors').innerHTML = '<span class="success">✓ No errors detected</span>';
        });
    </script>
</body>

</html>