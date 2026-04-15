<?php
// Start output buffering
ob_start();

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

// Suppress errors and clean buffer
error_reporting(0);
ini_set('display_errors', 0);
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

try {
    $db = new Database();
    $conn = $db->open();

    // Query Verified Applicants
    // Join with onboarding_schedules to see if they are already scheduled
    $stmt = $conn->prepare("
        SELECT 
            u.id as user_id, 
            pe.id as probation_id,
            u.firstname, 
            u.lastname, 
            u.email,
            pe.start_date,
            pe.days_left,
            pe.status as probation_status,
            DATEDIFF(NOW(), pe.start_date) as days_elapsed
        FROM probation_employees pe
        JOIN users u ON pe.user_id = u.id
        ORDER BY pe.start_date DESC
    ");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate additional fields in PHP
    foreach ($data as &$row) {
        $daysElapsed = $row['days_elapsed'];

        // Next Review Logic
        if ($daysElapsed < 30) {
            $row['next_review'] = '30-Day (' . (30 - $daysElapsed) . ' days left)';
            $row['review_status'] = 'Pending';
        } elseif ($daysElapsed < 60) {
            $row['next_review'] = '60-Day (' . (60 - $daysElapsed) . ' days left)';
            $row['review_status'] = 'Pending';
        } elseif ($daysElapsed < 90) {
            $row['next_review'] = 'Final (' . (90 - $daysElapsed) . ' days left)';
            $row['review_status'] = 'URGENT';
        } else {
            $row['next_review'] = 'Overdue';
            $row['review_status'] = 'Overdue';
        }

        // Progress Calculation
        $row['progress_percent'] = min(100, round(($daysElapsed / 90) * 100));
    }

    // Aggressive clean before output
    if (ob_get_length())
        ob_clean();

    echo json_encode(['data' => $data]);

} catch (Exception $e) {
    echo json_encode(['data' => [], 'error' => $e->getMessage()]);
}
?>