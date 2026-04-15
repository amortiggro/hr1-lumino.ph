<?php
require_once '../config.php';
require_once '../auth/role_guard.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'hr') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$conn = $pdo->open();
$hrId = $_SESSION['user_id'];

// Date Filtering Logic
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '1970-01-01';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '2099-12-31';
if (strlen($endDate) === 10) $endDate .= ' 23:59:59';
$params = ['hrId' => $hrId, 'start' => $startDate, 'end' => $endDate];

// 1. Total Assigned Applicants
// "Assigned IN THIS PERIOD" -> usually means applied_at
$assignedStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM job_applications 
    WHERE assigned_hr = :hrId 
      AND status NOT IN ('failed', 'rejected', 'hired', 'regular')
      AND applied_at BETWEEN :start AND :end
");
$assignedStmt->execute($params);
$totalAssigned = $assignedStmt->fetchColumn();

// 2. Upcoming Interviews (Filtered by schedule date within range)
// Queries often check "> CURDATE()", but with a date range, we check "BETWEEN start AND end"
// If the range is in the past, it shows past interviews. If future, future interviews.
$interviewsStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    WHERE ja.assigned_hr = :hrId 
      AND sa.schedule_date BETWEEN :start AND :end
");
$interviewsStmt->execute($params);
$totalInterviews = $interviewsStmt->fetchColumn();

// 3. Trainings (Active sessions or scheduled in range)
$trainingsStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM onboarding_schedules os
    LEFT JOIN job_applications ja ON os.job_application_id = ja.id
    LEFT JOIN scheduled_appointments sa ON os.scheduled_appointment_id = sa.id
    LEFT JOIN job_applications ja2 ON sa.job_application_id = ja2.id
    WHERE COALESCE(ja.assigned_hr, ja2.assigned_hr) = :hrId 
      AND os.type = 'training'
      AND (os.orientation_status IS NULL OR os.orientation_status != 'COMPLETED')
      AND COALESCE(os.schedule_date, ja.applied_at) BETWEEN :start AND :end
");
$trainingsStmt->execute($params);
$totalTrainings = $trainingsStmt->fetchColumn();

// 4. Feedbacks (Pending hiring decision requests) - Filter by request date?
// Hiring Requests table created_at? Assuming 'hiring_requests' has created_at
$feedbackStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM hiring_requests hr
    JOIN scheduled_appointments sa ON sa.id = hr.scheduled_appointment_id
    JOIN job_applications ja ON ja.id = sa.job_application_id
    WHERE ja.assigned_hr = :hrId 
      AND hr.status = 'pending'
      AND hr.created_at BETWEEN :start AND :end
");
// Check if created_at exists in hiring_requests. If not, fallback to sa.schedule_date
try {
    $feedbackStmt->execute($params);
} catch (PDOException $e) {
    // Fallback if created_at doesn't exist
    $feedbackStmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM hiring_requests hr
        JOIN scheduled_appointments sa ON sa.id = hr.scheduled_appointment_id
        JOIN job_applications ja ON ja.id = sa.job_application_id
        WHERE ja.assigned_hr = :hrId 
          AND hr.status = 'pending'
          AND sa.schedule_date BETWEEN :start AND :end
    ");
    $feedbackStmt->execute($params);
}
$totalFeedbacks = $feedbackStmt->fetchColumn();

// 5. Today's Interviews List (Always Today, ignores filter)
$todayListStmt = $conn->prepare("
    SELECT u.firstname, u.lastname, sa.schedule_time, sa.schedule_location
    FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    JOIN users u ON u.id = ja.user_id
    WHERE ja.assigned_hr = :hrId
      AND sa.schedule_date = CURDATE()
    ORDER BY sa.schedule_time ASC
");
$todayListStmt->execute(['hrId' => $hrId]);
$todayList = $todayListStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($todayList as &$t) {
    $t['fullname'] = $t['firstname'] . ' ' . $t['lastname'];
    $t['time_formatted'] = date('h:i A', strtotime($t['schedule_time']));
}

// 6. Assigned Applicants List (Active) - Filter by Applied At
$assignedListStmt = $conn->prepare("
    SELECT u.firstname, u.lastname, ja.status, ja.applied_at
    FROM job_applications ja
    JOIN users u ON u.id = ja.user_id
    WHERE ja.assigned_hr = :hrId 
      AND ja.status NOT IN ('failed', 'rejected')
      AND ja.applied_at BETWEEN :start AND :end
    ORDER BY ja.applied_at DESC
    LIMIT 20
");
$assignedListStmt->execute($params);
$assignedList = $assignedListStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($assignedList as &$a) {
    $a['fullname'] = $a['firstname'] . ' ' . $a['lastname'];
    $a['applied_formatted'] = date('M d, Y', strtotime($a['applied_at']));
}

// 7. Interview List (Filtered by schedule date)
$interviewListStmt = $conn->prepare("
    SELECT u.firstname, u.lastname, sa.schedule_date, sa.schedule_time
    FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    JOIN users u ON u.id = ja.user_id
    WHERE ja.assigned_hr = :hrId
      AND sa.schedule_date BETWEEN :start AND :end
    ORDER BY sa.schedule_date ASC, sa.schedule_time ASC
    LIMIT 10
");
$interviewListStmt->execute($params);
$interviewList = $interviewListStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($interviewList as &$i) {
    $i['fullname'] = $i['firstname'] . ' ' . $i['lastname'];
    $i['datetime_formatted'] = date('M d, Y h:i A', strtotime($i['schedule_date'] . ' ' . $i['schedule_time']));
}

// 8. Interview Outcomes (for Pie Chart)
$stmtOutcomes = $conn->prepare("
    SELECT sa.interview_result, COUNT(*) as count 
    FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    WHERE ja.assigned_hr = :hrId 
      AND sa.interview_result IS NOT NULL
      AND sa.schedule_date BETWEEN :start AND :end
    GROUP BY sa.interview_result
");
$stmtOutcomes->execute($params);
$interviewOutcomes = $stmtOutcomes->fetchAll(PDO::FETCH_ASSOC);

// 9. Pipeline Stats (for Bar Chart)
$stmtPipeline = $conn->prepare("
    SELECT status, COUNT(*) as count 
    FROM job_applications 
    WHERE assigned_hr = :hrId 
      AND applied_at BETWEEN :start AND :end
    GROUP BY status
");
$stmtPipeline->execute($params);
$pipelineStats = $stmtPipeline->fetchAll(PDO::FETCH_ASSOC);

// 9. HR Productivity Trends (Interviews per day in range)
$trendStmt = $conn->prepare("
    SELECT sa.schedule_date as date, COUNT(*) as count 
    FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    WHERE ja.assigned_hr = :hrId 
      AND sa.schedule_date BETWEEN :start AND :end
    GROUP BY sa.schedule_date
    ORDER BY sa.schedule_date ASC
");
$trendStmt->execute($params);
$trends = $trendStmt->fetchAll(PDO::FETCH_ASSOC);

// 10. Performance Gauges (Interview Completion Rate)
// Total interviews scheduled in range vs completed in range
$totalInterviewsStmt = $conn->prepare("
    SELECT COUNT(*) FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    WHERE ja.assigned_hr = :hrId 
      AND sa.schedule_date BETWEEN :start AND :end
");
$totalInterviewsStmt->execute($params);
$totalPast = $totalInterviewsStmt->fetchColumn();

$completedInterviewsStmt = $conn->prepare("
    SELECT COUNT(*) FROM scheduled_appointments sa
    JOIN job_applications ja ON ja.id = sa.job_application_id
    WHERE ja.assigned_hr = :hrId 
      AND sa.interview_result IS NOT NULL
      AND sa.schedule_date BETWEEN :start AND :end
");
$completedInterviewsStmt->execute($params);
$completedCount = $completedInterviewsStmt->fetchColumn();

$completionRate = $totalPast > 0 ? round(($completedCount / $totalPast) * 100) : 0;

// 11. ANALYTICS: Conversion Funnel (Filtered by application date)
// "Of candidates assigned in this period, how many were interviewed/passed/hired?"
$funnelStmt = $conn->prepare("
    SELECT 
        COUNT(DISTINCT ja.id) as assigned,
        COUNT(DISTINCT CASE WHEN sa.id IS NOT NULL THEN ja.id END) as interviewed,
        COUNT(DISTINCT CASE WHEN sa.interview_result = 'passed' THEN ja.id END) as passed,
        COUNT(DISTINCT CASE WHEN ja.status = 'hired' THEN ja.id END) as hired
    FROM job_applications ja
    LEFT JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
    WHERE ja.assigned_hr = :hrId
      AND ja.applied_at BETWEEN :start AND :end
");
$funnelStmt->execute($params);
$funnelData = $funnelStmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode([
    'totalAssigned' => $totalAssigned,
    'totalInterviews' => $totalInterviews,
    'totalTrainings' => $totalTrainings,
    'totalFeedbacks' => $totalFeedbacks,
    'todayList' => $todayList,
    'assignedList' => $assignedList,
    'interviewList' => $interviewList,
    'interviewOutcomes' => $interviewOutcomes,
    'pipelineStats' => $pipelineStats,
    'trends' => $trends,
    'performance' => [
        'completionRate' => $completionRate,
        'completedCount' => $completedCount,
        'totalPast' => $totalPast
    ],
    'funnelData' => $funnelData
]);
