<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr', 'admin']);

$appId = $_GET['app_id'] ?? 0;

try {
    $db = new Database();
    $conn = $db->open();

    $stmt = $conn->prepare("
        SELECT os.*, ot.orientation_status, ot.training_status 
        FROM onboarding_schedules os
        JOIN job_applications ja ON os.job_application_id = ja.id
        LEFT JOIN orientation_training ot ON ja.user_id = ot.user_id
        WHERE os.job_application_id = ? 
        ORDER BY os.schedule_date ASC, os.schedule_time ASC
    ");
    $stmt->execute([$appId]);
    $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$schedule) {
        echo '<div class="alert alert-warning">No schedule found.</div>';
        exit;
    }

    $orientationStatus = $schedule[0]['orientation_status'] ?? 'pending';
    $trainingStatus = $schedule[0]['training_status'] ?? 'pending';

} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error loading schedule: ' . $e->getMessage() . '</div>';
    exit;
}
?>

<div class="row">
    <!-- Week 1: Orientation -->
    <div class="col-md-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="text-primary mb-0">Week 1: Orientation</h6>
            <?php if ($orientationStatus !== 'completed'): ?>
                <button class="btn btn-sm btn-outline-primary mark-complete-btn" data-type="orientation"
                    data-id="<?= $appId ?>">
                    <i class="fe fe-check-circle"></i> Mark Complete
                </button>
            <?php else: ?>
                <span class="badge badge-success">Completed</span>
            <?php endif; ?>
        </div>
        <div class="timeline">
            <?php foreach ($schedule as $item): ?>
                <?php if ($item['type'] === 'orientation'): ?>
                    <div class="pb-3 timeline-item item-primary">
                        <div class="pl-5">
                            <div class="mb-1">
                                <strong>
                                    <?= date('l, M d', strtotime($item['schedule_date'])) ?>
                                </strong>
                            </div>
                            <p class="small text-muted mb-0">
                                <?= htmlspecialchars($item['notes']) ?>
                            </p>
                            <span class="badge badge-light">
                                <?= htmlspecialchars($item['location']) ?>
                            </span>
                            <!-- Optional: Add Checkbox for HR to mark complete? -->
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Week 2: Training -->
    <div class="col-md-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="text-success mb-0">Week 2: Training</h6>
            <?php if ($orientationStatus === 'completed' && $trainingStatus !== 'completed'): ?>
                <button class="btn btn-sm btn-outline-success mark-complete-btn" data-type="training"
                    data-id="<?= $appId ?>">
                    <i class="fe fe-check-circle"></i> Mark Complete
                </button>
            <?php elseif ($trainingStatus === 'completed'): ?>
                <span class="badge badge-success">Completed</span>
            <?php elseif ($orientationStatus !== 'completed'): ?>
                <span class="badge badge-secondary" title="Locked until Orientation is complete">Locked</span>
            <?php endif; ?>
        </div>
        <div class="timeline">
            <?php foreach ($schedule as $item): ?>
                <?php if ($item['type'] === 'training'): ?>
                    <div class="pb-3 timeline-item item-success">
                        <div class="pl-5">
                            <div class="mb-1">
                                <strong>
                                    <?= date('l, M d', strtotime($item['schedule_date'])) ?>
                                </strong>
                            </div>
                            <p class="small text-muted mb-0">
                                <?= htmlspecialchars($item['notes']) ?>
                            </p>
                            <span class="badge badge-light">
                                <?= htmlspecialchars($item['location']) ?>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>