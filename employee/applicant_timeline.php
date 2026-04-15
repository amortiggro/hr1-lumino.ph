<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$conn = $pdo->open();
?>

<?php include 'header.php'; ?>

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
            <h1 class="page-title">Applicants</h1>
        </div>
    </div>

    <!-- Applicants Table -->
    <div class="col-12">
        <div class="card card-fill">
            <div class="card-body">
                <table class="table table-striped" id="applicantsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Job</th>
                            <th>Status</th>
                            <th>Interview Result</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("
                            SELECT ja.id AS app_id, u.firstname, u.lastname, j.title AS job_title,
                                   ja.status, sa.interview_result
                            FROM job_applications ja
                            JOIN users u ON u.id = ja.user_id
                            JOIN jobs j ON j.id = ja.job_id
                            LEFT JOIN scheduled_appointments sa ON sa.job_application_id = ja.id
                               WHERE ja.assigned_hr = :assigned_hr
                            ORDER BY ja.applied_at DESC
                        ");
                        $stmt->execute(['assigned_hr'=>$_SESSION['user_id']]);
                        $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($apps as $i => $row):
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['firstname'].' '.$row['lastname']) ?></td>
                            <td><?= htmlspecialchars($row['job_title']) ?></td>
                            <td><?= ucfirst($row['status']) ?></td>
                            <td><?= $row['interview_result'] ?? 'Pending' ?></td>
                            <td>
                                <button class="btn btn-sm btn-info viewTimelineBtn"
                                        data-appid="<?= $row['app_id'] ?>"
                                        data-name="<?= htmlspecialchars($row['firstname'].' '.$row['lastname']) ?>">
                                    View Timeline
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Timeline Modal -->
    <div class="modal fade" id="timelineModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Applicant Timeline – <span id="timelineName"></span></h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="timelineContent">
                    <p class="text-center text-muted">Loading...</p>
                </div>
            </div>
        </div>
    </div>

</div>
</main>
</div>

<?php include 'footer.php'; ?>

<script>
$(document).ready(function() {
    $('.viewTimelineBtn').on('click', function() {
        var appId = $(this).data('appid');
        var name = $(this).data('name');
        $('#timelineName').text(name);

        $('#timelineModal').modal('show');
        $('#timelineContent').html('<p class="text-center text-muted">Loading...</p>');

        $.ajax({
            url: 'get_applicant_timeline.php',
            method: 'GET',
            data: { application_id: appId },
            success: function(data) {
                $('#timelineContent').html(data);
            },
            error: function() {
                $('#timelineContent').html('<p class="text-danger text-center">Failed to load timeline.</p>');
            }
        });
    });
});
</script>
