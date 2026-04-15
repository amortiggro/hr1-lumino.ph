<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

include 'header.php';

$hrId = $_SESSION['user_id'];

// Filters
$nameFilter = $_GET['name'] ?? '';
$dateFilter = $_GET['date'] ?? '';
$timeFilter = $_GET['time'] ?? '';

// Build query
$sql = "
        SELECT 
            sa.id,
            sa.schedule_date,
            sa.schedule_time,
            sa.schedule_location,
            sa.interview_type,
            sa.notes,
            sa.interview_result,
            sa.evaluation_file,
            u.firstname,
            u.lastname,
            ja.id as app_id,
            ja.resume,
            ja.status,
            j.title AS job_title
        FROM scheduled_appointments sa
        INNER JOIN job_applications ja 
            ON sa.job_application_id = ja.id
        LEFT JOIN jobs j 
            ON ja.job_id = j.id
        INNER JOIN users u 
            ON ja.user_id = u.id
        WHERE ja.assigned_hr = :hr
    ";

$params = [':hr' => $hrId];

if (!empty($nameFilter)) {
    $sql .= " AND CONCAT(u.firstname, ' ', u.lastname) LIKE :name ";
    $params[':name'] = "%$nameFilter%";
}

if (!empty($dateFilter)) {
    $sql .= " AND sa.schedule_date = :date ";
    $params[':date'] = $dateFilter;
}

$sql .= " ORDER BY sa.schedule_date ASC, sa.schedule_time ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$allSchedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Split into Tabs
$initialInterviews = [];
$finalInterviews = [];
$hiringHistory = [];

$hiringHistoryMap = [];

foreach ($allSchedules as $row) {
    if (!empty($row['interview_result'])) {
        $appId = $row['app_id'];
        // Deduplicate: If we already have a record for this application, 
        // replace it ONLY if the new one is 'final' (to favor showing the latest stage)
        if (!isset($hiringHistoryMap[$appId]) || $row['interview_type'] === 'final') {
            $hiringHistoryMap[$appId] = $row;
        }
    } else {
        // Pending
        if ($row['interview_type'] === 'final') {
            $finalInterviews[] = $row;
        } else {
            // Default to Initial if null or 'initial'
            $initialInterviews[] = $row;
        }
    }
}
$hiringHistory = array_values($hiringHistoryMap);
?>

<body class="vertical light">
    <div class="wrapper">
        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">

                <!-- Page Title -->
                <div class="row justify-content-between align-items-center mb-3">
                    <div class="col-12">
                        <h1 class="page-title">Interview Management</h1>
                    </div>
                </div>

                <!-- Card -->
                <div class="card shadow">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" id="interviewTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="initial-tab" data-toggle="tab" href="#initial"
                                    role="tab">Initial Interviews</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="final-tab" data-toggle="tab" href="#final" role="tab">Final
                                    Interviews</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="history-tab" data-toggle="tab" href="#history" role="tab">Hiring
                                    History</a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">

                        <!-- Filters -->
                        <form method="GET" class="mb-4">
                            <div class="form-row">
                                <div class="col-md-4">
                                    <input type="text" name="name" value="<?= htmlspecialchars($nameFilter) ?>"
                                        class="form-control" placeholder="Search applicant name">
                                </div>
                                <div class="col-md-3">
                                    <input type="date" name="date" value="<?= htmlspecialchars($dateFilter) ?>"
                                        class="form-control">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-block">Filter</button>
                                </div>
                            </div>
                        </form>

                        <div class="tab-content">
                            <!-- Initial Interviews Tab -->
                            <div class="tab-pane fade show active" id="initial" role="tabpanel">
                                <?php renderTable($initialInterviews, 'initial'); ?>
                            </div>

                            <!-- Final Interviews Tab -->
                            <div class="tab-pane fade" id="final" role="tabpanel">
                                <?php renderTable($finalInterviews, 'final'); ?>
                            </div>

                            <!-- Hiring History Tab -->
                            <div class="tab-pane fade" id="history" role="tabpanel">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Applicant Name</th>
                                                <th>Interview Details</th>
                                                <th>Stage</th>
                                                <th>Result</th>
                                                <th>Evaluation</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (count($hiringHistory) > 0): ?>
                                                <?php foreach ($hiringHistory as $index => $row): ?>
                                                    <tr>
                                                        <td><?= $index + 1 ?></td>
                                                        <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>
                                                        </td>
                                                        <td>
                                                            <div class="small">
                                                                <strong>Date:</strong>
                                                                <?= date('M d, Y', strtotime($row['schedule_date'])) ?><br>
                                                                <strong>Time:</strong>
                                                                <?= date('h:i A', strtotime($row['schedule_time'])) ?><br>
                                                                <strong>Loc:</strong>
                                                                <?= htmlspecialchars($row['schedule_location']) ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="badge badge-info"><?= ucfirst($row['interview_type'] ?? 'Initial') ?></span>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $res = $row['interview_result'] ?: $row['status'];
                                                            if (empty($res))
                                                                $res = 'PENDING';

                                                            $badgeClass = 'badge-secondary';
                                                            if (stripos($res, 'hired') !== false || stripos($res, 'passed') !== false || stripos($res, 'approved') !== false) {
                                                                $badgeClass = 'badge-success';
                                                            } elseif (stripos($res, 'rejected') !== false || stripos($res, 'failed') !== false) {
                                                                $badgeClass = 'badge-danger';
                                                            }

                                                            // NEW: If this is the Final stage, try to show Initial result too
                                                            if ($row['interview_type'] === 'final') {
                                                                // Simple approach: find the initial appointment for this app_id
                                                                $initSql = "SELECT interview_result FROM scheduled_appointments WHERE job_application_id = ? AND interview_type = 'initial' LIMIT 1";
                                                                $initStmt = $conn->prepare($initSql);
                                                                $initStmt->execute([$row['app_id']]);
                                                                $initRes = $initStmt->fetchColumn();

                                                                if ($initRes) {
                                                                    echo '<div class="mb-1"><small class="text-muted">Initial:</small> <span class="badge badge-success">' . strtoupper($initRes) . '</span></div>';
                                                                }
                                                                echo '<div><small class="text-muted">Final:</small> <span class="badge ' . $badgeClass . '">' . strtoupper($res) . '</span></div>';
                                                            } else {
                                                                echo '<span class="badge ' . $badgeClass . '">' . strtoupper($res) . '</span>';
                                                            }
                                                            ?>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-sm btn-secondary view-evaluation"
                                                                data-id="<?= $row['id'] ?>"
                                                                data-file="<?= $row['evaluation_file'] ?>">
                                                                View Eval
                                                            </button>
                                                        </td>
                                                        <td>
                                                            <?php if (($row['interview_result'] == 'passed' || $row['interview_result'] == 'passed_initial') && ($row['interview_type'] == 'initial' || is_null($row['interview_type']))): ?>
                                                                <!-- If passed initial, allow scheduling final -->
                                                                <!-- But check if already scheduled final? We need to query that, but for now simple button -->
                                                                <button class="btn btn-sm btn-warning schedule-final-btn"
                                                                    data-appid="<?= $row['app_id'] ?>"
                                                                    data-name="<?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>"
                                                                    title="Schedule Final Interview">
                                                                    <span class="fe fe-calendar"></span> Final
                                                                </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted">No history found.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div> <!-- End Tab Content -->

                    </div>
                </div>

            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>


    <!-- We need a custom scheduler or hack the existing one to support interview_type='final' -->
    <!-- For simplicity, I'll add a hidden input to the standard modal if possible, or create a specific modal -->

    <!-- SCHEDULE FINAL MODAL -->
    <div class="modal fade" id="scheduleFinalModal" tabindex="-1" role="dialog"
        aria-labelledby="scheduleFinalModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scheduleFinalModalLabel">Schedule Final Interview</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary ml-3" id="aiScheduleFinalBtn">
                        <span class="fe fe-cpu mr-1"></span> AI Auto-Schedule
                    </button>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="finalScheduleForm">
                    <div class="modal-body">
                        <input type="hidden" name="job_application_id" id="finalAppId">
                        <input type="hidden" name="interview_type" value="final">

                        <div class="form-group">
                            <label>Applicant</label>
                            <input type="text" class="form-control" id="finalAppName" readonly>
                        </div>

                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="schedule_date" class="form-control" required
                                min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-group">
                            <label>Time</label>
                            <input type="time" name="schedule_time" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Location / Link</label>
                            <input type="text" name="schedule_location" class="form-control"
                                placeholder="e.g. Google Meet Link" required>
                        </div>

                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Schedule Final Interview</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Evaluation Modal -->
    <div class="modal fade" id="evaluationModal" tabindex="-1">
        <div class="modal-dialog modal-lg" style="max-width: 900px;">
            <div class="modal-content">

                <form id="evaluationForm" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Candidate Evaluation Form (<span id="evalStageTitle">Initial</span>)
                        </h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>

                    <div class="modal-body p-4">
                        <input type="hidden" name="scheduled_appointment_id" id="evalScheduleId">
                        <input type="hidden" name="interview_type" id="evalInterviewType">
                        <!-- Temp storage for auto-scheduling -->
                        <input type="hidden" id="evalAppId">
                        <input type="hidden" id="evalAppName">

                        <!-- INFO HEADER -->
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered">
                                <tr>
                                    <td class="bg-light font-weight-bold">Candidate Name</td>
                                    <td><span id="evalApplicantName"></span></td>
                                    <td class="bg-light font-weight-bold">Position</td>
                                    <td><span id="evalPosition"></span></td>
                                </tr>
                                <tr>
                                    <td class="bg-light font-weight-bold">Interviewer</td>
                                    <td><?= $_SESSION['firstname'] . ' ' . $_SESSION['lastname'] ?></td>
                                    <td class="bg-light font-weight-bold">Date</td>
                                    <td><?= date('Y-m-d') ?></td>
                                </tr>
                            </table>
                        </div>

                        <!-- MODE SELECTION -->
                        <div class="form-group text-center mb-4">
                            <label class="h6 mb-3" id="evalMethodTitle">Select Evaluation Method:</label><br>
                            <div class="btn-group btn-group-toggle" data-toggle="buttons" id="evalModeGroup">
                                <label class="btn btn-outline-primary active" id="modeLabelDigital">
                                    <input type="radio" name="eval_mode" id="modeDigital" value="digital" checked>
                                    <span class="fe fe-monitor mr-1"></span> Online (Digital Scorecard)
                                </label>
                                <label class="btn btn-outline-primary" id="modeLabelFtf">
                                    <input type="radio" name="eval_mode" id="modeFtf" value="manual">
                                    <span class="fe fe-file-text mr-1"></span> Face-to-Face (File Upload)
                                </label>
                            </div>
                        </div>

                        <!-- SCORECARD SECTION (Digital) -->
                        <div id="scorecardSection">
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm text-center">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th style="width: 25%;" class="text-left">Criteria</th>
                                            <th style="width: 35%;">Rating</th>
                                            <th style="width: 40%;">Notes / Examples</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Content filled by JS -->
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-light">
                                            <td class="text-right font-weight-bold">Overall Score</td>
                                            <td>
                                                <span id="totalScore" class="font-weight-bold h5">0</span> / 20
                                            </td>
                                            <td><small>Threshold: ≥ 16/20 to Pass</small></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- UPLOAD SECTION (Manual) - Hidden by default -->
                        <div id="uploadSection" style="display: none;">
                            <div class="alert alert-info">
                                <span class="fe fe-info mr-2"></span> For Face-to-Face interviews, please upload the
                                scanned evaluation form.
                            </div>
                            <div class="form-group border p-3 rounded bg-light">
                                <label class="font-weight-bold">Upload Evaluation Form (PDF/Docx/Image)</label>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input" id="evalFile" name="evaluation_file">
                                    <label class="custom-file-label" for="evalFile">Choose file...</label>
                                </div>
                            </div>
                        </div>

                        <!-- RECOMMENDATION (Always Visible) -->
                        <div class="row mt-4 border-top pt-3">
                            <div class="col-12 text-center">
                                <h6 class="font-weight-bold mb-3">Final Decision</h6>
                                <div class="form-check form-check-inline mr-4">
                                    <input class="form-check-input" type="radio" name="recommendation" id="recAdvance"
                                        value="passed" required style="transform: scale(1.5);">
                                    <label class="form-check-label font-weight-bold text-success ml-2" for="recAdvance"
                                        style="font-size: 1.1em;" id="passLabel">
                                        PASS / ADVANCE
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="recommendation" id="recNo"
                                        value="rejected" required style="transform: scale(1.5);">
                                    <label class="form-check-label font-weight-bold text-danger ml-2" for="recNo"
                                        style="font-size: 1.1em;">
                                        REJECT
                                    </label>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="finalizeBtn">Submit Evaluation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Evaluation Modal (Updated for Scorecard) -->
    <div class="modal fade" id="viewEvaluationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Evaluation Record</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="viewEvalContent"></div>
                    <div id="viewEvalFileLink" class="mt-3"></div>
                </div>
            </div>
        </div>
    </div>


    <!-- AI Schedule Modal (Reused Structure) -->
    <div class="modal fade" id="aiScheduleModal" tabindex="-1" role="dialog" data-backdrop="static"
        data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-body p-5">
                    <div id="aiScheduleContent" class="text-center"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const CRITERIA = {
            initial: {
                'Appearance & Conduct': 'Professionalism and first impression (1-5)',
                'Communication Skills': 'Clarity, articulation, and language (1-5)',
                'Personality': 'Attitude, confidence, and interpersonal skills (1-5)',
                'Technical Basics': 'General understanding of role requirements (1-5)'
            },
            final: {
                'Deep Skills': 'Job-specific technical knowledge (1-5)',
                'Team Fit': 'Alignment with company values (1-5)',
                'Salary Agreement': 'Expectations match (1-5)',
                'Commitment': 'Start date & dedication (1-5)'
            }
        };

        function renderCriteria(type) {
            const tbody = $('#scorecardSection tbody');
            tbody.empty();

            const currentCriteria = CRITERIA[type] || CRITERIA['initial'];

            Object.entries(currentCriteria).forEach(([key, desc]) => {
                let ratingOptions = '';
                for (let i = 1; i <= 5; i++) {
                    ratingOptions += `
                        <label class="btn btn-outline-primary btn-sm">
                            <input type="radio" name="ratings[${key}]" value="${i}" required class="rating-radio"> ${i}
                        </label>
                    `;
                }

                const row = `
                    <tr>
                        <td class="text-left align-middle">
                            <strong>${key}</strong><br>
                            <small class="text-muted">${desc}</small>
                        </td>
                        <td class="align-middle">
                            <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                ${ratingOptions}
                            </div>
                        </td>
                        <td class="align-middle">
                            <textarea name="steps[${key}][remarks]" class="form-control form-control-sm" rows="2" placeholder="Comments..."></textarea>
                            <input type="hidden" name="steps[${key}][checked]" value="1">
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
        }

        $(document).ready(function () {
            // File Input Name Fix
            $('.custom-file-input').on('change', function () {
                var fileName = $(this).val().split('\\').pop();
                $(this).next('.custom-file-label').addClass("selected").html(fileName);
            });

            // Toggle Evaluation Mode
            $('input[name="eval_mode"]').change(function () {
                if ($('#modeDigital').is(':checked')) {
                    $('#scorecardSection').slideDown();
                    $('#uploadSection').slideUp();
                    $('.rating-radio').prop('required', true);
                    $('#evalFile').prop('required', false);
                } else {
                    $('#scorecardSection').slideUp();
                    $('#uploadSection').slideDown();
                    $('.rating-radio').prop('required', false);
                    $('#evalFile').prop('required', true);
                }
            });

            // Calculate Score
            $(document).on('change', '.rating-radio', function () {
                let total = 0;
                $('.rating-radio:checked').each(function () {
                    total += parseInt($(this).val());
                });
                $('#totalScore').text(total);
            });

            // Open Evaluate Modal
            $(document).on('click', '.evaluate-btn', function (e) {
                e.preventDefault();
                let type = $(this).data('type'); // 'initial' or 'final'

                $('#evalScheduleId').val($(this).data('id'));
                $('#evalInterviewType').val(type);
                $('#evalApplicantName').text($(this).data('name'));
                $('#evalPosition').text($(this).data('position'));
                $('#evalStageTitle').text(type.charAt(0).toUpperCase() + type.slice(1) + ' Interview');

                let location = $(this).data('location').toLowerCase();
                let isOnline = location.includes('online') || location.includes('http');

                $('#evaluationForm')[0].reset();
                $('.custom-file-label').html('Choose file...');
                $('#totalScore').text('0');

                // Render correct criteria
                renderCriteria(type);

                // Adjust Pass Label text
                if (type === 'final') {
                    $('#passLabel').text('HIRE / OFFER CONTRACT');
                    $('#recAdvance').val('hired'); // Final pass = hired
                } else {
                    $('#passLabel').text('FORWARD TO FINAL INTERVIEW');
                    $('#recAdvance').val('passed'); // Initial pass = passed

                    $('#evalAppId').val($(this).data('appid'));
                    $('#evalAppName').val($(this).data('name'));
                }

                if (isOnline) {
                    $('#modeDigital').prop('checked', true).trigger('change');
                    $('#modeLabelDigital').addClass('active'); // Manually visual
                    $('#evalMethodTitle').text('Evaluation Mode: Online (Digital Scorecard)');
                } else {
                    $('#modeFtf').prop('checked', true).trigger('change');
                    $('#modeLabelFtf').addClass('active');
                    $('#evalMethodTitle').text('Evaluation Mode: Face-to-Face (File Upload)');
                }

                $('#evaluationModal').modal('show');
            });

            // Schedule Final Button (from History)
            $('.schedule-final-btn').on('click', function (e) {
                e.preventDefault();
                $('#finalAppId').val($(this).data('appid'));
                $('#finalAppName').val($(this).data('name'));
                $('#scheduleFinalModal').modal('show');
            });

            // AI Auto-Schedule Final
            $('#aiScheduleFinalBtn').on('click', function () {
                const appId = $('#finalAppId').val();
                if (!appId) {
                    ModalHelper.showAlert('No applicant selected.');
                    return;
                }

                ModalHelper.showConfirm('Let AI find the best slot for this Final Interview?', function () {
                    $('#scheduleFinalModal').modal('hide');
                    $('#aiScheduleModal').modal('show'); // Reuse existing AI modal structure if present, or create new one

                    // Define AI Animation Content
                    const loaderHtml = `
                        <div class="ai-loader-container">
                            <div class="ai-glow"></div>
                            <div class="ai-core-container">
                                <div class="ai-core-ring ring-outer"></div>
                                <div class="ai-core-ring ring-inner"></div>
                                <div class="ai-core-center"></div>
                            </div>
                            <h5 class="ai-title">AI Processing Schedule</h5>
                            <div class="ai-steps-container">
                                <div class="ai-step" id="step1">
                                    <i class="fe fe-search"></i> Analyzing candidate profile...
                                </div>
                                <div class="ai-step" id="step2">
                                    <i class="fe fe-calendar"></i> Checking interviewer availability...
                                </div>
                                <div class="ai-step" id="step3">
                                    <i class="fe fe-trending-up"></i> Optimizing time slots...
                                </div>
                                <div class="ai-step" id="step4">
                                    <i class="fe fe-check-circle"></i> Finalizing appointment details...
                                </div>
                            </div>
                        </div>
                    `;
                    $('#aiScheduleContent').html(loaderHtml);

                    // Animation
                    setTimeout(() => { $('#step1').addClass('active'); }, 500);
                    setTimeout(() => { $('#step1').removeClass('active').addClass('done'); $('#step2').addClass('active'); }, 1500);
                    setTimeout(() => { $('#step2').removeClass('active').addClass('done'); $('#step3').addClass('active'); }, 3000);
                    setTimeout(() => { $('#step3').removeClass('active').addClass('done'); $('#step4').addClass('active'); }, 4500);

                    // Backend Call
                    setTimeout(() => {
                        $.get('../admin/auto_schedule_process.php', {
                            type: 'final_interview',
                            application_id: appId
                        }, function (res) {
                            $('#aiScheduleModal').modal('hide');
                            if (res.success || res.status === 'success') {
                                ModalHelper.showSuccess(res.message || 'Final Interview Scheduled!', function () {
                                    location.reload();
                                });
                            } else {
                                ModalHelper.showAlert('Failed: ' + (res.message || 'Unknown error'));
                            }
                        }, 'json').fail(function () {
                            $('#aiScheduleModal').modal('hide');
                            ModalHelper.showError('Server error during auto-schedule');
                        });
                    }, 5500);
                });
            });

            // Submit Final Schedule
            $('#finalScheduleForm').on('submit', function (e) {
                e.preventDefault();
                $.post('save_schedule.php', $(this).serialize(), function (resp) {
                    if (resp.status === 'success') {
                        ModalHelper.showSuccess('Final Interview Scheduled!', function () {
                            location.reload();
                        });
                    } else {
                        ModalHelper.showAlert(resp.message);
                    }
                }, 'json').fail(function () { ModalHelper.showError('Error scheduling final interview'); });
            });


            // Submit Evaluation
            $('#evaluationForm').submit(function (e) {
                e.preventDefault();
                let formData = new FormData(this);

                let recommendation = $('input[name="recommendation"]:checked').val();
                let interviewType = $('#evalInterviewType').val();

                if (!recommendation) {
                    ModalHelper.showAlert("Please select a Final Decision.");
                    return;
                }

                // Define submission logic
                const submitData = function () {
                    formData.append('result', recommendation);
                    $('#finalizeBtn').prop('disabled', true).text('Processing...');

                    $.ajax({
                        url: 'save_interview_evaluation.php',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        dataType: 'json',
                        success: function (res) {
                            if (res.status === 'success') {
                                $('#evaluationModal').modal('hide');

                                // IF Initial Pass -> Open Schedule Final Modal
                                if (interviewType === 'initial' && (recommendation === 'passed' || recommendation === 'hired')) {
                                    location.reload();
                                } else {
                                    ModalHelper.showSuccess('Evaluation submitted successfully!', function () {
                                        location.reload();
                                    });
                                }
                            } else {
                                ModalHelper.showAlert(res.message);
                                $('#finalizeBtn').prop('disabled', false).text('Submit Evaluation');
                            }
                        },
                        error: function () {
                            ModalHelper.showAlert('Server error occurred');
                            $('#finalizeBtn').prop('disabled', false).text('Submit Evaluation');
                        }
                    });
                };

                let score = 0;
                if ($('#modeDigital').is(':checked')) {
                    score = parseInt($('#totalScore').text()) || 0;
                }

                // Logic for confirmation
                if ($('#modeDigital').is(':checked') && (recommendation === 'passed' || recommendation === 'hired') && score < 16) {
                    Swal.fire({
                        title: 'Low Score Alert',
                        text: 'Total score is below the threshold (16/20). Are you sure you want to PASS this candidate?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Proceed',
                        cancelButtonText: 'Cancel',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            submitData();
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Submit Evaluation?',
                        text: 'Are you sure you want to submit this evaluation? This action will finalize the result.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Submit',
                        cancelButtonText: 'Cancel',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            submitData();
                        }
                    });
                }
            });

            // View Evaluation
            $(document).on('click', '.view-evaluation', function (e) {
                e.preventDefault();
                const scheduleId = $(this).data('id');
                const file = $(this).data('file');

                $.get('get_interview_evaluation.php', { id: scheduleId }, function (res) {
                    let html = '';

                    if (res.stages && res.stages.length > 0) {
                        res.stages.forEach((stage, idx) => {
                            const stageTitle = stage.type.charAt(0).toUpperCase() + stage.type.slice(1);
                            const resultBadge = stage.result ?
                                `<span class="badge ${stage.result.includes('passed') || stage.result.includes('hired') ? 'badge-success' : 'badge-danger'}">${stage.result.toUpperCase()}</span>`
                                : '<span class="badge badge-secondary">PENDING</span>';

                            html += `
                                <div class="stage-section ${idx > 0 ? 'mt-4 border-top pt-3' : ''}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="font-weight-bold mb-0">${stageTitle} Interview Evaluation</h6>
                                        ${resultBadge}
                                    </div>
                                    <p class="small text-muted mb-3">
                                        <span class="fe fe-calendar mr-1"></span> ${stage.date} 
                                        <span class="fe fe-map-pin ml-2 mr-1"></span> ${stage.location}
                                    </p>
                            `;

                            // Digital Scorecard
                            if (stage.steps && Object.keys(stage.steps).length > 0) {
                                html += `
                                <table class="table table-bordered table-sm mb-3">
                                    <thead class="thead-light"><tr><th>Criteria</th><th>Rating</th><th>Notes</th></tr></thead>
                                    <tbody>`;

                                let total = 0;
                                Object.keys(stage.steps).forEach(step => {
                                    let data = stage.steps[step];
                                    let rating = data.rating || 0;
                                    total += parseInt(rating);
                                    html += `<tr><td><strong>${step}</strong></td><td>${rating}/5</td><td>${data.remarks || '-'}</td></tr>`;
                                });
                                html += `<tr class="bg-light font-weight-bold"><td>Total Score</td><td>${total} / 20</td><td></td></tr>`;
                                html += '</tbody></table>';
                            }

                            // Uploaded File
                            if (stage.file) {
                                html += `
                                <div class="btn-group d-flex mb-3">
                                    <a href="../uploads/evaluations/${stage.file}" target="_blank" class="btn btn-outline-primary btn-sm w-100">
                                        <span class="fe fe-eye mr-1"></span> View Doc (${stageTitle})
                                    </a>
                                </div>`;
                            }

                            html += `</div>`;
                        });
                    } else {
                        html = '<div class="alert alert-info">No evaluation data found for this application.</div>';
                    }

                    $('#viewEvalContent').html(html);
                    $('#viewEvalFileLink').empty(); // Integrated into stage loop
                    $('#viewEvaluationModal').modal('show');
                }, 'json');
            });

        });
    </script>
</body>

</html>

<?php
function renderTable($rows, $type)
{
    if (empty($rows)) {
        echo '<div class="alert alert-secondary text-center mt-3">No ' . $type . ' interviews found.</div>';
        return;
    }
    ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Applicant Name</th>
                    <th>Interview Details</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?></td>
                        <td>
                            <div class="small">
                                <strong>Date:</strong> <?= date('M d, Y', strtotime($row['schedule_date'])) ?><br>
                                <strong>Time:</strong> <?= date('h:i A', strtotime($row['schedule_time'])) ?><br>
                                <strong>Loc:</strong> <?= htmlspecialchars($row['schedule_location']) ?>
                            </div>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary evaluate-btn" data-id="<?= $row['id'] ?>"
                                data-type="<?= $type ?>"
                                data-name="<?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>"
                                data-appid="<?= $row['app_id'] ?>" data-position="<?= htmlspecialchars($row['job_title']) ?>"
                                data-location="<?= htmlspecialchars($row['schedule_location']) ?>">
                                <span class="fe fe-clipboard mr-1"></span> Evaluate
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>