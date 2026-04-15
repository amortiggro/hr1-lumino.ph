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

    <!-- Hiring Request Sent -->
    <?php if ($interview['hiring_request_sent'] ?? 0): ?>
    <li class="timeline-item">
        <span class="timeline-marker bg-primary"></span>
        <div class="timeline-content">
            <div class="timeline-header">Hiring Decision Sent to Admin</div>
            <div class="timeline-time"><?= date('M d, Y h:i A', strtotime($interview['created_at'])) ?></div>
            <p>HR submitted hiring decision request to admin.</p>
        </div>
    </li>
    <?php endif; ?>
</ul>
