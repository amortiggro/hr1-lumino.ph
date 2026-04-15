<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();

$scheduleId = $_POST['schedule_id'] ?? null;
$file = $_FILES['training_file'] ?? null;

if (!$scheduleId || !$file) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit;
}

$allowed = ['pdf', 'docx', 'pptx', 'zip'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid file type.']);
    exit;
}

$uploadDir = '../uploads/training/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$filename = uniqid('training_') . '.' . $ext;
$filepath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode(['status' => 'error', 'message' => 'File upload failed.']);
    exit;
}

/**
 * SAVE FILE RECORD
 */
$stmt = $conn->prepare("
    INSERT INTO training_attachments
        (onboarding_schedule_id, file_name, file_path, uploaded_by)
    VALUES
        (:sid, :name, :path, :uid)
");
$stmt->execute([
    'sid' => $scheduleId,
    'name' => $file['name'],
    'path' => $filename,
    'uid' => $_SESSION['user_id']
]);

/**
 * UPDATE TRAINING STATUS
 */
$conn->prepare("
    UPDATE onboarding_schedules
    SET orientation_status = 'IN PROGRESS'
    WHERE id = :id
")->execute(['id' => $scheduleId]);

echo json_encode(['status' => 'success']);
