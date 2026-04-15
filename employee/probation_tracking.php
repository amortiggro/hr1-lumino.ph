<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$pageTitle = "Probation Tracking";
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
                <div class="row justify-content-center">
                    <div class="col-12">
                        <div class="row align-items-center my-4">
                            <div class="col">
                                <h2 class="h3 mb-0 page-title">Probation Tracking</h2>
                                <p class="text-muted">Manage employee probation reviews and status.</p>
                            </div>
                            <div class="col-auto">
                                <button class="btn btn-primary" onclick="table.ajax.reload()"><i
                                        class="fe fe-refresh-cw"></i> Refresh</button>
                            </div>
                        </div>

                        <!-- Tracking Table -->
                        <div class="card shadow mb-4">
                            <div class="card-body">
                                <table id="probationTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Start Date</th>
                                            <th>Progress</th>
                                            <th>Next Review</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Review Modal -->
    <div class="modal fade" id="reviewModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Probation Review</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="reviewForm">
                        <input type="hidden" id="probation_id" name="probation_id">

                        <div class="form-group">
                            <label>Review Stage</label>
                            <select class="form-control" name="review_day" id="review_day">
                                <option value="30">30-Day Review</option>
                                <option value="60">60-Day Review</option>
                                <option value="90">90-Day Review</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Performance & Notes</label>
                            <textarea class="form-control" name="hr_notes" rows="4"
                                placeholder="Enter comments on attendance, performance, etc..." required></textarea>
                            <small class="text-muted">Include attendance and performance feedback.</small>
                        </div>

                        <div class="form-group">
                            <label>Review Outcome</label>
                            <div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="statusPass" name="hr_status" class="custom-control-input"
                                        value="Pass" checked>
                                    <label class="custom-control-label" for="statusPass">Pass</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="statusFail" name="hr_status" class="custom-control-input"
                                        value="Fail">
                                    <label class="custom-control-label" for="statusFail">Fail</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Action / Decision</label>
                            <select class="form-control" name="action">
                                <option value="Continue">Continue Probation</option>
                                <option value="Regular">Regularize Employee (End Probation)</option>
                                <option value="End">End Contract (Fail Probation)</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveReviewBtn">Submit Review</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        let table;
        $(document).ready(function () {
            table = $('#probationTable').DataTable({
                ajax: {
                    url: "get_probation_details.php",
                    dataSrc: 'data'
                },
                columns: [
                    {
                        data: null,
                        render: function (data) {
                            return `<strong>${data.firstname} ${data.lastname}</strong><br><small class="text-muted">${data.email}</small>`;
                        }
                    },
                    {
                        data: 'start_date',
                        render: function (data) {
                            return moment(data).format('MMM D, YYYY');
                        }
                    },
                    {
                        data: 'progress_percent',
                        render: function (data) {
                            let color = 'bg-primary';
                            if (data > 90) color = 'bg-danger';
                            else if (data > 60) color = 'bg-warning';

                            return `
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar ${color}" role="progressbar" style="width: ${data}%" aria-valuenow="${data}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted">${data}%</small>
                            `;
                        }
                    },
                    {
                        data: 'next_review',
                        render: function (data, type, row) {
                            let badge = 'badge-secondary';
                            if (row.review_status === 'URGENT') badge = 'badge-danger';
                            if (row.review_status === 'Pending') badge = 'badge-warning';
                            return `<span class="badge ${badge}">${data}</span>`;
                        }
                    },
                    {
                        data: 'probation_status',
                        render: function (data) {
                            if (data === 'Active') return '<span class="dot dot-lg bg-success mr-1"></span> Active';
                            if (data === 'Regular') return '<span class="dot dot-lg bg-primary mr-1"></span> Regularized';
                            if (data === 'Ended') return '<span class="dot dot-lg bg-danger mr-1"></span> Ended';
                            return data;
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function (data, type, row) {
                            if (row.probation_status !== 'Active') {
                                return '<span class="text-muted">Closed</span>';
                            }
                            return `<button class="btn btn-sm btn-primary review-btn" data-probation-id="${row.probation_id}">Review</button>`;
                        }
                    }
                ],
                order: [[1, 'desc']]
            });

            // Open Modal
            $('#probationTable').on('click', '.review-btn', function () {
                // We actually need the probation_employees.id. 
                // In get_probation_overview.php (which we copied), we didn't select pe.id!
                // We selected pe.status, pe.start_date... but not pe.id.
                // We need to fix the SQL in get_probation_details.php first to include pe.id.
                // Assuming we fix it, we use data.id (which is pe.id if we select it as such).

                // For now, I'll assume I will fix the SQL to return `probation_id`.
                const id = $(this).data('id');  // This is currently user_id in my render function above?? 
                // Wait, row.user_id is user_id. row.id might be user_id too based on SQL aliasing.
                // I need to be careful.

                // Let's assume I fix the SQL to return `pe.id as probation_id`.
                const probId = $(this).data('probation-id');

                $('#probation_id').val(probId);
                $('#reviewModal').modal('show');
            });

            // Submit Review
            $('#saveReviewBtn').on('click', function () {
                const notes = $('textarea[name="hr_notes"]').val().trim();
                if (!notes) {
                    alert('Please enter performance notes.');
                    return;
                }

                const btn = $(this);
                btn.prop('disabled', true).text('Submitting...');

                $.post('submit_probation_review.php', $('#reviewForm').serialize())
                    .done(function (resp) {
                        btn.prop('disabled', false).text('Submit Review');
                        if (resp.status === 'success') {
                            $('#reviewModal').modal('hide');
                            $('#reviewForm')[0].reset(); // Clear form
                            table.ajax.reload();
                            alert('Review submitted!');
                        } else {
                            alert('Error: ' + resp.message);
                        }
                    })
                    .fail(function () {
                        btn.prop('disabled', false).text('Submit Review');
                        alert('Server error.');
                    });
            });
        });
    </script>
</body>

</html>