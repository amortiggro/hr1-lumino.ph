<?php
require_once '../config.php';

$sql = "
    SELECT u.id, CONCAT(u.firstname, ' ', u.lastname) AS name,
           COUNT(ja.id) AS assigned_count
    FROM users u
    LEFT JOIN job_applications ja 
        ON ja.assigned_hr = u.id
    WHERE u.role = 'hr'
    GROUP BY u.id
    HAVING assigned_count < 10
    ORDER BY name ASC
";

$stmt = $conn->query($sql);
$hrs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$hrs) {
    echo '<option value="">No available HRs</option>';
    exit;
}

echo '<option value="">Select HR</option>';
foreach ($hrs as $hr) {
    echo '<option value="' . $hr['id'] . '">'
        . htmlspecialchars($hr['name'])
        . ' (' . $hr['assigned_count'] . '/10)'
        . '</option>';
}
