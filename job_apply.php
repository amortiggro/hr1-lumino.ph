<?php
session_start();
require_once 'config.php';
require_once 'notifications_helper.php';

// Disable error display to prevent HTML warnings from breaking JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Unauthorized'];

try {
    /**
     * 1. AUTH CHECK
     */
    if (
        !isset($_SESSION['user_id'], $_SESSION['role']) ||
        $_SESSION['role'] !== 'applicant'
    ) {
        echo json_encode($response);
        exit;
    }

    $user_id = (int) $_SESSION['user_id'];

    // VERIFY USER STILL EXISTS (Prevent orphaned records if account was deleted)
    $stmtUser = $conn->prepare("SELECT id FROM users WHERE id = :id LIMIT 1");
    $stmtUser->execute([':id' => $user_id]);
    if (!$stmtUser->fetch()) {
        session_destroy();
        echo json_encode(['status' => 'error', 'message' => 'Your account no longer exists. Please register again.']);
        exit;
    }

    $job_id = (int) ($_POST['job_id'] ?? 0);

    if ($job_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid job']);
        exit;
    }

    /**
     * 2. PREVENT DUPLICATE APPLICATION
     */
    $check = $conn->prepare("
        SELECT id
        FROM job_applications
        WHERE job_id = :job_id AND user_id = :user_id
        LIMIT 1
    ");
    $check->execute([
        ':job_id' => $job_id,
        ':user_id' => $user_id
    ]);

    if ($check->fetch()) {
        echo json_encode([
            'status' => 'error',
            'message' => 'You have already applied for this job'
        ]);
        exit;
    }

    /**
     * 3. RESUME UPLOAD (OPTIONAL)
     */
    $resume = null;

    if (!empty($_FILES['resume']['name'])) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9\._-]/', '_', $_FILES['resume']['name']);
        $resumePath = $uploadDir . $filename;

        if (!move_uploaded_file($_FILES['resume']['tmp_name'], $resumePath)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Resume upload failed'
            ]);
            exit;
        }

        $resume = $resumePath;
    }

    /**
     * 4. PROXY AI SCREENING & JOB DETAILS
     */
    
    // Fetch Job Qualifications
    $jobStmt = $conn->prepare("SELECT title, qualifications FROM jobs WHERE id = :id");
    $jobStmt->execute([':id' => $job_id]);
    $job = $jobStmt->fetch();

    if (!$job) {
        throw new Exception("Job not found.");
    }

    $qualifications = $job['qualifications'] ?? '';
    $jobTitle = $job['title'] ?? 'Requested Position';

    // Evaluate
    $screening_score = 0;
    $screening_feedback = "Screening pending";
    
    // Check if ScreeningService exists before requiring
    try {
        if (file_exists('ScreeningService.php')) {
            require_once 'ScreeningService.php';
            if (class_exists('ScreeningService')) {
                $screener = new ScreeningService();
                $evaluation = $screener->evaluate($qualifications, $resume ?? ''); // Pass resume path
                $screening_score = $evaluation['score'] ?? 0;
                $screening_feedback = $evaluation['feedback'] ?? 'No feedback';
                $is_qualified = $evaluation['is_qualified'] ?? false;
            }
        }
    } catch (Throwable $e) {
        // Silently fail if ScreeningService or its dependencies are broken
        error_log("Screening Service Failed: " . $e->getMessage());
        $screening_feedback = "Screening skipped due to configuration error.";
    }

    // Auto-assign HR
    $assigned_hr = null;
    $status = 'pending';

    // Find an HR with less than 10 applicants
    $hrQuery = $conn->query("
        SELECT u.id
        FROM users u
        WHERE u.role = 'hr'
          AND (SELECT COUNT(*) FROM job_applications ja WHERE ja.assigned_hr = u.id) < 10
        LIMIT 1
    ");

    if ($hr = $hrQuery->fetch()) {
        $assigned_hr = $hr['id'];
        $status = 'assigned';
    }

    if (isset($is_qualified) && $is_qualified) {
        $status = 'passed_screening';
    }

    /**
     * 5. INSERT APPLICATION
     */
    // Check if score columns exist in schema (rudimentary check or just try/catch)
    // We will assume they exist based on previous Context, but catch PDOException if not.

    $stmt = $conn->prepare("
        INSERT INTO job_applications (job_id, user_id, resume, status, assigned_hr, screening_score, screening_feedback, applied_at)
        VALUES (:job_id, :user_id, :resume, :status, :assigned_hr, :score, :feedback, NOW())
    ");

    $stmt->execute([
        ':job_id' => $job_id,
        ':user_id' => $user_id,
        ':resume' => $resume,
        ':status' => $status,
        ':assigned_hr' => $assigned_hr,
        ':score' => $screening_score,
        ':feedback' => $screening_feedback
    ]);

    // Notify HR
    if ($assigned_hr) {
        $applicantName = $_SESSION['fullname'] ?? 'An applicant';
        sendNotification(
            $assigned_hr,
            "New Application",
            "$applicantName has applied for $jobTitle",
            "../employee/onboarding.php"
        );
    }

    // Notify Applicant
    sendNotification(
        $user_id,
        "Application Submitted",
        "You have successfully applied for $jobTitle",
        "dashboard.php"
    );

    echo json_encode([
        'status' => 'success',
        'message' => 'Application submitted successfully'
    ]);

} catch (Throwable $e) {
    // Catch fatal errors and exceptions
    error_log("Job Apply Error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'System Error: ' . $e->getMessage() // Return message for debugging
    ]);
}
