<?php
ob_start();
require_once '../config.php';
session_start();

header('Content-Type: application/json');

try {
    ob_clean(); // Ensure no previous output

    $requestId = $_POST['request_id'] ?? null;
    $status = $_POST['status'] ?? null;

    if (!$requestId || !in_array($status, ['approved', 'rejected'])) {
        throw new Exception('Invalid request data.');
    }

    $conn->beginTransaction();

    // 1. Update hiring request
    $stmt = $conn->prepare("UPDATE hiring_requests SET status = ? WHERE id = ?");
    $stmt->execute([$status, $requestId]);

    // 2. Update job application status
    $stmt = $conn->prepare("
        SELECT sa.job_application_id 
        FROM hiring_requests hr
        JOIN scheduled_appointments sa ON sa.id = hr.scheduled_appointment_id
        WHERE hr.id = ?
    ");
    $stmt->execute([$requestId]);
    $appId = $stmt->fetchColumn();

    if ($appId) {
        $appStatus = ($status === 'approved') ? 'passed' : 'failed';
        $stmt = $conn->prepare("UPDATE job_applications SET status = ? WHERE id = ?");
        $stmt->execute([$appStatus, $appId]);

        // 3. Send Email Notification
        require_once '../mail_helper.php';
        require_once '../notifications_helper.php'; // Notify HR

        // Fetch User and HR info
        $stmt = $conn->prepare("
            SELECT ja.user_id, u.email, u.firstname, u.lastname, j.title, hr.requested_by
            FROM job_applications ja
            JOIN users u ON u.id = ja.user_id
            JOIN jobs j ON j.id = ja.job_id
            JOIN hiring_requests hr ON hr.scheduled_appointment_id = (
                SELECT id FROM scheduled_appointments WHERE job_application_id = ja.id LIMIT 1
            )
            WHERE ja.id = ?
        ");
        $stmt->execute([$appId]);
        $app = $stmt->fetch();

        if ($app) {
            sendHiringDecisionEmail(
                $app['email'],
                $app['firstname'] . ' ' . $app['lastname'],
                $app['title'],
                $status
            );

            // Notify the HR who requested it
            if ($app['requested_by']) {
                $notifTitle = "Hiring Request " . ucfirst($status);
                $notifMsg = "Admin " . $status . " the hiring request for " . $app['firstname'] . " " . $app['lastname'];
                // Correct signature: userId, title, message, link
                sendNotification($app['requested_by'], $notifTitle, $notifMsg, "hiring_requests.php");
            }

            // Notify the Applicant
            $applicantMsg = ($status === 'approved')
                ? "Congratulations! You have been selected for the position of " . $app['title'] . ". Check your email for details."
                : "Thank you for your interest in the " . $app['title'] . " position. Unfortunately, we have decided to proceed with other candidates.";

            $applicantLink = ($status === 'approved') ? "job_offers.php" : "dashboard.php";

            sendNotification($app['user_id'], "Application Update", $applicantMsg, $applicantLink);
        }
    }

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Hiring decision updated to ' . ucfirst($status) . '.'
    ]);

} catch (Exception $e) {
    if (isset($conn))
        $conn->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>