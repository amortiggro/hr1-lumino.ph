<?php
require_once '../config.php';

$name = $_GET['name'] ?? '';
$hr_id = $_GET['hr_id'] ?? '';

$sql = "
    SELECT ja.id, u.firstname, u.lastname, u.email, j.title AS job_title,
           ja.resume, ja.status, ja.applied_at
    FROM job_applications ja
    JOIN users u ON u.id = ja.user_id
    JOIN jobs j ON j.id = ja.job_id
    WHERE u.role = 'applicant' 
    AND ja.status ='assigned'
    AND ja.assigned_hr = '$hr_id'
";

if($name){
    $sql .= " AND CONCAT(u.firstname,' ',u.lastname) LIKE :name";
}

$sql .= " ORDER BY ja.applied_at DESC";

$stmt = $conn->prepare($sql);

if($name){
    $stmt->execute([':name' => "%$name%"]);
} else {
    $stmt->execute();
}

$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = [];
foreach($applicants as $row){
    $data[] = [
        'id' => $row['id'],
        'fullname' => htmlspecialchars(ucwords($row['firstname'].' '.$row['lastname'])),
        'email' => htmlspecialchars($row['email']),
        'job_title' => htmlspecialchars($row['job_title']),
        'resume' => $row['resume'],
        'status' => $row['status'],
        'applied_at' => $row['applied_at']
    ];
}

echo json_encode(['data'=>$data]);
