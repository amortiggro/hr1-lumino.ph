<?php
// Suppress all errors and warnings before any output
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

// Clear any output buffer that might have been started
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $offerId = $_POST['offer_id'] ?? null;
        $signature = $_POST['signature'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;

        if (empty($offerId) || empty($signature) || empty($userId)) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required data']);
            exit;
        }

        // Verify ownership
        $stmt = $conn->prepare("
            SELECT jo.id 
            FROM job_offers jo 
            JOIN job_applications ja ON jo.job_application_id = ja.id
            WHERE jo.id = ? AND ja.user_id = ?
        ");
        $stmt->execute([$offerId, $userId]);
        if (!$stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Access denied']);
            exit;
        }

        // Save signature and update status to Onboarding
        $stmt = $conn->prepare("
            UPDATE job_offers jo 
            JOIN job_applications ja ON jo.job_application_id = ja.id
            SET jo.status='signed', jo.signature_data=?, jo.signed_at=NOW(),
                ja.status='Onboarding'
            WHERE jo.id=?
        ");

        if (!$stmt->execute([$signature, $offerId])) {
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
            exit;
        }

        // Fetch details for email
        $stmt = $conn->prepare("
            SELECT u.id as user_id, u.email, u.firstname, u.lastname, jo.salary_offer, j.title, ja.assigned_hr
            FROM job_offers jo
            JOIN job_applications ja ON jo.job_application_id = ja.id
            JOIN jobs j ON ja.job_id = j.id
            JOIN users u ON ja.user_id = u.id
            WHERE jo.id = ?
        ");
        $stmt->execute([$offerId]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($details) {
            // Create onboarding record if it doesn't exist
            $stmt = $conn->prepare("SELECT id FROM onboarding_details WHERE user_id = ?");
            $stmt->execute([$details['user_id']]);

            if (!$stmt->fetch()) {
                // Create new onboarding record with 'pending' status
                $stmt = $conn->prepare("
                    INSERT INTO onboarding_details (user_id, verification_status, created_at)
                    VALUES (?, 'pending', NOW())
                ");
                $stmt->execute([$details['user_id']]);
            }

            // Try to send welcome email (suppress any errors)
            try {
                $startDate = date('Y-m-d', strtotime('next Monday'));
                require_once '../mail_helper.php';
                @sendWelcomeEmail($details['email'], $details['firstname'] . ' ' . $details['lastname'], $details['title'], $startDate);
            } catch (Exception $e) {
                // Email failed, but continue anyway
            }

            // Real-time Notifications
            require_once '../notifications_helper.php';

            // Notify HR
            if (!empty($details['assigned_hr'])) {
                sendNotification(
                    $details['assigned_hr'],
                    "Contract Signed",
                    $details['firstname'] . ' ' . $details['lastname'] . " has signed the contract for " . $details['title'],
                    "../employee/onboarding.php"
                );
            }

            // Notify Applicant
            sendNotification(
                $details['user_id'],
                "Contract Signed",
                "You have successfully signed the contract for " . $details['title'],
                "onboarding.php"
            );
        }

        echo json_encode(['status' => 'success', 'message' => 'Contract signed successfully']);

    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
?>