<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']); // Applicant role

$conn = $pdo->open();

// Get applicant's user ID
$user_id = $_SESSION['user_id'] ?? 0;

// Fetch all applications for this user
$stmt = $conn->prepare("
    SELECT 
        ja.id AS app_id, 
        ja.applied_at,
        j.title AS job_title, 
        ja.status AS application_status, 
        sa.interview_result, 
        sa.schedule_date, 
        sa.schedule_time, 
        sa.schedule_location, 
        sa.hiring_request_sent, 
        sa.created_at AS interview_created,
        hr.status AS hiring_decision,
        jo.status AS offer_status,
        jo.signed_at AS contract_signed_at,
        od.verification_status AS onboarding_status,
        od.verified_at AS onboarding_verified_at,
        os_o.schedule_date AS orientation_date,
        os_o.schedule_time AS orientation_time,
        os_o.location AS orientation_loc,
        os_o.admin_approved AS orientation_approved,
        os_t.schedule_date AS training_date,
        os_t.schedule_time AS training_time,
        os_t.location AS training_loc,
        os_t.admin_approved AS training_approved
    FROM job_applications ja
    JOIN jobs j ON j.id = ja.job_id
    LEFT JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
    LEFT JOIN hiring_requests hr ON hr.scheduled_appointment_id = sa.id
    LEFT JOIN job_offers jo ON jo.job_application_id = ja.id
    LEFT JOIN onboarding_details od ON od.user_id = ja.user_id
    LEFT JOIN onboarding_schedules os_o ON os_o.scheduled_appointment_id = sa.id AND os_o.type = 'orientation'
    LEFT JOIN onboarding_schedules os_t ON os_t.scheduled_appointment_id = sa.id AND os_t.type = 'training'
    WHERE ja.user_id = ?
    ORDER BY ja.applied_at DESC
");
$stmt->execute([$user_id]);
$apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php'; ?>
        <?php include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">

                <div class="row align-items-center mb-4">
                    <div class="col">
                        <h1 class="h3 mb-1 fw-bold">My Applications</h1>
                        <p class="text-muted mb-0">Track the progress of your professional journey.</p>
                    </div>
                </div>

                <?php foreach ($apps as $app): ?>
                    <div class="col-12 mb-5">
                        <div class="card glass-card border-0 overflow-hidden shadow-lg" style="border-radius: 20px;">
                            <div
                                class="card-header border-0 bg-white py-4 px-4 d-flex justify-content-between align-items-center">
                                <div>
                                    <h4 class="mb-0 fw-700 text-primary"><?= htmlspecialchars($app['job_title']) ?></h4>
                                    <p class="text-muted small mb-0">Applied on
                                        <?= date('M d, Y', strtotime($app['applied_at'])) ?>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span
                                        class="badge badge-pill badge-primary px-3 py-2"><?= ucfirst($app['application_status']) ?></span>
                                </div>
                            </div>
                            <div class="card-body px-4 py-4">
                                <div class="modern-timeline">

                                    <!-- 1. Application -->
                                    <div class="timeline-step completed">
                                        <div class="step-icon bg-primary text-white">
                                            <i class="fe fe-file-text"></i>
                                        </div>
                                        <div class="step-content">
                                            <h6 class="step-title">Application Submitted</h6>
                                            <p class="step-desc text-muted">
                                                <?= date('M d, Y h:i A', strtotime($app['applied_at'])) ?>
                                            </p>
                                        </div>
                                    </div>

                                    <!-- 2. Interview -->
                                    <?php
                                    $stepClass = $app['schedule_date'] ? 'completed' : 'pending';
                                    if ($app['interview_result'] === 'failed')
                                        $stepClass = 'rejected';
                                    ?>
                                    <div class="timeline-step <?= $stepClass ?>">
                                        <div class="step-icon">
                                            <i class="fe fe-users"></i>
                                        </div>
                                        <div class="step-content">
                                            <h6 class="step-title">Interview Phase</h6>
                                            <?php if ($app['schedule_date']): ?>
                                                <p class="step-desc text-muted">
                                                    Scheduled for <?= date('M d, Y', strtotime($app['schedule_date'])) ?> at
                                                    <?= date('h:i A', strtotime($app['schedule_time'])) ?>
                                                    <br><span
                                                        class="badge badge-light"><?= htmlspecialchars($app['schedule_location']) ?></span>
                                                </p>
                                                <?php if ($app['interview_result']): ?>
                                                    <div class="mt-2">
                                                        <span
                                                            class="badge badge-<?= $app['interview_result'] === 'passed' ? 'success' : 'danger' ?> px-2 py-1">
                                                            Result: <?= ucfirst($app['interview_result']) ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <p class="step-desc text-muted">Awaiting scheduling by HR.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- 3. Offer & Decision -->
                                    <?php
                                    $stepClass = 'pending';
                                    if ($app['hiring_request_sent'])
                                        $stepClass = 'active';
                                    if ($app['hiring_decision'] === 'approved')
                                        $stepClass = 'completed';
                                    if ($app['hiring_decision'] === 'rejected')
                                        $stepClass = 'rejected';
                                    ?>
                                    <div class="timeline-step <?= $stepClass ?>">
                                        <div class="step-icon">
                                            <i class="fe fe-award"></i>
                                        </div>
                                        <div class="step-content">
                                            <h6 class="step-title">Hiring Decision</h6>
                                            <?php if ($app['hiring_decision']): ?>
                                                <p class="step-desc text-muted">A decision has been made on your application.
                                                </p>
                                                <span
                                                    class="badge badge-<?= $app['hiring_decision'] === 'approved' ? 'success' : 'danger' ?>">
                                                    <?= ucfirst($app['hiring_decision']) ?>
                                                </span>
                                            <?php elseif ($app['hiring_request_sent']): ?>
                                                <p class="step-desc text-muted">Your evaluation is being reviewed by the
                                                    management.</p>
                                                <span class="badge badge-info">Under Review</span>
                                            <?php else: ?>
                                                <p class="step-desc text-muted">Waiting for post-interview review.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- 4. Contract Signing -->
                                    <?php
                                    $stepClass = 'pending';
                                    if ($app['hiring_decision'] === 'approved')
                                        $stepClass = 'active';
                                    if ($app['offer_status'] === 'signed')
                                        $stepClass = 'completed';
                                    ?>
                                    <div class="timeline-step <?= $stepClass ?>">
                                        <div class="step-icon">
                                            <i class="fe fe-edit-3"></i>
                                        </div>
                                        <div class="step-content">
                                            <h6 class="step-title">Contract Signing</h6>
                                            <?php if ($app['offer_status'] === 'signed'): ?>
                                                <p class="step-desc text-muted">Contract signed on
                                                    <?= date('M d, Y', strtotime($app['contract_signed_at'])) ?>
                                                </p>
                                                <span class="badge badge-success">Signed</span>
                                            <?php elseif ($app['hiring_decision'] === 'approved'): ?>
                                                <p class="step-desc text-muted">Your offer is ready! Please review and sign your
                                                    contract.</p>
                                                <a href="job_offers.php" class="btn btn-sm btn-outline-primary mt-2">View
                                                    Offer</a>
                                            <?php else: ?>
                                                <p class="step-desc text-muted">Pending hiring approval.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- 5. Onboarding Verification -->
                                    <?php
                                    $stepClass = 'pending';
                                    if ($app['offer_status'] === 'signed')
                                        $stepClass = 'active';
                                    if ($app['onboarding_status'] === 'verified')
                                        $stepClass = 'completed';
                                    if ($app['onboarding_status'] === 'rejected')
                                        $stepClass = 'rejected';
                                    ?>
                                    <div class="timeline-step <?= $stepClass ?>">
                                        <div class="step-icon">
                                            <i class="fe fe-check-square"></i>
                                        </div>
                                        <div class="step-content">
                                            <h6 class="step-title">Onboarding Verification</h6>
                                            <?php if ($app['onboarding_status'] === 'verified'): ?>
                                                <p class="step-desc text-muted">All documents verified on
                                                    <?= date('M d, Y', strtotime($app['onboarding_verified_at'])) ?>
                                                </p>
                                                <span class="badge badge-success">Verified</span>
                                            <?php elseif ($app['offer_status'] === 'signed'): ?>
                                                <p class="step-desc text-muted">Please complete your onboarding requirements.
                                                </p>
                                                <a href="onboarding.php" class="btn btn-sm btn-outline-primary mt-2">Complete
                                                    Onboarding</a>
                                                <?php if ($app['onboarding_status']): ?>
                                                    <span
                                                        class="badge badge-info ml-1"><?= ucfirst($app['onboarding_status']) ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <p class="step-desc text-muted">Unlocks after contract signing.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- 6. Orientation & Training -->
                                    <?php
                                    $stepClass = 'pending';
                                    if ($app['onboarding_status'] === 'verified')
                                        $stepClass = 'active';
                                    if ($app['orientation_approved'] && $app['training_approved'])
                                        $stepClass = 'completed';
                                    ?>
                                    <div class="timeline-step <?= $stepClass ?>">
                                        <div class="step-icon">
                                            <i class="fe fe-calendar"></i>
                                        </div>
                                        <div class="step-content">
                                            <h6 class="step-title">Orientation & Training</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <p class="small mb-1 font-weight-bold">Orientation</p>
                                                    <?php if ($app['orientation_date']): ?>
                                                        <p class="step-desc text-muted small mb-0">
                                                            <?= date('M d, Y', strtotime($app['orientation_date'])) ?> @
                                                            <?= date('h:i A', strtotime($app['orientation_time'])) ?>
                                                            <br><?= htmlspecialchars($app['orientation_loc']) ?>
                                                        </p>
                                                        <span
                                                            class="badge badge-<?= $app['orientation_approved'] ? 'success' : 'warning' ?> ultra-small">
                                                            <?= $app['orientation_approved'] ? 'Approved' : 'Pending' ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <p class="text-muted small italic">Not scheduled yet</p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-6 border-left">
                                                    <p class="small mb-1 font-weight-bold">Training</p>
                                                    <?php if ($app['training_date']): ?>
                                                        <p class="step-desc text-muted small mb-0">
                                                            <?= date('M d, Y', strtotime($app['training_date'])) ?> @
                                                            <?= date('h:i A', strtotime($app['training_time'])) ?>
                                                            <br><?= htmlspecialchars($app['training_loc']) ?>
                                                        </p>
                                                        <span
                                                            class="badge badge-<?= $app['training_approved'] ? 'success' : 'warning' ?> ultra-small">
                                                            <?= $app['training_approved'] ? 'Approved' : 'Pending' ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <p class="text-muted small italic">Not scheduled yet</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </main>
    </div>

    <style>
        .modern-timeline {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            position: relative;
        }

        .modern-timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 10px;
            bottom: 10px;
            width: 2px;
            background: #e9ecef;
            z-index: 1;
        }

        .timeline-step {
            display: flex;
            gap: 1.5rem;
            position: relative;
            z-index: 2;
        }

        .step-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #fff;
            border: 2px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            flex-shrink: 0;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .step-icon i {
            font-size: 1.1rem;
        }

        .step-content {
            flex-grow: 1;
            padding-bottom: 0.5rem;
        }

        .step-title {
            font-weight: 700;
            margin-bottom: 2px;
            color: #495057;
            transition: all 0.3s ease;
        }

        .step-desc {
            font-size: 0.88rem;
            margin-bottom: 0;
            line-height: 1.4;
        }

        /* States */
        .timeline-step.completed .step-icon {
            background: #3ad29f;
            border-color: #3ad29f;
            color: #fff;
        }

        .timeline-step.completed .step-title {
            color: #2b3a4a;
        }

        .timeline-step.active .step-icon {
            background: #1b68ff;
            border-color: #1b68ff;
            color: #fff;
            animation: pulse-simple 2.5s infinite;
        }

        .timeline-step.active .step-title {
            color: #1b68ff;
        }

        .timeline-step.rejected .step-icon {
            background: #f83a3a;
            border-color: #f83a3a;
            color: #fff;
        }

        .timeline-step.rejected .step-title {
            color: #f83a3a;
        }

        .ultra-small {
            font-size: 0.65rem;
            padding: 0.2rem 0.5rem;
        }

        @keyframes pulse-simple {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
                box-shadow: 0 0 10px rgba(27, 104, 255, 0.4);
            }

            100% {
                transform: scale(1);
            }
        }

        .fw-700 {
            font-weight: 700;
        }

        .italic {
            font-style: italic;
        }
    </style>

    <?php include 'footer.php'; ?>