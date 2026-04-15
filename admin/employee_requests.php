<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

include 'header.php';

// Fetch Requests
$stmt = $conn->prepare("
    SELECT r.*, 
    CONCAT(u.firstname, ' ', u.lastname) as transferred_user 
    FROM employee_transfer_requests r 
    LEFT JOIN users u ON u.id = r.transferred_user_id 
    ORDER BY r.created_at DESC
");
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Available Employees (Hired Applicants) to send
$usersQuery = $conn->prepare("
    SELECT u.id, u.firstname, u.lastname, j.title as position
    FROM users u
    JOIN job_applications ja ON ja.user_id = u.id
    JOIN jobs j ON j.id = ja.job_id
    WHERE ja.status = 'passed'
    ORDER BY u.firstname
");
$usersQuery->execute();
$availableUsers = $usersQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php';
        include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">

                <div class="row mb-3">
                    <div class="col-12">
                        <h1 class="page-title">Employee Requests</h1>
                        <p class="text-muted">Manage employee transfer requests and assign employees to waiting
                            departments.</p>
                    </div>
                </div>

                <!-- Alert for success -->
                <div class="alert alert-success alert-dismissible fade show" role="alert" id="successAlert"
                    style="display:none;">
                    <strong>Success!</strong> Employee transferred successfully.
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="card shadow">
                    <div class="card-body">

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Requesting Department</th>
                                        <th>Position Requested</th>
                                        <th>Quantity</th>
                                        <th>Date Requested</th>
                                        <th>Status</th>
                                        <th>Transferred Employee</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($requests): ?>
                                        <?php foreach ($requests as $i => $row): ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><?= htmlspecialchars($row['department_name']) ?></td>
                                                <td><?= htmlspecialchars($row['position_name']) ?></td>
                                                <td><?= htmlspecialchars($row['quantity']) ?></td>
                                                <td><?= date('M d, Y h:i A', strtotime($row['created_at'])) ?></td>
                                                <td>
                                                    <span
                                                        class="badge badge-<?= $row['status'] == 'completed' ? 'success' : 'warning' ?>">
                                                        <?= ucfirst($row['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?= $row['transferred_user'] ? htmlspecialchars($row['transferred_user']) : '<span class="text-muted">-</span>' ?>
                                                </td>
                                                <td>
                                                    <?php if ($row['status'] == 'pending'): ?>
                                                        <button class="btn btn-sm btn-primary open-transfer-modal"
                                                            data-id="<?= $row['id'] ?>"
                                                            data-dept="<?= htmlspecialchars($row['department_name']) ?>"
                                                            data-position="<?= htmlspecialchars($row['position_name']) ?>">
                                                            Send Employee
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-secondary" disabled>Sent</button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">No requests found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Transfer Employee Modal -->
    <div class="modal fade" id="transferModal" tabindex="-1" role="dialog" aria-labelledby="transferModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="transferModalLabel">Select Employee to Transfer</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="transferForm">
                        <input type="hidden" id="requestId" name="request_id">

                        <div class="form-group">
                            <label for="departmentName">Transferring to:</label>
                            <input type="text" class="form-control" id="departmentName" readonly>
                        </div>

                        <div class="form-group">
                            <label for="userId">Select Employee</label>
                            <select class="form-control" id="userId" name="user_id" required>
                                <option value="">-- Choose Employee --</option>
                                <?php foreach ($availableUsers as $user): ?>
                                    <option value="<?= $user['id'] ?>"
                                        data-position="<?= htmlspecialchars($user['position']) ?>">
                                        <?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname'] . ' (' . $user['position'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="confirmTransfer">Confirm Transfer</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Open Modal
        $('.open-transfer-modal').click(function () {
            var id = $(this).data('id');
            var dept = $(this).data('dept');
            var position = $(this).data('position');

            $('#requestId').val(id);
            $('#departmentName').val(dept);
            $('#userId').val(''); // Reset selection

            // Filter employees by position
            $('#userId option').each(function () {
                var empPosition = $(this).data('position');
                if ($(this).val() === "" || empPosition === position) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });

            $('#transferModal').modal('show');
        });

        // Handle Transfer Confirmation
        $('#confirmTransfer').click(function () {
            var requestId = $('#requestId').val();
            var userId = $('#userId').val();

            if (!userId) {
                ModalHelper.showAlert('Please select an employee.');
                return;
            }

            ModalHelper.showConfirm('Are you sure you want to transfer this employee?', function () {
                $.post('process_employee_request.php', { id: requestId, user_id: userId }, function (response) {
                    var res = JSON.parse(response);
                    if (res.success) {
                        $('#transferModal').modal('hide');
                        $('#successAlert').show();
                        setTimeout(function () { location.reload(); }, 1500); // Reload to show updated table
                    } else {
                        ModalHelper.showAlert('Error: ' + res.message);
                    }
                });
            });
        });
    </script>

</body>

</html>