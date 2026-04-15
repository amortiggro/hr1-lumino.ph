<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'list') {
    $stmt = $conn->prepare("SELECT j.id, j.title, j.job_type, j.location, j.salary_min, j.salary_max, p.name as position
                            FROM jobs j 
                            LEFT JOIN positions p ON j.position_id=p.id
                            ORDER BY j.id DESC");
    $stmt->execute();
    $jobs = $stmt->fetchAll();
    $data = [];
    foreach ($jobs as $job) {
        $data[] = [
            'id' => $job['id'],
            'title' => $job['title'],
            'position' => $job['position'],
            'job_type' => $job['job_type'],
            'location' => $job['location'],
            'salary' => '₱' . number_format($job['salary_min']) . ' - ₱' . number_format($job['salary_max'])
        ];
    }
    echo json_encode(['data' => $data]);
    exit;
}

if ($action === 'get' && isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM jobs WHERE id=:id");
    $stmt->execute(['id' => $_GET['id']]);
    $job = $stmt->fetch();
    if ($job) {
        echo json_encode(['status' => 'success', 'data' => $job]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Job not found']);
    }
    exit;
}

if ($action === 'delete' && isset($_POST['id'])) {
    $stmt = $conn->prepare("DELETE FROM jobs WHERE id=:id");
    $stmt->execute(['id' => $_POST['id']]);
    echo json_encode(['status' => 'success', 'message' => 'Job deleted']);
    exit;
}

// Save job (insert/update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['job_id'] ?? '';
    $title = strtoupper($_POST['title']) ?? '';
    $position_id = $_POST['position_id'] ?? '';
    $job_type = $_POST['jobType'] ?? '';
    $location = strtoupper($_POST['location']) ?? '';
    $salary_min = $_POST['salaryMin'] ?? 0;
    $salary_max = $_POST['salaryMax'] ?? 0;
    $description = strtoupper($_POST['description']) ?? '';
    $keyresponsibilities = strtoupper($_POST['keyresponsibilities']) ?? '';
    $qualifications = strtoupper($_POST['qualifications']) ?? '';

    if ($id) {
        $stmt = $conn->prepare("UPDATE jobs SET title=:title, position_id=:position_id, job_type=:job_type, location=:location, salary_min=:salary_min, salary_max=:salary_max, description=:description, keyresponsibilities=:keyresponsibilities, qualifications=:qualifications WHERE id=:id");
        $stmt->execute(compact('title', 'position_id', 'job_type', 'location', 'salary_min', 'salary_max', 'description', 'keyresponsibilities', 'qualifications', 'id'));
        echo json_encode(['status' => 'success', 'message' => 'Job updated']);
    } else {
        $stmt = $conn->prepare("INSERT INTO jobs (title, position_id, job_type, location, salary_min, salary_max, description, keyresponsibilities, qualifications) VALUES (:title,:position_id,:job_type,:location,:salary_min,:salary_max,:description,:keyresponsibilities,:qualifications)");
        $stmt->execute(compact('title', 'position_id', 'job_type', 'location', 'salary_min', 'salary_max', 'description', 'keyresponsibilities', 'qualifications'));
        echo json_encode(['status' => 'success', 'message' => 'Job added']);
    }
    exit;
}
