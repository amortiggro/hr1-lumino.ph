<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();

$training_id = $_POST['training_id'];
$updates = $_POST['updates'] ?? [];

if (empty($updates)) {
    echo json_encode(['status' => 'error', 'message' => 'No updates received.']);
    exit;
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("UPDATE probation_checklist SET completed = :completed WHERE id = :id");

    foreach ($updates as $u) {
        $stmt->execute([
            ':completed' => $u['completed'],
            ':id' => $u['id']
        ]);
    }

    $conn->commit();

    echo json_encode(['status' => 'success', 'message' => 'Checklist updated successfully.']);

    // Check if ALL items are now completed
    $checkAll = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM probation_checklist WHERE training_id = :tid1) as total,
            (SELECT COUNT(*) FROM probation_checklist WHERE training_id = :tid2 AND completed = 1) as completed,
            CONCAT_WS(' ', u.firstname, u.lastname) as fullname
        FROM onboarding_schedules os
        JOIN scheduled_appointments sa ON sa.id = os.scheduled_appointment_id
        JOIN job_applications ja ON ja.id = sa.job_application_id
        JOIN users u ON u.id = ja.user_id
        WHERE os.id = :tid3
    ");
    $checkAll->execute(['tid1' => $training_id, 'tid2' => $training_id, 'tid3' => $training_id]);
    $res = $checkAll->fetch(PDO::FETCH_ASSOC);

    if ($res && $res['total'] > 0 && $res['total'] == $res['completed']) {
        // All completed -> Notify Admin
        require_once '../notification_helper.php';
        sendNotification($conn, null, 'admin', 'Probation Review Ready', "Checklist completed for {$res['fullname']}. Ready for review.", 'probation_review.php');
    }
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
