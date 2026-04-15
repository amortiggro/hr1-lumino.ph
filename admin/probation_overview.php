<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$pageTitle = "Probation Status Board";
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
                                <h2 class="h3 mb-0 page-title">Probation Status Board</h2>
                                <p class="text-muted">Overview of all employees currently under probation.</p>
                            </div>
                            <div class="col-auto">
                                <button class="btn btn-primary" onclick="table.ajax.reload()"><i
                                        class="fe fe-refresh-cw"></i> Refresh Board</button>
                            </div>
                        </div>

                        <!-- Status Board Table -->
                        <div class="card shadow mb-4">
                            <div class="card-body">
                                <table id="probationTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Start Date</th>
                                            <th>Progress (90 Days)</th>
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

    <?php include 'footer.php'; ?>

    <script>
        let table;
        $(document).ready(function () {
            table = $('#probationTable').DataTable({
                ajax: {
                    url: "get_probation_overview.php",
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
                                <small class="text-muted">${data}% Complete</small>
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
                            return `<button class="btn btn-sm btn-outline-primary view-log-btn" data-id="${row.probation_id}">View Log</button>`;
                        }
                    }
                ],
                order: [[1, 'desc']]
            });

            // View Log Action
            $('#probationTable').on('click', '.view-log-btn', function () {
                // we need probation_employees.id, but our API returns user_id as 'user_id'
                // and we need to check if get_probation_overview.php selects 'pe.id'
                // Currently it selects 'pe.id' BUT DOES NOT ALIAS IT or return it clearly?
                // Wait, I fixed get_probation_overview.php in Step 1556.
                // It selects diff fields. Let's look at Step 1556 output.
                // "SELECT u.id as user_id... pe.start_date..." 
                // IT DOES NOT SELECT pe.id!
                // I need to fix the API to return pe.id as probation_id first.
                // Assuming I will fix it in the next step, I will use row.probation_id here.

                const probId = $(this).data('id');
                $('#logList').html('<div class="text-center"><span class="spinner-border"></span></div>');
                $('#logModal').modal('show');

                $.getJSON('get_probation_logs.php', { probation_id: probId }, function (resp) {
                    if (resp.status === 'success') {
                        if (resp.data.length === 0) {
                            $('#logList').html('<div class="alert alert-info">No logs found.</div>');
                            return;
                        }
                        let html = '<ul class="list-group">';
                        resp.data.forEach(log => {
                            html += `<li class="list-group-item">
                                        <small class="text-muted float-right">${moment(log.timestamp).fromNow()}</small>
                                        <strong>${log.action}</strong>
                                        <br>
                                        <small class="text-muted">${moment(log.timestamp).format('MMM D, YYYY h:mm A')}</small>
                                    </li>`;
                        });
                        html += '</ul>';
                        $('#logList').html(html);
                    } else {
                        $('#logList').html('<div class="alert alert-danger">Error loading logs.</div>');
                    }
                });
            });
        });
    </script>

    <!-- Log Modal -->
    <div class="modal fade" id="logModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Probation Logs</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="logList">
                    ...
                </div>
            </div>
        </div>
    </div>
</body>

</html>