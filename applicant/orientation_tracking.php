<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$pageTitle = "My Orientation & Training";
include 'header.php';

$userId = $_SESSION['user_id'];
$hasSchedule = false;
$itinerary = [];

try {
    $db = new Database();
    $conn = $db->open();

    // Get Application ID
    $stmt = $conn->prepare("SELECT id FROM job_applications WHERE user_id = ?");
    $stmt->execute([$userId]);
    $appId = $stmt->fetchColumn();

    if ($appId) {
        // Fetch Status
        $stmt = $conn->prepare("SELECT orientation_status, training_status FROM orientation_training WHERE user_id = ?");
        $stmt->execute([$userId]);
        $status = $stmt->fetch(PDO::FETCH_ASSOC);
        $orientationStatus = $status['orientation_status'] ?? 'pending';
        $trainingStatus = $status['training_status'] ?? 'pending';

        $stmt = $conn->prepare("
            SELECT * FROM onboarding_schedules 
            WHERE job_application_id = ? 
            ORDER BY schedule_date ASC, schedule_time ASC
        ");
        $stmt->execute([$appId]);
        $itinerary = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $hasSchedule = count($itinerary) > 0;
    }
} catch (Exception $e) {
    // Handle error
    echo "<!-- Error: " . $e->getMessage() . " -->";
}
?>

<body class="vertical light">
    <div class="wrapper">
        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <div class="row align-items-center mb-4">
                            <div class="col">
                                <h1 class="h3 mb-1 fw-bold">Orientation & Training</h1>
                                <p class="text-muted mb-0">Follow your itinerary to complete your onboarding journey.
                                </p>
                            </div>
                        </div>

                        <?php if (!$hasSchedule): ?>
                            <div class="alert alert-info shadow">
                                <i class="fe fe-info mr-2"></i> Your schedule has not been generated yet. Please wait for HR
                                to finalize your itinerary.
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <!-- Week 1 -->
                                <div class="col-md-6">
                                    <div class="card glass-card mb-4 border-0">
                                        <div
                                            class="card-header border-0 bg-transparent pt-4 px-4 d-flex justify-content-between align-items-center">
                                            <strong class="h5 mb-0 text-primary">Week 1: Orientation</strong>
                                            <?php if ($orientationStatus === 'completed'): ?>
                                                <span class="badge badge-success px-3 py-2">COMPLETED</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-body px-4">
                                            <div class="timeline-v2">
                                                <?php foreach ($itinerary as $item): ?>
                                                    <?php if ($item['type'] === 'orientation'): ?>
                                                        <div class="pb-4 d-flex">
                                                            <div class="mr-3 text-center" style="width: 32px;">
                                                                <div class="circle circle-sm bg-primary text-white shadow-sm"><i
                                                                        class="fe fe-check fe-12"></i></div>
                                                                <div class="h-100 border-left mx-auto my-2 opacity-25"
                                                                    style="width: 2px;"></div>
                                                            </div>
                                                            <div class="flex-grow-1">
                                                                <div class="mb-1">
                                                                    <strong class="text-dark">
                                                                        <?= date('l, M d', strtotime($item['schedule_date'])) ?>
                                                                    </strong>
                                                                    <span class="text-muted small ml-1">@
                                                                        <?= date('h:i A', strtotime($item['schedule_time'])) ?></span>
                                                                </div>
                                                                <p class="small text-muted mb-2">
                                                                    <?= htmlspecialchars($item['notes']) ?></p>
                                                                <span class="badge badge-light px-2 py-1"><i
                                                                        class="fe fe-map-pin mr-1"></i><?= htmlspecialchars($item['location']) ?></span>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Week 2 -->
                                <div class="col-md-6">
                                    <div class="card glass-card mb-4 border-0">
                                        <div
                                            class="card-header border-0 bg-transparent pt-4 px-4 d-flex justify-content-between align-items-center">
                                            <strong class="h5 mb-0 text-success">Week 2: Training</strong>
                                            <?php if ($trainingStatus === 'completed'): ?>
                                                <span class="badge badge-success px-3 py-2">COMPLETED</span>
                                            <?php elseif ($orientationStatus !== 'completed'): ?>
                                                <span class="badge badge-secondary px-3 py-2"><i class="fe fe-lock mr-1"></i>
                                                    LOCKED</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-body px-4">
                                            <?php if ($orientationStatus !== 'completed'): ?>
                                                <div class="text-center py-5 text-muted opacity-50">
                                                    <i class="fe fe-lock fe-32 mb-3 d-block"></i>
                                                    <p class="mb-0">Complete Week 1 Orientation<br>to unlock your Training
                                                        schedule.</p>
                                                </div>
                                            <?php else: ?>
                                                <div class="timeline-v2">
                                                    <?php foreach ($itinerary as $item): ?>
                                                        <?php if ($item['type'] === 'training'): ?>
                                                            <div class="pb-4 d-flex">
                                                                <div class="mr-3 text-center" style="width: 32px;">
                                                                    <div class="circle circle-sm bg-success text-white shadow-sm"><i
                                                                            class="fe fe-book-open fe-12"></i></div>
                                                                    <div class="h-100 border-left mx-auto my-2 opacity-25"
                                                                        style="width: 2px;"></div>
                                                                </div>
                                                                <div class="flex-grow-1">
                                                                    <div class="mb-1">
                                                                        <strong class="text-dark">
                                                                            <?= date('l, M d', strtotime($item['schedule_date'])) ?>
                                                                        </strong>
                                                                        <span class="text-muted small ml-1">@
                                                                            <?= date('h:i A', strtotime($item['schedule_time'])) ?></span>
                                                                    </div>
                                                                    <p class="small text-muted mb-2">
                                                                        <?= htmlspecialchars($item['notes']) ?></p>
                                                                    <span class="badge badge-light px-2 py-1"><i
                                                                            class="fe fe-map-pin mr-1"></i><?= htmlspecialchars($item['location']) ?></span>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>