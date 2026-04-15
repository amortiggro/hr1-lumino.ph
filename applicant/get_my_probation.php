<?php
// Start output buffering
ob_start();

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

// Suppress errors and clean buffer
error_reporting(0);
ini_set('display_errors', 0);
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

$userId = $_SESSION['user_id'];

try {
    $db = new Database();
    $conn = $db->open();

    // 1. Get Main Status
    $stmt = $conn->prepare("
        SELECT 
            pe.start_date,
            pe.days_left,
            pe.status as probation_status,
            DATEDIFF(NOW(), pe.start_date) as days_elapsed
        FROM probation_employees pe
        WHERE pe.user_id = ?
    ");
    $stmt->execute([$userId]);
    $probation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$probation) {
        echo json_encode(['status' => 'not_found']);
        exit;
    }

    // Calculate Progress
    $daysElapsed = $probation['days_elapsed'];
    $probation['progress_percent'] = min(100, round(($daysElapsed / 90) * 100));
    $probation['days_remaining'] = 90 - $daysElapsed;

    // 2. Get Reviews
    $stmtReviews = $conn->prepare("
        SELECT 
            review_day, 
            hr_notes, 
            hr_status, 
            date(created_at) as review_date
        FROM probation_reviews
        WHERE employee_id = (SELECT id FROM probation_employees WHERE user_id = ?)
        ORDER BY created_at DESC
    ");
    $stmtReviews->execute([$userId]);
    $reviews = $stmtReviews->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'probation' => $probation,
        'reviews' => $reviews
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>