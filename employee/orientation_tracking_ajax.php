<?php
// Start output buffering
ob_start();

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr', 'admin']);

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
    // Filtering based on Tab (sent from frontend)
    $tab = $_GET['tab'] ?? 'progress';

    $statusCondition = "";
    if ($tab === 'completed') {
        $statusCondition = "AND ot.training_status = 'completed'";
    } else {
        // Default/Progress: Show everything EXCEPT completed
        // Use COALESCE to handle NULLs as 'pending' (which is != completed)
        $statusCondition = "AND (ot.training_status IS NULL OR ot.training_status != 'completed')";
    }

    // Query Verified Applicants
    $stmt = $conn->prepare("
        SELECT 
            ja.id as app_id, 
            u.id as user_id, 
            u.firstname, 
            u.lastname, 
            u.email,
            od.verified_at,
            ot.orientation_status,
            ot.training_status,
            (SELECT COUNT(*) FROM onboarding_schedules os WHERE os.job_application_id = ja.id) as schedule_count
        FROM onboarding_details od
        JOIN users u ON od.user_id = u.id
        JOIN job_applications ja ON ja.user_id = u.id
        LEFT JOIN orientation_training ot ON ot.user_id = u.id
        WHERE od.verification_status = 'verified'
        $statusCondition
    ");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Aggressive clean before output
    if (ob_get_length())
        ob_clean();

    // DEBUG: Log to file
    $log = "Time: " . date('Y-m-d H:i:s') . "\n";
    $log .= "DB Name: " . $db->db_name_debug . "\n"; // Need to expose this or infer
    $log .= "Rows Found: " . count($data) . "\n";
    if (!empty($data)) {
        $log .= "First Row: " . print_r($data[0], true) . "\n";
    } else {
        $log .= "No data found.\n";
    }
    file_put_contents('../debug_orientation.log', $log, FILE_APPEND);

    echo json_encode(['data' => $data]);

} catch (Exception $e) {
    echo json_encode(['data' => [], 'error' => $e->getMessage()]);
}
?>