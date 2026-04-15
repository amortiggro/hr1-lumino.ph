<?php
require_once '../config.php';
$conn = $pdo->open();

$app_id = $_GET['application_id'] ?? 0;

/* Application info */
$appStmt = $conn->prepare("
    SELECT ja.id, ja.applied_at, u.firstname, u.lastname, j.title AS job_title
    FROM job_applications ja
    JOIN users u ON ja.user_id = u.id
    JOIN jobs j ON ja.job_id = j.id
    WHERE ja.id = ?
");
$appStmt->execute([$app_id]);
$app = $appStmt->fetch(PDO::FETCH_ASSOC);

/* Screening */
$screenStmt = $conn->prepare("SELECT MIN(created_at) AS screened_at FROM screening_results WHERE job_application_id = ?");
$screenStmt->execute([$app_id]);
$screen = $screenStmt->fetch();

/* Interview */
$interviewStmt = $conn->prepare("SELECT * FROM scheduled_appointments WHERE job_application_id = ?");
$interviewStmt->execute([$app_id]);
$interview = $interviewStmt->fetch();

/* Evaluation */
$evalStmt = $conn->prepare("SELECT MIN(created_at) AS evaluated_at FROM interview_evaluations WHERE scheduled_appointment_id = ?");
$evalStmt->execute([$interview['id'] ?? 0]);
$evaluation = $evalStmt->fetch();

/* Hiring Decision & Onboarding */
$hiringStmt = $conn->prepare("
    SELECT hr.status AS decision, 
           os_o.schedule_date AS o_date, os_o.schedule_time AS o_time, os_o.location AS o_loc, os_o.admin_approved AS o_approved,
           os_t.schedule_date AS t_date, os_t.schedule_time AS t_time, os_t.location AS t_loc, os_t.admin_approved AS t_approved
    FROM scheduled_appointments sa
    LEFT JOIN hiring_requests hr ON hr.scheduled_appointment_id = sa.id
    LEFT JOIN onboarding_schedules os_o ON os_o.scheduled_appointment_id = sa.id AND os_o.type = 'orientation'
    LEFT JOIN onboarding_schedules os_t ON os_t.scheduled_appointment_id = sa.id AND os_t.type = 'training'
    WHERE sa.job_application_id = ?
");
$hiringStmt->execute([$app_id]);
$hiring = $hiringStmt->fetch();
?>

<style>
/* Professional Timeline */
.timeline {
    position: relative;
    margin: 20px 0;
    padding-left: 40px;
}

.timeline::before {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    left: 20px;
    width: 2px;
    background: #dee2e6;
}

.timeline-item {
    position: relative;
    margin-bottom: 30px;
}

.timeline-item .timeline-marker {
    position: absolute;
    left: 12px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #007bff;
    top: 0;
    border: 2px solid #fff;
}

.timeline-item .timeline-content {
    background: #f8f9fa;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.1);
}

.timeline-item .timeline-header {
    font-weight: 600;
    margin-bottom: 5px;
}

.timeline-item .timeline-time {
    font-size: 0.85rem;
    color: #6c757d;
    margin-bottom: 10px;
}

.badge-status {
    font-size: 0.8rem;
}
</style>

<ul class="timeline">
    <!-- Application Submitted -->
    <li class="timeline-item">
        <span class="timeline-marker bg-primary"></span>
        <div class="timeline-content">
            <div class="timeline-header">Application Submitted</div>
            <div class="timeline-time"><?= date('M d, Y h:i A', strtotime($app['applied_at'])) ?></div>
            <p>Applicant submitted the job application.</p>
        </div>
    </li>

    <!-- Screening Completed -->
    <?php if ($screen['screened_at']): ?>
    <li class="timeline-item">
        <span class="timeline-marker bg-info"></span>
        <div class="timeline-content">
            <div class="timeline-header">Screening Completed</div>
            <div class="timeline-time"><?= date('M d, Y h:i A', strtotime($screen['screened_at'])) ?></div>
            <p>Screening rating: <?= $screen['screened_at'] ? 'Completed' : 'Pending' ?></p>
        </div>
    </li>
    <?php endif; ?>

    <!-- Interview Scheduled -->
    <?php if ($interview): ?>
    <li class="timeline-item">
        <span class="timeline-marker bg-warning"></span>
        <div class="timeline-content">
            <div class="timeline-header">Interview Scheduled</div>
            <div class="timeline-time"><?= date('M d, Y', strtotime($interview['schedule_date'])) ?> @ <?= date('h:i A', strtotime($interview['schedule_time'])) ?></div>
            <p>Location: <?= htmlspecialchars($interview['schedule_location']) ?></p>
        </div>
    </li>

    <!-- Interview Result -->
    <li class="timeline-item">
        <?php
        $color = $interview['interview_result'] === 'passed' ? 'success' : ($interview['interview_result'] === 'failed' ? 'danger' : 'secondary');
        ?>
        <span class="timeline-marker bg-<?= $color ?>"></span>
        <div class="timeline-content">
            <div class="timeline-header">Interview Result</div>
            <div class="timeline-time"><?= date('M d, Y h:i A', strtotime($interview['created_at'])) ?></div>
            <span class="badge badge-<?= $color ?> badge-status"><?= ucfirst($interview['interview_result'] ?? 'Pending') ?></span>
        </div>
    </li>
    <?php endif; ?>

    <!-- Interview Evaluated -->
    <?php if ($evaluation['evaluated_at']): ?>
    <li class="timeline-item">
        <span class="timeline-marker bg-info"></span>
        <div class="timeline-content">
            <div class="timeline-header">Interview Evaluated</div>
            <div class="timeline-time"><?= date('M d, Y h:i A', strtotime($evaluation['evaluated_at'])) ?></div>
            <p>Interview evaluation completed.</p>
        </div>
    </li>
    <?php endif; ?>

    <!-- Hiring Decision -->
    <?php if ($interview['hiring_request_sent'] ?? 0): 
        $h_status = $hiring['decision'] ?? 'Pending Review';
        $h_color = ($hiring['decision'] === 'approved') ? 'success' : (($hiring['decision'] === 'rejected') ? 'danger' : 'info');
    ?>
    <li class="timeline-item">
        <span class="timeline-marker bg-<?= $h_color ?>"></span>
        <div class="timeline-content">
            <div class="timeline-header">Hiring Decision</div>
            <div class="timeline-time"><?= $hiring['decision'] ? 'Decision Processed' : 'Sent to Admin' ?></div>
            <p>Status: <span class="badge badge-<?= $h_color ?>"><?= ucfirst($h_status) ?></span></p>
        </div>
    </li>
    <?php endif; ?>

    <!-- Orientation -->
    <?php if (($hiring['o_date'] ?? null) && ($hiring['o_approved'] ?? 0)): ?>
    <li class="timeline-item">
        <span class="timeline-marker bg-info"></span>
        <div class="timeline-content">
            <div class="timeline-header">Orientation Scheduled</div>
            <div class="timeline-time"><?= date('M d, Y', strtotime($hiring['o_date'])) ?> @ <?= date('h:i A', strtotime($hiring['o_time'])) ?></div>
            <p>Location: <?= htmlspecialchars($hiring['o_loc']) ?></p>
        </div>
    </li>
    <?php endif; ?>

    <!-- Training -->
    <?php if (($hiring['t_date'] ?? null) && ($hiring['t_approved'] ?? 0)): ?>
    <li class="timeline-item">
        <span class="timeline-marker bg-secondary"></span>
        <div class="timeline-content">
            <div class="timeline-header">Training Scheduled</div>
            <div class="timeline-time"><?= date('M d, Y', strtotime($hiring['t_date'])) ?> @ <?= date('h:i A', strtotime($hiring['t_time'])) ?></div>
            <p>Location: <?= htmlspecialchars($hiring['t_loc']) ?></p>
        </div>
    </li>
    <?php endif; ?>
</ul>

