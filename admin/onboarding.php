<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

// Get statistics
$stmt = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified,
        SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM onboarding_details
");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = "Onboarding Overview";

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
                                <h2 class="h3 mb-0 page-title">Onboarding Overview</h2>
                            </div>
                        </div>

                        <!-- Statistics Cards -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card shadow">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <span class="h2 mb-0">
                                                    <?= $stats['total'] ?>
                                                </span>
                                                <p class="small text-muted mb-0">Total Submissions</p>
                                            </div>
                                            <div class="col-auto">
                                                <span class="fe fe-users fe-32 text-muted"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card shadow">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <span class="h2 mb-0">
                                                    <?= $stats['pending'] ?>
                                                </span>
                                                <p class="small text-muted mb-0">Pending</p>
                                            </div>
                                            <div class="col-auto">
                                                <span class="fe fe-clock fe-32 text-warning"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card shadow">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <span class="h2 mb-0">
                                                    <?= $stats['verified'] ?>
                                                </span>
                                                <p class="small text-muted mb-0">Verified</p>
                                            </div>
                                            <div class="col-auto">
                                                <span class="fe fe-check-circle fe-32 text-success"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card shadow">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <span class="h2 mb-0">
                                                    <?= $stats['rejected'] ?>
                                                </span>
                                                <p class="small text-muted mb-0">Rejected</p>
                                            </div>
                                            <div class="col-auto">
                                                <span class="fe fe-x-circle fe-32 text-danger"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Data Table -->
                        <div class="card shadow">
                            <div class="card-header">
                                <strong>All Onboarding Submissions</strong>
                                <div class="float-right">
                                    <select id="statusFilter" class="form-control form-control-sm">
                                        <option value="">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="verified">Verified</option>
                                        <option value="rejected">Rejected</option>
                                    </select>
                                </div>
                            </div>
                            <div class="card-body">
                                <table id="onboardingTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Applicant Name</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                            <th>Submitted</th>
                                            <th>Verified By</th>
                                            <th>Verified At</th>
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

    <!-- View Details Modal -->
    <div class="modal fade" id="viewDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Onboarding Details</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <!-- Content loaded via AJAX -->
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
            const table = $('#onboardingTable').DataTable({
                ajax: {
                    url: 'onboarding_ajax.php',
                    data: function (d) {
                        d.status = $('#statusFilter').val();
                    }
                },
                columns: [{
                    data: 'applicant_name'
                },
                {
                    data: 'email'
                },
                {
                    data: 'verification_status',
                    render: function (data) {
                        let badgeClass = 'badge-warning';
                        if (data === 'verified') badgeClass = 'badge-success';
                        if (data === 'rejected') badgeClass = 'badge-danger';
                        return `<span class="badge ${badgeClass}">${data.toUpperCase()}</span>`;
                    }
                },
                {
                    data: 'created_at',
                    render: function (data) {
                        return data ? new Date(data).toLocaleDateString() : 'N/A';
                    }
                },
                {
                    data: 'verified_by_name',
                    render: function (data) {
                        return data || 'N/A';
                    }
                },
                {
                    data: 'verified_at',
                    render: function (data) {
                        return data ? new Date(data).toLocaleDateString() : 'N/A';
                    }
                },
                {
                    data: null,
                    render: function (data) {
                        return `<button class="btn btn-sm btn-primary view-btn" data-id="${data.id}">
                                        <i class="fe fe-eye"></i> View
                                    </button>`;
                    }
                }
                ]
            });

            // Filter by status
            $('#statusFilter').on('change', function () {
                table.ajax.reload();
            });

            // View Details
            $('#onboardingTable').on('click', '.view-btn', function () {
                const id = $(this).data('id');

                $.get('../employee/get_onboarding_details_view.php?id=' + id, function (html) {
                    $('#detailsContent').html(html);
                    $('#viewDetailsModal').modal('show');
                });
            });
        });
    </script>
</body>

</html>