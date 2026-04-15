<?php
require_once '../config.php';

$name = $_GET['name'] ?? '';
$hr_id = $_GET['hr_id'] ?? '';
$filter = $_GET['status_filter'] ?? 'screening';

$whereClause = "";

if ($filter === 'passed') {
    $whereClause = "AND ja.status IN ('passed', 'scheduled_initial', 'passed_initial', 'scheduled_final', 'hired')";
} elseif ($filter === 'failed') {
    $whereClause = "AND ja.status IN ('failed', 'failed_initial', 'rejected')";
} else {
    // Default: Screening (Assigned to HR, including those passed by AI but pending HR decision)
    $whereClause = "AND ja.status IN ('assigned', 'passed_screening', 'pending')";
}

$sql = "
    SELECT ja.id, u.firstname, u.lastname, u.email, j.title AS job_title,
           ja.resume, ja.status, ja.applied_at
    FROM job_applications ja
    LEFT JOIN users u ON u.id = ja.user_id
    JOIN jobs j ON j.id = ja.job_id
    WHERE (u.role = 'applicant' OR u.role IS NULL)
    AND (ja.assigned_hr = '$hr_id' OR ((ja.assigned_hr IS NULL OR ja.assigned_hr = 0 OR ja.assigned_hr = '') AND ja.status IN ('pending', 'passed_screening')))
    $whereClause
";

if ($name) {
    $sql .= " AND CONCAT(u.firstname,' ',u.lastname) LIKE :name";
}

$sql .= " ORDER BY ja.applied_at DESC";

$stmt = $conn->prepare($sql);

if ($name) {
    $stmt->execute([':name' => "%$name%"]);
} else {
    $stmt->execute();
}

$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach ($applicants as $row) {
    $data[] = [
        'id' => $row['id'],
        'fullname' => htmlspecialchars(ucwords(trim(($row['firstname'] ?? 'Unknown applicant') . ' ' . ($row['lastname'] ?? '')))),
        'email' => htmlspecialchars($row['email'] ?? 'N/A'),
        'job_title' => htmlspecialchars($row['job_title'] ?? 'N/A'),
        'resume' => $row['resume'],
        'status' => $row['status'],
        'applied_at' => $row['applied_at']
    ];
}

echo json_encode(['data' => $data]);
