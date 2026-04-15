<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$conn = $pdo->open();

/**
 * Fetch applicants
 */
$where = [];
$params = [];

/**
 * Name filter
 */
if (!empty($_GET['name'])) {
    $where[] = "(u.firstname LIKE :fname OR u.lastname LIKE :lname)";
    $params['fname'] = '%' . $_GET['name'] . '%';
    $params['lname'] = '%' . $_GET['name'] . '%';
}

/**
 * Applied date range
 */
if (!empty($_GET['date_from'])) {
    $where[] = "DATE(ja.applied_at) >= :date_from";
    $params['date_from'] = $_GET['date_from'];
}

if (!empty($_GET['date_to'])) {
    $where[] = "DATE(ja.applied_at) <= :date_to";
    $params['date_to'] = $_GET['date_to'];
}

$sql = "
    SELECT 
        ja.id AS application_id,
        u.firstname,
        u.lastname,
        j.title AS job_title,
        ja.applied_at
    FROM job_applications ja
    JOIN users u ON u.id = ja.user_id
    JOIN jobs j ON j.id = ja.job_id
";

if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY ja.applied_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);


include 'header.php';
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
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="page-title">Applicant Documents</h1>
            <p class="text-muted">View documents submitted by job applicants</p>
        </div>
    </div>

    <form id="filterForm" class="mb-3">
    <div class="form-row">
        <div class="col-md-4">
            <input 
                type="text" 
                name="name"
                value="<?= htmlspecialchars($_GET['name'] ?? '') ?>"
                class="form-control"
                placeholder="Search applicant name">

        </div>

        <div class="col-md-3">
           <input 
                type="date" 
                name="date_from"
                value="<?= $_GET['date_from'] ?? '' ?>"
                class="form-control">
        </div>

        <div class="col-md-3">
           <input 
                type="date" 
                name="date_to"
                value="<?= $_GET['date_to'] ?? '' ?>"
                class="form-control">
        </div>

        <div class="col-md-2">
            <button type="submit" class="btn btn-primary btn-block">
                Filter
            </button>
        </div>
    </div>
</form>

    <!-- Applicant Table -->
    <div class="card shadow-sm">
        <div class="card-header">
            <strong class="card-title">Applicants</strong>
        </div>

        <div class="card-body">
            <table class="table table-bordered table-hover">
                <thead class="thead-light">
                    <tr>
                        <th>Applicant Name</th>
                        <th>Job Title</th>
                        <th>Applied Date</th>
                        <th width="120">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($applicants): ?>
                    <?php foreach ($applicants as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['firstname'].' '.$a['lastname']) ?></td>
                        <td><?= htmlspecialchars($a['job_title']) ?></td>
                        <td><?= date('M d, Y', strtotime($a['applied_at'])) ?></td>
                        <td>
                            <button 
                                class="btn btn-sm btn-primary view-docs"
                                data-id="<?= $a['application_id'] ?>">
                                Documents
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            No applicants found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</main>
</div>

<!-- Documents Modal -->
<div class="modal fade" id="documentsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Applicant Documents</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <div id="documentsContent" class="text-center text-muted">
            Loading documents...
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
$('.view-docs').on('click', function () {
    let appId = $(this).data('id');

    $('#documentsModal').modal('show');
    $('#documentsContent').html('Loading documents...');

    $.post(
        'fetch_applicant_documents.php',
        { application_id: appId },
        function (res) {
            $('#documentsContent').html(res);
        }
    );
});
</script>

</body>
</html>
