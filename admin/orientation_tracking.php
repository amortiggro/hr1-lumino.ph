<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$pageTitle = "Orientation & Training Oversight";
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
                                <h2 class="h3 mb-0 page-title">Orientation & Training Oversight</h2>
                                <p class="text-muted">Monitor onboarding schedules progress.</p>
                            </div>
                        </div>

                        <!-- Tabs -->
                        <ul class="nav nav-tabs mb-3" id="trackingTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="progress-tab" data-toggle="tab" href="#progress"
                                    role="tab" aria-controls="progress" aria-selected="true">On Progress</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="completed-tab" data-toggle="tab" href="#completed" role="tab"
                                    aria-controls="completed" aria-selected="false">Completed</a>
                            </li>
                        </ul>

                        <!-- Data Table -->
                        <div class="card shadow mb-4">
                            <div class="card-body">
                                <table id="trackingTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Applicant Name</th>
                                            <th>Email</th>
                                            <th>Verified At</th>
                                            <th>Training Status</th>
                                            <th>Schedule Status</th>
                                            <th>Actions</th>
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

    <!-- View Progress Modal -->
    <div class="modal fade" id="viewProgressModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tracking Progress</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="progressContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function () {
            var currentTab = 'progress';

            // Reload Data on Tab Change
            $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                var target = $(e.target).attr("href");
                currentTab = (target === '#completed') ? 'completed' : 'progress';
                table.ajax.reload();
            });

            const table = $('#trackingTable').DataTable({
                ajax: {
                    url: "orientation_tracking_ajax.php",
                    data: function (d) {
                        // Send explicit tab state
                        d.tab = currentTab;
                    },
                    dataSrc: 'data'
                },
                columns: [{
                    data: null,
                    render: function (data) {
                        return data.firstname + ' ' + data.lastname;
                    }
                },
                {
                    data: 'email'
                },
                {
                    data: 'verified_at',
                    render: function (data) {
                        return data ? moment(data).format('MMM D, YYYY') : 'N/A';
                    }
                },
                {
                    data: 'training_status',
                    visible: false, // Hidden
                    render: function (data) {
                        return (data || 'pending').toLowerCase();
                    }
                },
                {
                    data: 'schedule_count',
                    render: function (data) {
                        if (data >= 10) {
                            return '<span class="badge badge-success">Scheduled (2 Weeks)</span>';
                        } else if (data > 0) {
                            return '<span class="badge badge-warning">Partial Schedule</span>';
                        }
                        return '<span class="badge badge-secondary">Not Scheduled</span>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    render: function (data) {
                        // View Progress only (Admin is read-only for actions here)
                        if (data.schedule_count > 0) {
                            return `<button class="btn btn-sm btn-info view-progress-btn" data-id="${data.app_id}">
                                            <i class="fe fe-activity mr-1"></i> View Progress
                                         </button>`;
                        }
                        return '<span class="text-muted small">Pending HR Action</span>';
                    }
                }
                ],
                order: [[3, 'asc'], [2, 'desc']]
            });

            // Action: View Progress
            $('#trackingTable').on('click', '.view-progress-btn', function () {
                const id = $(this).data('id');

                // Show modal
                $('#viewProgressModal').modal('show');

                // Load content
                $('#progressContent').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>');

                // Note: accessing employee file from admin folder
                $.get('../employee/get_orientation_progress_view.php', { app_id: id })
                    .done(function (html) {
                        $('#progressContent').html(html);
                        // Hide action buttons in Admin view since it's oversight only
                        $('#progressContent .mark-complete-btn').remove();
                    })
                    .fail(function () {
                        $('#progressContent').html('<div class="alert alert-danger">Failed to load schedule.</div>');
                    });
            });
        });
    </script>
</body>

</html>