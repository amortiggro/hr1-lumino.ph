<?php
require_once '../config.php';
require_once '../auth/role_guard.php'; // Ensure correct path
requireRole(['hr']);

header('Content-Type: application/json');

// Fetch applicants who are 'hired' join with job_offers to see status

try {
    // Fetch parameters
    $type = $_GET['type'] ?? 'offers';

    // Fetch applicants who are 'hired' join with job_offers to see status
    $sql = "SELECT 
                ja.id as job_app_id,
                u.firstname, u.lastname,
                j.title as job_title,
                ja.applied_at as hired_date, 
                jo.id as offer_id,
                jo.status as offer_status,
                jo.signed_at,
                j.salary_min, j.salary_max
            FROM job_applications ja
            JOIN users u ON ja.user_id = u.id
            JOIN jobs j ON ja.job_id = j.id
            LEFT JOIN scheduled_appointments sa ON ja.id = sa.job_application_id
            LEFT JOIN job_offers jo ON ja.id = jo.job_application_id
            WHERE (ja.status = 'hired' OR sa.interview_result = 'hired')";

    if ($type === 'contracts') {
        $sql .= " AND jo.status = 'signed'";
    } else {
        // 'offers' tab: everything that is NOT signed (including null/unsent)
        $sql .= " AND (jo.status != 'signed' OR jo.status IS NULL)";
    }

    $sql .= " GROUP BY ja.id ORDER BY ja.id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    foreach ($results as $row) {
        $data[] = [
            'id' => $row['job_app_id'],
            'applicant_name' => $row['firstname'] . ' ' . $row['lastname'],
            'job_title' => $row['job_title'],
            'hired_date' => date('M d, Y', strtotime($row['hired_date'])),
            'offer_id' => $row['offer_id'],
            'offer_status' => $row['offer_status'],
            'signed_at' => $row['signed_at'] ? date('M d, Y', strtotime($row['signed_at'])) : null,
            'expected_salary' => $row['salary_min']
        ];
    }

    echo json_encode(['data' => $data]);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>