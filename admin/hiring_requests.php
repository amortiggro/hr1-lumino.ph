<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

include 'header.php';

// Filters
$applicantFilter = $_GET['applicant'] ?? '';
$hrFilter = $_GET['hr'] ?? '';
$dateFilter = $_GET['date'] ?? '';

// Build Query
$sql = "
    SELECT 
        sa.id, 
        ja.id AS app_id,
        sa.schedule_date, 
        sa.schedule_time, 
        sa.schedule_location, 
        sa.schedule_location, 
        sa.interview_result, 
        ja.status as app_status,
        sa.evaluation_file,
        u.firstname, 
        u.lastname,
        hr.firstname AS hr_firstname, 
        hr.lastname AS hr_lastname,
        j.title AS job_title
    FROM scheduled_appointments sa
    INNER JOIN job_applications ja ON sa.job_application_id = ja.id
    INNER JOIN users u ON ja.user_id = u.id
    LEFT JOIN users hr ON ja.assigned_hr = hr.id
    LEFT JOIN jobs j ON ja.job_id = j.id
    WHERE 1=1
";

$params = [];

if (!empty($applicantFilter)) {
    $sql .= " AND (u.firstname LIKE :app OR u.lastname LIKE :app) ";
    $params[':app'] = "%$applicantFilter%";
}

if (!empty($hrFilter)) {
    $sql .= " AND (hr.firstname LIKE :hr OR hr.lastname LIKE :hr) ";
    $params[':hr'] = "%$hrFilter%";
}

if (!empty($dateFilter)) {
    $sql .= " AND sa.schedule_date = :date ";
    $params[':date'] = $dateFilter;
}

$sql .= " ORDER BY sa.schedule_date DESC, sa.schedule_time DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$allSchedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Split Tabs with Deduplication for History
$upcoming = [];
$history = [];
$historyMap = []; // Key: job_application_id

foreach ($allSchedules as $row) {
    if (empty($row['interview_result'])) {
        $upcoming[] = $row;
    } else {
        // For history, we only want the LATEST status per application.
        // Since SQL is ORDER BY sa.schedule_date DESC, sa.schedule_time ASC,
        // The *first* row we encounter for an app_id is the latest one.
        // (Wait, SQL sort might put date DESC but if multiple on same day, time ASC?
        // Usually we want DESC for time too to get absolutely latest).

        $appId = $row['app_id'];

        if (!isset($historyMap[$appId])) {
            $historyMap[$appId] = $row;
        }
    }
}
$history = array_values($historyMap);
?>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php';
        include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <h1 class="page-title">Interview Oversight</h1>
                        <p class="text-muted">Monitor scheduled interviews and hiring outcomes.</p>

                        <div class="card shadow">
                            <div class="card-header">
                                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-toggle="tab" href="#upcoming"
                                            role="tab">Scheduled Interviews</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#history" role="tab">Interview
                                            History</a>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body">

                                <!-- Search -->
                                <form method="GET" class="mb-4">
                                    <div class="form-row">
                                        <div class="col-md-3">
                                            <input type="text" name="applicant"
                                                value="<?= htmlspecialchars($applicantFilter) ?>" class="form-control"
                                                placeholder="Applicant Name">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="hr" value="<?= htmlspecialchars($hrFilter) ?>"
                                                class="form-control" placeholder="HR Name">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" name="date" value="<?= htmlspecialchars($dateFilter) ?>"
                                                class="form-control">
                                        </div>
                                        <div class="col-md-3">
                                            <button type="submit" class="btn btn-primary btn-block">Filter</button>
                                        </div>
                                    </div>
                                </form>

                                <div class="tab-content">
                                    <!-- Upcoming -->
                                    <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Applicant</th>
                                                        <th>Position</th>
                                                        <th>Assigned HR</th>
                                                        <th>Date & Time</th>
                                                        <th>Location</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if ($upcoming):
                                                        foreach ($upcoming as $row): ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>
                                                                </td>
                                                                <td><?= htmlspecialchars($row['job_title']) ?></td>
                                                                <td><?= htmlspecialchars($row['hr_firstname'] . ' ' . $row['hr_lastname']) ?>
                                                                </td>
                                                                <td>
                                                                    <?= date('M d, Y', strtotime($row['schedule_date'])) ?> <br>
                                                                    <small><?= date('h:i A', strtotime($row['schedule_time'])) ?></small>
                                                                </td>
                                                                <td><?= htmlspecialchars($row['schedule_location']) ?></td>
                                                            </tr>
                                                        <?php endforeach; else: ?>
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">No upcoming
                                                                interviews found.</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- History -->
                                    <div class="tab-pane fade" id="history" role="tabpanel">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Applicant</th>
                                                        <th>Result</th>
                                                        <th>Assigned HR</th>
                                                        <th>Interview Details</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if ($history):
                                                        foreach ($history as $row): ?>
                                                            <tr>
                                                                <td>
                                                                    <?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?><br>
                                                                    <small
                                                                        class="text-muted"><?= htmlspecialchars($row['job_title']) ?></small>
                                                                </td>
                                                                <td>
                                                                    <?php
                                                                    $res = $row['interview_result'] ?: $row['app_status'];
                                                                    if (empty($res))
                                                                        $res = 'PENDING';

                                                                    $badge = 'secondary';
                                                                    if (in_array($res, ['passed', 'hired', 'approved']))
                                                                        $badge = 'success';
                                                                    if (in_array($res, ['failed', 'rejected']))
                                                                        $badge = 'danger';
                                                                    ?>
                                                                    <span
                                                                        class="badge badge-<?= $badge ?>"><?= strtoupper($res) ?></span>
                                                                </td>
                                                                <td><?= htmlspecialchars($row['hr_firstname'] . ' ' . $row['hr_lastname']) ?>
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
                                                                    <button class="btn btn-sm btn-info view-evaluation"
                                                                        data-id="<?= $row['id'] ?>"
                                                                        data-file="<?= $row['evaluation_file'] ?>">
                                                                        <span class="fe fe-file-text"></span> Evaluation
                                                                    </button>

                                                                </td>
                                                            </tr>
                                                        <?php endforeach; else: ?>
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">No interview
                                                                history found.</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- View Evaluation Modal -->
    <div class="modal fade" id="viewEvaluationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Evaluation Details</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="viewEvalContent"></div>
                    <div id="viewEvalFileLink" class="mt-3"></div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function () {
            $('.view-evaluation').click(function (e) {
                e.preventDefault();
                const id = $(this).data('id');
                const file = $(this).data('file');

                $('#viewEvalContent').html('<div class="text-center"><span class="spinner-border spinner-border-sm"></span> Loading...</div>');

                $.get('get_interview_evaluation.php', { id: id }, function (res) {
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
                                        <span class="fe fe-map-pin ml-2 mr-1"></span> ${stage.location || '-'}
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
                                html += `<tr class="bg-light font-weight-bold"><td>Total Score</td><td>${total} / 25</td><td></td></tr>`;
                                html += '</tbody></table>';
                            }

                            // Uploaded File
                            if (stage.file) {
                                html += `
                                <div class="btn-group d-flex mb-3">
                                    <a href="../uploads/evaluations/${stage.file}" target="_blank" class="btn btn-outline-info btn-sm w-100">
                                        <span class="fe fe-eye mr-1"></span> View Doc (${stageTitle})
                                    </a>
                                </div>`;
                            }

                            html += `</div>`;
                        });
                    } else {
                        html = '<div class="alert alert-info">No evaluation data found.</div>';
                    }

                    $('#viewEvalContent').html(html);
                    $('#viewEvalFileLink').empty(); // Integrated into stage loop
                    $('#viewEvaluationModal').modal('show');
                }, 'json').fail(function () {
                    $('#viewEvalContent').html('<div class="text-danger">Failed to load evaluation.</div>');
                });
            });

            // Resend Email Handler

        });
    </script>
</body>

</html>