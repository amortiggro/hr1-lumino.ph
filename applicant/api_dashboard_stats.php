<?php
require_once '../config.php';
require_once '../auth/role_guard.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'applicant') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$conn = $pdo->open();
$userId = $_SESSION['user_id'];

// Date Filtering
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '1970-01-01';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '2099-12-31';
if (strlen($endDate) === 10) $endDate .= ' 23:59:59';
$params = ['userId' => $userId, 'start' => $startDate, 'end' => $endDate];

// 1. Applications Count (Active) - Filter by applied_at
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM job_applications 
    WHERE user_id = :userId 
      AND status NOT IN ('failed', 'rejected', 'cancelled')
      AND applied_at BETWEEN :start AND :end
");
$stmt->execute($params);
$totalApps = $stmt->fetchColumn();

// 2. Interviews Count (scheduled interviews)
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    WHERE ja.user_id = :userId 
      AND sa.schedule_date BETWEEN :start AND :end
");
$stmt->execute($params);
$totalInterviews = $stmt->fetchColumn();

// 3. Badges Count (Filtered by awarded_at)
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM user_badges 
    WHERE user_id = :userId
      AND awarded_at BETWEEN :start AND :end
");
$stmt->execute($params);
$totalBadges = $stmt->fetchColumn();

// 4. Training Status (Current snapshot - typically doesn't depend on date range, 
// unless we want 'Status AT that time', which is hard. 
// We will return current status regardless of date filter as it's a state)
$tStatus = 'NONE';
$stmt = $conn->prepare("SELECT training_status FROM orientation_training WHERE user_id = :userId LIMIT 1");
$stmt->execute(['userId' => $userId]);
$status = $stmt->fetchColumn();

if ($status) {
    $tStatus = $status;
} else {
    // Check if hired
    $stmt = $conn->prepare("SELECT status FROM job_applications WHERE user_id = :userId AND status = 'hired' LIMIT 1");
    $stmt->execute(['userId' => $userId]);
    if ($stmt->fetchColumn()) {
        $tStatus = 'PENDING';
    }
}

// 5. Activity Timeline
// We need to filter the activities. Since the query joins multiple dates, we can't easily filter in WHERE clause for ALL types.
// Strategy: Fetch all (or limited recent) and filter in PHP, OR use a complex WHERE.
// Given strict SQL mode, complex WHERE is safer.
// However, the original query fetched EVERYTHING. Let's add applied_at filter as a base, 
// and also check other dates.
// Actually, it's better to fetch relevant records and then build the timeline, then filter array.
// But if data is huge, that's bad. For an applicant, data is small.
// Let's filter in PHP for simplicity and correctness across multiple date columns.

$stmt = $conn->prepare("
    SELECT 
        ja.id AS app_id, 
        ja.applied_at,
        j.title AS job_title, 
        ja.status, 
        sa.interview_result, 
        sa.schedule_date, 
        sa.schedule_time, 
        sa.schedule_location, 
        sa.hiring_request_sent, 
        hr.status AS hiring_decision,
        os_o.schedule_date AS orientation_date,
        os_o.schedule_time AS orientation_time,
        os_o.location AS orientation_loc,
        os_t.schedule_date AS training_date,
        os_t.schedule_time AS training_time,
        os_t.location AS training_loc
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

$activities = [];
$startTs = strtotime($startDate);
$endTs = strtotime($endDate);

foreach ($apps as $app) {
    // Helper to check date range
    $inRange = function($date) use ($startTs, $endTs) {
        if (!$date) return false;
        $ts = strtotime($date);
        return $ts >= $startTs && $ts <= $endTs;
    };

    // 1. Application Submitted
    if ($inRange($app['applied_at'])) {
        $activities[] = [
            'date' => $app['applied_at'],
            'icon' => 'fe-file-plus',
            'color' => 'bg-primary',
            'text' => 'Applied for <strong>' . htmlspecialchars($app['job_title']) . '</strong>'
        ];
    }

    // 2. Interview Scheduled
    if ($app['schedule_date'] && $inRange($app['schedule_date'])) {
        $activities[] = [
            'date' => $app['schedule_date'] . ' ' . $app['schedule_time'],
            'icon' => 'fe-calendar',
            'color' => 'bg-info',
            'text' => 'Interview scheduled for <strong>' . htmlspecialchars($app['job_title']) . '</strong>'
        ];
    }

    // 3. Interview Result
    if ($app['interview_result'] && $app['schedule_date'] && $inRange($app['schedule_date'])) { // Approximate date for result
        $color = $app['interview_result'] === 'passed' ? 'bg-success' : 'bg-danger';
        $activities[] = [
            'date' => $app['schedule_date'], // Fallback timestamp
            'icon' => $app['interview_result'] === 'passed' ? 'fe-check-circle' : 'fe-x-circle',
            'color' => $color,
            'text' => 'Interview result: <strong>' . strtoupper($app['interview_result']) . '</strong>'
        ];
    }

    // 4. Hiring Decision
    if ($app['hiring_decision'] && $app['schedule_date'] && $inRange($app['schedule_date'])) {
        $color = $app['hiring_decision'] === 'approved' ? 'bg-success' : 'bg-secondary';
        $activities[] = [
            'date' => $app['schedule_date'], // Fallback timestamp
            'icon' => 'fe-briefcase',
            'color' => $color,
            'text' => 'Hiring Decision: <strong>' . ucfirst($app['hiring_decision']) . '</strong>'
        ];
    }

    // 5. Orientation
    if ($app['orientation_date'] && $inRange($app['orientation_date'])) {
        $activities[] = [
            'date' => $app['orientation_date'] . ' ' . $app['orientation_time'],
            'icon' => 'fe-map-pin',
            'color' => 'bg-info',
            'text' => 'Orientation Scheduled at <strong>' . htmlspecialchars($app['orientation_loc']) . '</strong>'
        ];
    }

    // 6. Training
    if ($app['training_date'] && $inRange($app['training_date'])) {
        $activities[] = [
            'date' => $app['training_date'] . ' ' . $app['training_time'],
            'icon' => 'fe-book-open',
            'color' => 'bg-warning',
            'text' => 'Training Scheduled at <strong>' . htmlspecialchars($app['training_loc']) . '</strong>'
        ];
    }
}

// Badges
$mb_acts = $conn->prepare("
    SELECT mb.badge_name, ub.awarded_at 
    FROM user_badges ub 
    JOIN milestone_badges mb ON mb.id = ub.badge_id 
    WHERE ub.user_id = ?
      AND ub.awarded_at BETWEEN ? AND ?
");
$mb_acts->execute([$userId, $startDate, $endDate]);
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

usort($activities, function ($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Format dates for JS
foreach ($activities as &$act) {
    $act['date_formatted'] = date('M d, Y', strtotime($act['date']));
}


// 9. Application Status Stats for Chart
$stmtStatus = $conn->prepare("
    SELECT status, COUNT(*) as count 
    FROM job_applications 
    WHERE user_id = :userId 
      AND applied_at BETWEEN :start AND :end
    GROUP BY status
");
$stmtStatus->execute($params);
$appStatusStats = $stmtStatus->fetchAll(PDO::FETCH_ASSOC);

// 10. Notifications Count (Unread) - Typically just "current", ignoring date
$notifStmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :userId AND is_read = 0");
$notifStmt->execute(['userId' => $userId]);
$unreadNotifs = $notifStmt->fetchColumn();

// 11. ANALYTICS: Application Activity Timeline
$timelineStmt = $conn->prepare("
    SELECT DATE(applied_at) as date, COUNT(*) as count
    FROM job_applications
    WHERE user_id = :userId
      AND applied_at BETWEEN :start AND :end
    GROUP BY DATE(applied_at)
    ORDER BY DATE(applied_at) ASC
");
$timelineStmt->execute($params);
$timeline = $timelineStmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode([
    'totalApps' => $totalApps,
    'totalInterviews' => $totalInterviews,
    'totalBadges' => $totalBadges,
    'tStatus' => $tStatus,
    'activities' => $activities,
    'appStatusStats' => $appStatusStats,
    'unreadNotifs' => $unreadNotifs,
    'timeline' => $timeline
]);
