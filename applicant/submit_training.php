<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$conn = $pdo->open();

$response = [
    'status' => 'error',
    'message' => 'Invalid request.'
];

$trainingId = $_POST['training_id'] ?? null;

if (!$trainingId || empty($_FILES['training_file'])) {
    echo json_encode($response);
    exit;
}

/**
 * VALIDATE FILE
 */
$allowedExt = ['pdf', 'docx', 'pptx', 'zip'];
$file = $_FILES['training_file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowedExt)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid file type.'
    ]);
    exit;
}

/**
 * PREPARE UPLOAD
 */
$uploadDir = '../uploads/submissions/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$uniqueName = uniqid('submission_') . '.' . $ext;
$targetPath = $uploadDir . $uniqueName;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to upload file.'
    ]);
    exit;
}

/**
 * INSERT OR UPDATE SUBMISSION
 */
$stmt = $conn->prepare("
    SELECT id 
    FROM training_submissions 
    WHERE onboarding_schedule_id = :id
");
$stmt->execute(['id' => $trainingId]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    $stmt = $conn->prepare("
        UPDATE training_submissions
        SET file_name = :name,
            file_path = :path,
            uploaded_at = NOW()
        WHERE onboarding_schedule_id = :id
    ");
} else {
    $stmt = $conn->prepare("
        INSERT INTO training_submissions
            (onboarding_schedule_id, file_name, file_path)
        VALUES
            (:id, :name, :path)
    ");
}

$stmt->execute([
    'id'   => $trainingId,
    'name' => $file['name'],
    'path' => $uniqueName
]);

/**
 * UPDATE TRAINING STATUS
 */
$stmt = $conn->prepare("
    UPDATE onboarding_schedules
    SET orientation_status = 'IN PROGRESS'
    WHERE id = :id
      AND orientation_status = 'PENDING'
");
$stmt->execute(['id' => $trainingId]);

echo json_encode([
    'status' => 'success',
    'message' => 'Training submitted successfully.'
]);
