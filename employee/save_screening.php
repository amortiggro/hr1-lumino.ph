<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

if (!isset($_GET['app'], $_POST['rating'], $_POST['final_status'])) {
    header("Location: ../page-404");
    exit;
}

$appId = (int) $_GET['app'];
$ratings = $_POST['rating'];
$status = $_POST['final_status'];

$conn->beginTransaction();

try {
    // Save / Update ratings
    $stmt = $conn->prepare("
        INSERT INTO screening_results (job_application_id, question_id, rating)
        VALUES (:app_id, :question_id, :rating)
        ON DUPLICATE KEY UPDATE rating = VALUES(rating)
    ");

    foreach ($ratings as $questionId => $rating) {
        $stmt->execute([
            'app_id' => $appId,
            'question_id' => (int)$questionId,
            'rating' => (int)$rating
        ]);
    }

    // Update final status
    $updateStatus = $conn->prepare("
        UPDATE job_applications
        SET status = :status
        WHERE id = :id
    ");
    $updateStatus->execute([
        'status' => $status,
        'id' => $appId
    ]);

    $conn->commit();

    header("Location: screening.php?app=$appId&saved=1");
    exit;

} catch (Exception $e) {
    $conn->rollBack();
    die("Error saving screening.");
}
