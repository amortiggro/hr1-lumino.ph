<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$upload_dir = __DIR__ . '/../uploads/avatars/';

// Diagnostic logging
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        error_log("Failed to create upload directory: $upload_dir");
    }
}
if (!is_writable($upload_dir)) {
    error_log("Upload directory is not writable: $upload_dir");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    // Validations
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($file_ext, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.']);
        exit;
    }

    if ($file['size'] > 2 * 1024 * 1024) { // 2MB Limit
        echo json_encode(['success' => false, 'message' => 'File size exceeds 2MB limit.']);
        exit;
    }

    $filename = 'avatar_' . $user_id . '_' . time() . '.' . $file_ext;
    $target_file = $upload_dir . $filename;

    // Fetch old avatar to delete it if exists
    $stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $old_avatar = $stmt->fetchColumn();

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        // Update Database
        $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $stmt->execute([$filename, $user_id]);

        // Delete old avatar file if it exists and is not the default
        if ($old_avatar && file_exists($upload_dir . $old_avatar)) {
            unlink($upload_dir . $old_avatar);
        }

        echo json_encode(['success' => true, 'message' => 'Profile picture updated successfully.', 'filename' => $filename]);
    } else {
        $error_msg = 'Failed to move uploaded file.';
        if (!is_writable($upload_dir)) {
            $error_msg .= ' Upload directory is not writable.';
        }
        echo json_encode(['success' => false, 'message' => $error_msg, 'debug' => $file['error']]);
    }
} else {
    $msg = 'No file uploaded.';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        $msg = 'Not a POST request.';
    echo json_encode(['success' => false, 'message' => $msg, 'post_size' => $_SERVER['CONTENT_LENGTH'] ?? 0]);
}
?>