<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$conn = $pdo->open();

/* Fetch milestone badges */
$badges = $conn->query("
    SELECT *
    FROM milestone_badges
    WHERE is_active = 1
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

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

                <!-- PAGE HEADER -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h1 class="page-title">Milestone Badges</h1>
                        <p class="text-muted">
                            Configure milestone badges that can be earned automatically or awarded manually.
                        </p>
                    </div>
                </div>

                <!-- BADGES TABLE -->
                <div class="row">
                    <div class="col-12">
                        <div class="card card-fill">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <strong class="card-title">Badge Rules</strong>
                                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#badgeModal">
                                    + Add Badge
                                </button>
                            </div>

                            <div class="card-body">

                                <!-- SEARCH INPUT -->
                                <div class="mb-3">
                                    <input type="text" id="badgeSearch" class="form-control"
                                        placeholder="Search badges...">
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover mb-0" id="badgeTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Badge</th>
                                                <th>Type</th>
                                                <th>Rule</th>
                                                <th>Status</th>
                                                <th width="220">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($badges)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">
                                                        No milestone badges configured yet.
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($badges as $b): ?>
                                                    <tr>
                                                        <td>
                                                            <?php if (!empty($b['icon'])): ?>
                                                                <i class="<?= htmlspecialchars($b['icon']) ?> mr-2"></i>
                                                            <?php endif; ?>
                                                            <strong><?= htmlspecialchars($b['badge_name']) ?></strong><br>
                                                            <small class="text-muted">
                                                                <?= htmlspecialchars($b['description']) ?>
                                                            </small>
                                                        </td>

                                                        <td>
                                                            <span
                                                                class="badge badge-<?= $b['type'] === 'AUTO' ? 'info' : 'secondary' ?>">
                                                                <?= $b['type'] ?>
                                                            </span>
                                                        </td>

                                                        <td>
                                                            <?= $b['rule_code'] ?: '<span class="text-muted">Manual Award</span>' ?>
                                                        </td>

                                                        <td>
                                                            <span class="badge badge-success">Active</span>
                                                        </td>

                                                        <td class="text-center">
                                                            <?php if ($b['type'] === 'MANUAL'): ?>
                                                                <button class="btn btn-sm btn-success award-badge-btn"
                                                                    data-badge-id="<?= $b['id'] ?>" data-toggle="modal"
                                                                    data-target="#awardBadgeModal">
                                                                    Award Badge
                                                                </button>
                                                            <?php endif; ?>

                                                            <button class="btn btn-sm btn-outline-primary edit-badge-btn"
                                                                data-id="<?= $b['id'] ?>"
                                                                data-name="<?= htmlspecialchars($b['badge_name']) ?>"
                                                                data-desc="<?= htmlspecialchars($b['description']) ?>"
                                                                data-type="<?= $b['type'] ?>"
                                                                data-rule="<?= htmlspecialchars($b['rule_code']) ?>"
                                                                data-icon="<?= htmlspecialchars($b['icon']) ?>">
                                                                Edit
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SEARCH SCRIPT -->


            </div>
        </main>

    </div>

    <!-- Add Badge Modal -->
    <div class="modal fade" id="badgeModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="badgeForm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Milestone Badge</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <label>Badge Name</label>
                            <input type="text" name="badge_name" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" placeholder="Optional"></textarea>
                        </div>

                        <div class="form-group d-none">
                            <label>Type</label>
                            <select name="type" class="form-control" required>
                                <option value="AUTO">Automatic</option>
                                <option value="MANUAL" selected>Manual</option>
                            </select>
                        </div>

                        <div class="form-group d-none">
                            <label>Rule Code (Optional for AUTO badge)</label>
                            <input type="text" name="rule_code" class="form-control"
                                placeholder="E.g., probation_complete">
                        </div>

                        <div class="form-group">
                            <label>Icon (Optional, e.g., fe fe-star)</label>
                            <input type="text" name="icon" class="form-control"
                                placeholder="Feather or Font Awesome class">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-primary">Save Badge</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <!-- Edit Badge Modal -->
    <div class="modal fade" id="editBadgeModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="editBadgeForm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Milestone Badge</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" name="badge_id" id="editBadgeId">

                        <div class="form-group">
                            <label>Badge Name</label>
                            <input type="text" name="badge_name" id="editBadgeName" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" id="editBadgeDesc" class="form-control"></textarea>
                        </div>

                        <div class="form-group d-none">
                            <label>Type</label>
                            <select name="type" id="editBadgeType" class="form-control" required>
                                <option value="AUTO">Automatic</option>
                                <option value="MANUAL" selected>Manual</option>
                            </select>
                        </div>

                        <div class="form-group d-none">
                            <label>Rule Code</label>
                            <input type="text" name="rule_code" id="editBadgeRule" class="form-control"
                                placeholder="E.g., probation_complete">
                        </div>

                        <div class="form-group">
                            <label>Icon</label>
                            <input type="text" name="icon" id="editBadgeIcon" class="form-control"
                                placeholder="Feather or Font Awesome class">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-primary">Update Badge</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <!-- Award Badge Modal -->
    <div class="modal fade" id="awardBadgeModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="awardBadgeForm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Award Badge</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="badge_id" id="awardBadgeId">
                        <div class="form-group">
                            <label>Employee</label>
                            <select name="user_id" class="form-control" required>
                                <option value="">Select Employee</option>
                                <?php
                                $users = $conn->prepare("
                                SELECT id, firstname, lastname FROM users WHERE role = 'hr'
                                UNION
                                SELECT DISTINCT u.id, u.firstname, u.lastname
                                FROM users u
                                INNER JOIN job_applications ja
                                    ON ja.user_id = u.id
                                INNER JOIN scheduled_appointments sa
                                    ON sa.job_application_id = ja.id
                                INNER JOIN onboarding_schedules t
                                    ON t.scheduled_appointment_id = sa.id
                                WHERE u.role='applicant'
                                AND t.type='training'
                                AND t.orientation_status='COMPLETED'
                                ORDER BY firstname, lastname
                            ");
                                $users->execute();
                                $usersList = $users->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($usersList as $u) {
                                    echo '<option value="' . $u['id'] . '">' . htmlspecialchars($u['firstname'] . ' ' . $u['lastname']) . '</option>';
                                }
                                ?>
                            </select>

                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary">Award Badge</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>

<script>
    $(document).ready(function () {
        $('#badgeSearch').on('keyup', function () {
            var value = $(this).val().toLowerCase();
            $('#badgeTable tbody tr').filter(function () {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
            });
        });
    });
</script>

<script>

    // Save milestone badge
    $('#badgeForm').on('submit', function (e) {
        e.preventDefault();
        $.post('save_milestone_badge.php', $(this).serialize(), function (res) {
            if (res.status === 'success') {
                ModalHelper.showAlert(res.message, function () {
                    $('#badgeModal').modal('hide');
                    location.reload();
                });
            } else {
                ModalHelper.showAlert(res.message);
            }
        }, 'json');
    });
    $(document).on('click', '.award-badge-btn', function () {
        $('#awardBadgeId').val($(this).data('badge-id'));
        $('#awardBadgeModal').modal('show');
    });

    $('#awardBadgeForm').on('submit', function (e) {
        e.preventDefault();
        $.post('award_badge.php', $(this).serialize(), function (res) {
            ModalHelper.showAlert(res.message, function () {
                if (res.status === 'success') {
                    $('#awardBadgeModal').modal('hide');
                }
            });
        }, 'json');
    });
    // Open Edit Modal and populate data
    $(document).on('click', '.edit-badge-btn', function () {
        $('#editBadgeId').val($(this).data('id'));
        $('#editBadgeName').val($(this).data('name'));
        $('#editBadgeDesc').val($(this).data('desc'));
        $('#editBadgeType').val($(this).data('type'));
        $('#editBadgeRule').val($(this).data('rule'));
        $('#editBadgeIcon').val($(this).data('icon'));

        $('#editBadgeModal').modal('show');
    });

    // Submit edit form via AJAX
    $('#editBadgeForm').on('submit', function (e) {
        e.preventDefault();
        $.post('update_milestone_badge.php', $(this).serialize(), function (res) {
            if (res.status === 'success') {
                ModalHelper.showAlert(res.message, function () {
                    $('#editBadgeModal').modal('hide');
                    location.reload();
                });
            } else {
                ModalHelper.showAlert(res.message);
            }
        }, 'json');
    });

</script>