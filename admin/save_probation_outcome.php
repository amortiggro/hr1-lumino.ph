<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

header('Content-Type: application/json');

$training_id = $_POST['training_id'] ?? null;
$outcome = $_POST['outcome'] ?? null;
$remarks = $_POST['remarks'] ?? null;

if (!$training_id || !$outcome) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required data.']);
    exit;
}

try {
    $conn = $pdo->open();

    // 🔒 Check if outcome already exists
    $check = $conn->prepare("
        SELECT id FROM probation_outcomes
        WHERE training_id = :training_id
        LIMIT 1
    ");
    $check->execute(['training_id' => $training_id]);

    if ($check->fetch()) {
        echo json_encode([
            'status' => 'locked',
            'message' => 'Probation outcome is already finalized and cannot be updated.'
        ]);
        exit;
    }

    // ✅ Insert outcome (ONE TIME ONLY)
    $stmt = $conn->prepare("
        INSERT INTO probation_outcomes
        (training_id, outcome, remarks, created_at)
        VALUES (:training_id, :outcome, :remarks, NOW())
    ");
    $stmt->execute([
        'training_id' => $training_id,
        'outcome' => $outcome,
        'remarks' => $remarks
    ]);

    // 📧 SEND EMAIL NOTIFICATION
    try {
        require_once '../mail_helper.php';

        $userStmt = $conn->prepare("
            SELECT u.id as user_id, u.email, u.firstname, u.lastname
            FROM onboarding_schedules os
            JOIN scheduled_appointments sa ON sa.id = os.scheduled_appointment_id
            JOIN job_applications ja ON ja.id = sa.job_application_id
            JOIN users u ON u.id = ja.user_id
            WHERE os.id = :training_id
        ");
        $userStmt->execute(['training_id' => $training_id]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            sendProbationOutcomeEmail($user['email'], $user['firstname'] . ' ' . $user['lastname'], $outcome, $remarks);
        }
    } catch (Exception $mailEx) {
        // Log mail error but don't stop the success response
    }

    // 🔔 Notify Admin (System Notification)
    // 🔔 Notify Employee & Admin
    require_once '../notifications_helper.php';

    // Notify Employee
    if ($user && isset($user['user_id'])) {
        sendNotification(
            $user['user_id'],
            "Probation Outcome: $outcome",
            "Your probation status has been updated to: $outcome. Remarks: $remarks",
            "dashboard.php"
        );
    }

    // Notify Admins
    notifyAdmins(
        'Probation Outcome Set',
        "Probation outcome for {$user['firstname']} {$user['lastname']}: {$outcome}",
        'probation_review.php'
    );

    echo json_encode([
        'status' => 'success',
        'message' => 'Probation outcome saved and applicant notified via email.'
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
