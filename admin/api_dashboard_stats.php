<?php
require_once '../config.php';
require_once '../auth/role_guard.php';

// Use the standard role guard instead of manual check
requireRole(['admin']);

// Log API calls for debugging
// error_log("Admin Dashboard API called - User ID: " . ($_SESSION['user_id'] ?? 'none') . ", Role: " . ($_SESSION['role'] ?? 'none'));

$conn = $pdo->open();

// Date Filtering Logic
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '1970-01-01';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '2099-12-31';

// Append time to end date if it's just a YYYY-MM-DD string to cover the full day
if (strlen($endDate) === 10) {
    $endDate .= ' 23:59:59';
}

$params = ['start' => $startDate, 'end' => $endDate];

// 1. Pending Applicants (Active applications - not rejected/failed)
$pendingStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM job_applications 
    WHERE status NOT IN ('failed', 'rejected', 'hired', 'regular')
    AND applied_at BETWEEN :start AND :end
");
$pendingStmt->execute($params);
$pendingCount = $pendingStmt->fetchColumn();

// 2. Onboarding (Passed screening, hired, or in onboarding process)
$onboardingStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM job_applications 
    WHERE (status IN ('passed', 'hired', 'passed_screening') OR (status = '' AND id IN (SELECT DISTINCT job_application_id FROM onboarding_schedules)))
    AND applied_at BETWEEN :start AND :end
");
$onboardingStmt->execute($params);
$onboardingCount = $onboardingStmt->fetchColumn();

// 2b. In Training (Specific training phase)
$trainingStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM onboarding_schedules os
    LEFT JOIN job_applications ja ON os.job_application_id = ja.id
    LEFT JOIN scheduled_appointments sa ON os.scheduled_appointment_id = sa.id
    LEFT JOIN job_applications ja2 ON sa.job_application_id = ja2.id
    WHERE os.type = 'training' 
      AND (os.orientation_status IS NULL OR os.orientation_status != 'COMPLETED')
      AND COALESCE(ja.applied_at, ja2.applied_at) BETWEEN :start AND :end
");
$trainingStmt->execute($params);
$trainingCount = $trainingStmt->fetchColumn();

// 3. Active Jobs (Filtered by creation date if needed, but 'Active' usually means currently active regardless of creation. 
// However, to respect the date filter for 'Jobs Posted', we filter by created_at)
$jobsStmt = $conn->prepare("SELECT COUNT(*) FROM jobs WHERE status = 1 AND created_at BETWEEN :start AND :end");
$jobsStmt->execute($params);
$jobsCount = $jobsStmt->fetchColumn();

// 4. Recent Job Postings (Filtered)
$recentJobsStmt = $conn->prepare("SELECT title, job_type, created_at, status FROM jobs WHERE created_at BETWEEN :start AND :end ORDER BY created_at DESC LIMIT 5");
$recentJobsStmt->execute($params);
$recentJobs = $recentJobsStmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Pending List (for Modal)
$pendingListStmt = $conn->prepare("
    SELECT ja.applied_at, j.title AS job_title, u.firstname, u.lastname 
    FROM job_applications ja
    JOIN jobs j ON j.id = ja.job_id
    JOIN users u ON u.id = ja.user_id
    WHERE ja.status NOT IN ('passed', 'failed', 'hired', 'rejected')
      AND ja.applied_at BETWEEN :start AND :end
    ORDER BY ja.applied_at DESC
    LIMIT 10
");
$pendingListStmt->execute($params);
$pendingList = $pendingListStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($pendingList as &$p) {
    $p['fullname'] = $p['firstname'] . ' ' . $p['lastname'];
    $p['applied_formatted'] = date('M d, Y h:i A', strtotime($p['applied_at']));
}

// 6. Onboarding List (for Modal)
$onboardingListStmt = $conn->prepare("
    SELECT j.title AS job_title, u.firstname, u.lastname
    FROM job_applications ja
    JOIN jobs j ON j.id = ja.job_id
    JOIN users u ON u.id = ja.user_id
    WHERE ja.status IN ('passed', 'hired')
      AND ja.applied_at BETWEEN :start AND :end
    LIMIT 10
");
$onboardingListStmt->execute($params);
$onboardingList = $onboardingListStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($onboardingList as &$o) {
    $o['fullname'] = $o['firstname'] . ' ' . $o['lastname'];
}

// 7. Job Category Stats - Disabled
$jobCategories = [];

// 8. Hiring Stats (Doughnut Chart)
$stmtHiring = $conn->prepare("
    SELECT status, COUNT(*) as count 
    FROM job_applications 
    WHERE applied_at BETWEEN :start AND :end
    GROUP BY status
");
$stmtHiring->execute($params);
$hiringStats = $stmtHiring->fetchAll(PDO::FETCH_ASSOC);

// 9. SaaS Summary (Today/Yesterday) - These are specific point-in-time metrics, 
// usually they ignore the main date filter because they refer to "Today".
// keeping them as is, or we could strict them to be within range IF range explicitly includes today. 
// For simplicity, we keep these absolute as they satisfy "What's happening NOW".
$todayStmt = $conn->query("SELECT COUNT(*) FROM job_applications WHERE DATE(applied_at) = CURDATE()");
$appsToday = $todayStmt->fetchColumn();

$yesterdayStmt = $conn->query("SELECT COUNT(*) FROM job_applications WHERE DATE(applied_at) = SUBDATE(CURDATE(),1)");
$appsYesterday = $yesterdayStmt->fetchColumn();

$weekStmt = $conn->query("SELECT COUNT(*) FROM job_applications WHERE YEARWEEK(applied_at, 1) = YEARWEEK(CURDATE(), 1)");
$appsThisWeek = $weekStmt->fetchColumn();

// 10. Dashboard Chart Data (Apps, Interviews, Offers)
$chartData = [
    'dates' => [],
    'applications' => [],
    'interviews' => [],
    'offers' => []
];

// Generate Date Series
$period = new DatePeriod(
    new DateTime($startDate),
    new DateInterval('P1D'),
    (new DateTime($endDate))->modify('+1 day')
);

foreach ($period as $key => $value) {
    $dateStr = $value->format('Y-m-d');
    $chartData['dates'][] = $dateStr;
    $chartData['applications'][$dateStr] = 0;
    $chartData['interviews'][$dateStr] = 0;
    $chartData['offers'][$dateStr] = 0;
}

// Fetch Applications
$appStmt = $conn->prepare("
    SELECT DATE(applied_at) as date, COUNT(*) as count 
    FROM job_applications 
    WHERE applied_at BETWEEN :start AND :end
    GROUP BY DATE(applied_at)
");
$appStmt->execute($params);
while ($row = $appStmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($chartData['applications'][$row['date']])) {
        $chartData['applications'][$row['date']] = (int)$row['count'];
    }
}

// Fetch Interviews
$intStmt = $conn->prepare("
    SELECT DATE(schedule_date) as date, COUNT(*) as count 
    FROM scheduled_appointments 
    WHERE schedule_date BETWEEN :start AND :end
    GROUP BY DATE(schedule_date)
");
$intStmt->execute($params);
while ($row = $intStmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($chartData['interviews'][$row['date']])) {
        $chartData['interviews'][$row['date']] = (int)$row['count'];
    }
}

// Fetch Offers
$offStmt = $conn->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as count 
    FROM job_offers 
    WHERE created_at BETWEEN :start AND :end
    GROUP BY DATE(created_at)
");
$offStmt->execute($params);
while ($row = $offStmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($chartData['offers'][$row['date']])) {
        $chartData['offers'][$row['date']] = (int)$row['count'];
    }
}

// Flatten for JSON
$chartData['applications'] = array_values($chartData['applications']);
$chartData['interviews'] = array_values($chartData['interviews']);
$chartData['offers'] = array_values($chartData['offers']);


// 11. Recruiter Load - Filter by assigned tasks within range? 
// Recruiter load is usually "Current Load". Filtering by application date shows "Load generated in this period".
$loadStmt = $conn->prepare("
    SELECT u.firstname, COUNT(ja.id) as assigned_count
    FROM users u
    JOIN job_applications ja ON ja.assigned_hr = u.id
    WHERE u.role = 'hr' 
      AND ja.status NOT IN ('passed', 'failed', 'hired', 'rejected')
      AND ja.applied_at BETWEEN :start AND :end
    GROUP BY u.id
");
$loadStmt->execute($params);
$recruiterLoads = $loadStmt->fetchAll(PDO::FETCH_ASSOC);

// 12. ANALYTICS: Offer Acceptance Rate
$offersStmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_offers,
        SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed_offers
    FROM job_offers
    WHERE created_at BETWEEN :start AND :end
");
$offersStmt->execute($params);
$offerStats = $offersStmt->fetch(PDO::FETCH_ASSOC);
$acceptanceRate = ($offerStats['total_offers'] ?? 0) > 0 ? round(($offerStats['signed_offers'] / $offerStats['total_offers']) * 100, 1) : 0;

// 13. ANALYTICS: Average Time to Hire
$timeStmt = $conn->prepare("
    SELECT AVG(DATEDIFF(jo.signed_at, ja.applied_at)) as avg_days
    FROM job_offers jo
    JOIN job_applications ja ON jo.job_application_id = ja.id
    WHERE jo.status = 'signed'
      AND ja.applied_at BETWEEN :start AND :end
");
$timeStmt->execute($params);
$avgDays = round($timeStmt->fetchColumn() ?: 0, 1);

header('Content-Type: application/json');
echo json_encode([
    'pendingCount' => $pendingCount,
    'onboardingCount' => $onboardingCount,
    'trainingCount' => $trainingCount,
    'jobsCount' => $jobsCount,
    'systemSpeed' => 4.8,
    'recentJobs' => $recentJobs,
    'pendingList' => $pendingList,
    'onboardingList' => $onboardingList,
    'jobCategories' => $jobCategories,
    'hiringStats' => $hiringStats,
    'summary' => [
        'today' => $appsToday,
        'yesterday' => $appsYesterday,
        'thisWeek' => $appsThisWeek,
        // 'lastWeek' => $appsLastWeek
    ],
    'recruiterLoads' => $recruiterLoads,
    'analytics' => [
        'acceptanceRate' => $acceptanceRate,
        'avgDaysToHire' => $avgDays
    ],
    'chartData' => $chartData
]);
