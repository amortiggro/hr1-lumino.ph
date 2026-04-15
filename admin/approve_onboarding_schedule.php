<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

require_once '../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = $pdo->open();

$id = $_POST['id'] ?? null;

if (!$id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.'
    ]);
    exit;
}

/**
 * 1. GET schedule details + applicant email
 */
$stmt = $conn->prepare("
    SELECT 
        os.type,
        os.orientation_type,
        os.schedule_date,
        os.schedule_time,
        os.location,
        os.notes,
        u.email,
        u.firstname,
        u.lastname
    FROM onboarding_schedules os
    LEFT JOIN job_applications ja ON ja.id = os.job_application_id
    LEFT JOIN scheduled_appointments sa ON sa.id = os.scheduled_appointment_id
    LEFT JOIN job_applications ja2 ON ja2.id = sa.job_application_id
    INNER JOIN users u ON u.id = COALESCE(ja.user_id, ja2.user_id)
    WHERE os.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$schedule = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$schedule) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Schedule not found.'
    ]);
    exit;
}

/**
 * 2. APPROVE schedule
 */
$stmt = $conn->prepare("
    UPDATE onboarding_schedules
    SET admin_approved = 1, admin_approved_date = CURRENT_TIMESTAMP()
    WHERE id = :id
");
$stmt->execute([':id' => $id]);

/**
 * 3. SEND EMAIL if ORIENTATION
 */
if ($schedule['type'] === 'orientation') {

    $date = date('F d, Y', strtotime($schedule['schedule_date']));
    $time = date('h:i A', strtotime($schedule['schedule_time']));

    $mail = new PHPMailer(true);

    try {
        // SMTP SETTINGS
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $mailer_un;
        $mail->Password = $mailer_pass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // EMAIL HEADERS
        $mail->setFrom($mailer_un, 'HR Department');
        $mail->addAddress($schedule['email'], $schedule['firstname'] . ' ' . $schedule['lastname']);

        // CONTENT
        $mail->isHTML(false); // Plain text
        $mail->Subject = 'Orientation Schedule Approved';

        $mail->Body = "
Good day {$schedule['firstname']} {$schedule['lastname']},

Your orientation schedule has been approved.

Orientation Details:
-------------------------
Type: {$schedule['orientation_type']}
Date: {$date}
Time: {$time}
Location: {$schedule['location']}

Notes:
{$schedule['notes']}

Please arrive at least 15 minutes early.

Thank you,
HR Department
";

        $mail->send();

    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Email could not be sent. Mailer Error: ' . $mail->ErrorInfo
        ]);
        exit;
    }
}

echo json_encode([
    'status' => 'success',
    'message' => 'Schedule approved successfully.'
]);
