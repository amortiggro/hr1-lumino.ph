<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
require_once '../mail_helper.php';
require_once '../notifications_helper.php';

header('Content-Type: application/json');

try {
    $conn->beginTransaction();
    $messages = [];
    $assignedCount = 0;
    $onboardingCount = 0;

    // Optional targeting
    $targetAppointmentId = $_GET['appointment_id'] ?? null;
    $targetType = $_GET['type'] ?? null; // 'orientation' or 'training'
    $targetAppId = $_GET['application_id'] ?? null;

    file_put_contents('debug_auto_schedule.txt', date('Y-m-d H:i:s') . " - Request: Type=$targetType, AppId=$targetAppId\n", FILE_APPEND);

    // ============================================
    // 0. SELF-HEALING: Fix Inconsistent Statuses
    // ============================================
    // If an applicant has a scheduled appointment but status is still 'passed', fix it.
    $stmt = $conn->prepare("
        UPDATE job_applications 
        SET status = 'scheduled' 
        WHERE status = 'passed' 
        AND id IN (SELECT job_application_id FROM scheduled_appointments)
    ");
    $stmt->execute();

    // ============================================
    // 1. AUTO-ASSIGN & SCHEDULE NEW APPLICANTS (Load Balancing)
    // ============================================

    // Get Pending Applications (unassigned)
    // ============================================
    // 1. AUTO-ASSIGN & SCHEDULE NEW APPLICANTS
    // ============================================

    // Get Pending Applications (unassigned) - ONLY those who passed screening
    $stmt = $conn->prepare("SELECT id FROM job_applications WHERE assigned_hr IS NULL AND status = 'passed'");
    $stmt->execute();
    $pendingApps = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get Active HRs
    $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'hr' AND status = 1");
    $stmt->execute();
    $hrs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($hrs) > 0) {
        foreach ($pendingApps as $app) {
            $assignedHR = null;

            // Find an HR with < 5 active applicants
            foreach ($hrs as $hr) {
                $stmt = $conn->prepare("
                    SELECT COUNT(*) FROM job_applications 
                    WHERE assigned_hr = ? AND status IN ('assigned', 'scheduled', 'pending', 'passed')
                ");
                $stmt->execute([$hr['id']]);
                $load = $stmt->fetchColumn();

                if ($load < 5) {
                    $assignedHR = $hr['id'];
                    break;
                }
            }

            if ($assignedHR) {
                // Assign HR
                $stmt = $conn->prepare("UPDATE job_applications SET assigned_hr = ? WHERE id = ?");
                $stmt->execute([$assignedHR, $app['id']]);

                // We will schedule them in the next step (Unified Scheduling)
            }
        }
    }

    // ============================================
    // 1.5. SCHEDULE INTERVIEWS (For Assigned but Unscheduled)
    // ============================================

    // Select applicants who are assigned, passed screening, but NO schedule
    $stmt = $conn->prepare("
        SELECT ja.id, ja.user_id, u.email, u.firstname, u.lastname
        FROM job_applications ja 
        JOIN users u ON ja.user_id = u.id
        LEFT JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
        WHERE ja.assigned_hr IS NOT NULL 
          AND ja.status IN ('passed', 'assigned')
          AND (sa.id IS NULL OR ja.id = :target_app_id)
    ");
    $stmt->execute([':target_app_id' => $targetAppId]);
    $readyForSchedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($readyForSchedule as $app) {
        // Pick a random date in next 5 days, random time 9-4
        for ($d = 1; $d <= 7; $d++) {
            $date = date('Y-m-d', strtotime("+$d days"));
            if (date('N', strtotime($date)) >= 6)
                continue; // Skip weekends

            $hour = rand(9, 15);
            $time = sprintf("%02d:00:00", $hour);

            // Insert/Update Schedule
            $stmt = $conn->prepare("
                INSERT INTO scheduled_appointments 
                (job_application_id, schedule_date, schedule_time, schedule_location, notes) 
                VALUES (?, ?, ?, 'Online Interview', 'AI Auto-Scheduled')
                ON DUPLICATE KEY UPDATE 
                schedule_date = VALUES(schedule_date),
                schedule_time = VALUES(schedule_time),
                schedule_location = VALUES(schedule_location),
                notes = VALUES(notes)
            ");
            $stmt->execute([$app['id'], $date, $time]);

            // Update Status to 'scheduled' so they disappear from the "To Schedule" list
            $stmt = $conn->prepare("UPDATE job_applications SET status = 'scheduled' WHERE id = ?");
            $stmt->execute([$app['id']]);

            // Send Email Notification
            sendInterviewNotification(
                $app['email'],
                $app['firstname'] . ' ' . $app['lastname'],
                $date,
                $time,
                'Online Interview',
                'AI Auto-Scheduled'
            );

            // Real-time Notification
            sendNotification(
                $app['user_id'],
                "Interview Scheduled",
                "Your interview is scheduled for " . date('M d, Y', strtotime($date)) . " at " . date('h:i A', strtotime($time)),
                "dashboard.php"
            );

            $assignedCount++;
            break;
        }
    }

    // ============================================
    // 1.6. SCHEDULE FINAL INTERVIEWS (Targeted)
    // ============================================
    if ($targetType === 'final_interview' && $targetAppId) {
        file_put_contents('debug_auto_schedule.txt', "Type matched final_interview. Checking existing schedule...\n", FILE_APPEND);

        // Check if already has final interview
        $stmt = $conn->prepare("SELECT id FROM scheduled_appointments WHERE job_application_id = ? AND interview_type = 'final'");
        $stmt->execute([$targetAppId]);

        if ($existing = $stmt->fetch()) {
            file_put_contents('debug_auto_schedule.txt', "Already has final interview: " . $existing['id'] . "\n", FILE_APPEND);
        } else {
            file_put_contents('debug_auto_schedule.txt', "No existing final interview. Proceeding to schedule...\n", FILE_APPEND);

            // Fetch applicant details
            $stmt = $conn->prepare("SELECT ja.user_id, u.email, u.firstname, u.lastname FROM job_applications ja JOIN users u ON ja.user_id = u.id WHERE ja.id = ?");
            $stmt->execute([$targetAppId]);
            $app = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($app) {
                file_put_contents('debug_auto_schedule.txt', "Applicant found: " . $app['email'] . "\n", FILE_APPEND);

                // Schedule for 3-5 days from now
                $d = rand(3, 5);
                $date = date('Y-m-d', strtotime("+$d days"));
                // Avoid weekends
                while (date('N', strtotime($date)) >= 6) {
                    $date = date('Y-m-d', strtotime($date . ' +1 day'));
                }

                $hour = rand(9, 15);
                $time = sprintf("%02d:00:00", $hour);

                $stmt = $conn->prepare("
                    INSERT INTO scheduled_appointments 
                    (job_application_id, schedule_date, schedule_time, schedule_location, interview_type, notes) 
                    VALUES (?, ?, ?, 'Online Interview', 'final', 'AI Auto-Scheduled Final Interview')
                ");
                $stmt->execute([$targetAppId, $date, $time]);

                // Update status ensuring it reflects correct stage
                $stmt = $conn->prepare("UPDATE job_applications SET status = 'scheduled_final' WHERE id = ?");
                $stmt->execute([$targetAppId]);

                file_put_contents('debug_auto_schedule.txt', "Schedule inserted for $date at $time. Status updated.\n", FILE_APPEND);

                // Notifications
                sendInterviewNotification(
                    $app['email'],
                    $app['firstname'] . ' ' . $app['lastname'],
                    $date,
                    $time,
                    'Online Interview (Final)',
                    'AI Auto-Scheduled Final Interview'
                );

                sendNotification(
                    $app['user_id'],
                    "Final Interview Scheduled",
                    "Your Final Interview is scheduled for " . date('M d, Y', strtotime($date)) . " at " . date('h:i A', strtotime($time)),
                    "dashboard.php"
                );

                $assignedCount++;
            } else {
                file_put_contents('debug_auto_schedule.txt', "Applicant NOT found for ID: $targetAppId\n", FILE_APPEND);
            }
        }
    }
    $onboardingCount = 0;
    $types = ['orientation', 'training'];
    foreach ($types as $type) {
        if ($targetType && $targetType !== $type)
            continue;

        // Query candidates who have signed their offer AND submitted their form
        $sql = "
            SELECT ja.id, ja.user_id, u.email, u.firstname, u.lastname, od.id as details_id
            FROM job_offers jo
            JOIN job_applications ja ON jo.job_application_id = ja.id
            JOIN users u ON ja.user_id = u.id
            JOIN onboarding_details od ON od.user_id = u.id
            WHERE jo.status = 'signed'
        ";
        $params = [];
        if ($targetAppId) {
            $sql .= " AND ja.id = :target_app_id ";
            $params[':target_app_id'] = $targetAppId;
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($candidates as $can) {
            $appId = $can['id'];

            // 1. Check if already scheduled for this type (using job_application_id directly)
            $stmt = $conn->prepare("SELECT id FROM onboarding_schedules WHERE job_application_id = ? AND type = ?");
            $stmt->execute([$appId, $type]);
            if ($stmt->fetch())
                continue;

            // 2. Find a slot
            $scheduleDate = ($type === 'orientation') ? date('Y-m-d', strtotime('+3 days')) : date('Y-m-d', strtotime('+7 days'));
            $scheduleTime = ($type === 'orientation') ? '09:00:00' : '13:00:00';
            $location = ($type === 'orientation') ? 'Conference Room A' : 'Training Room B';

            // Check for collision 
            $stmt = $conn->prepare("SELECT id FROM onboarding_schedules WHERE schedule_date = ? AND schedule_time = ? AND type = ?");
            $stmt->execute([$scheduleDate, $scheduleTime, $type]);
            if ($stmt->fetch()) {
                $scheduleTime = date('H:i:s', strtotime($scheduleTime . ' +1 hour'));
            }

            // Insert using job_application_id
            $stmt = $conn->prepare("
                INSERT INTO onboarding_schedules (job_application_id, type, orientation_type, schedule_date, schedule_time, location, notes)
                VALUES (?, ?, 'on-site', ?, ?, ?, ?)
            ");
            if ($stmt->execute([$appId, $type, $scheduleDate, $scheduleTime, $location, "Automated $type schedule"])) {
                $onboardingCount++;

                // NOTIFY APPLICANT
                require_once '../mail_helper.php';
                $name = $can['firstname'] . ' ' . $can['lastname'];
                sendOnboardingNotification($can['email'], $name, $type, $scheduleDate, $scheduleTime, $location);

                // Real-time Notification
                sendNotification(
                    $can['user_id'],
                    ucfirst($type) . " Scheduled",
                    "Your $type has been scheduled for " . date('M d, Y', strtotime($scheduleDate)) . " at " . date('h:i A', strtotime($scheduleTime)),
                    "onboarding.php"
                );
            }
        }
    }

    $conn->commit();

    $msg = "AI Scheduler Result: Assigned $assignedCount interviews, Scheduled $onboardingCount onboarding sessions.";
    echo json_encode(['success' => true, 'message' => $msg]);

} catch (Exception $e) {
    if ($conn->inTransaction())
        $conn->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>