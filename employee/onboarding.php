<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$pageTitle = "Onboarding Verification";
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
                                <h2 class="h3 mb-0 page-title">Onboarding Verification</h2>
                            </div>
                        </div>

                        <!-- Data Table -->
                        <div class="card shadow mb-4">
                            <div class="card-body">
                                <table id="onboardingTable" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Applicant Name</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                            <th>Submitted Date</th>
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
    <div class="modal fade" id="viewDetailsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Onboarding Details</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger" id="btnReject">Reject</button>
                    <button type="button" class="btn btn-success" id="btnVerify">Verify</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function () {
            // State
            let currentRecordId = null;

            // Initialize DataTable
            const table = $('#onboardingTable').DataTable({
                ajax: {
                    url: 'onboarding_ajax.php',
                    cache: false, // Critical: Prevent browser caching pending status
                    dataSrc: 'data'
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
                        const status = data || 'pending';
                        const badges = {
                            'verified': 'badge-success',
                            'rejected': 'badge-danger',
                            'reviewing': 'badge-primary',
                            'pending': 'badge-warning'
                        };
                        const labels = {
                            'verified': 'VERIFIED',
                            'rejected': 'REJECTED',
                            'reviewing': 'REVIEWING',
                            'pending': 'PENDING'
                        };
                        const cls = badges[status] || 'badge-secondary';
                        const label = labels[status] || status.toUpperCase();
                        return `<span class="badge ${cls} px-2 py-1">${label}</span>`;
                    }
                },
                {
                    data: 'created_at',
                    render: function (data) {
                        return data ? moment(data).format('MMM D, YYYY') : 'N/A';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    render: function (data) {
                        return `<button class="btn btn-sm btn-primary view-btn" data-id="${data.id}" data-status="${data.verification_status}">
                                        <i class="fe fe-eye mr-1"></i> View
                                    </button>`;
                    }
                }
                ],
                order: [
                    [2, 'asc'], // Sort by status (pending first)
                    [3, 'desc'] // Then by date
                ]
            });

            // Event: Open Modal
            $('#onboardingTable').on('click', '.view-btn', function () {
                const id = $(this).data('id');
                const status = $(this).data('status');
                currentRecordId = id;

                // Hide buttons if already verified or rejected
                if (status === 'verified' || status === 'rejected') {
                    $('#btnVerify, #btnReject').hide();
                } else {
                    $('#btnVerify, #btnReject').show();
                }

                // Reset modal content
                $('#detailsContent').html(`
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                `);

                $('#viewDetailsModal').modal('show');

                // Load content
                $.get('../employee/get_onboarding_details_view.php', { id: id })
                    .done(function (html) {
                        $('#detailsContent').html(html);
                    })
                    .fail(function () {
                        $('#detailsContent').html(`
                            <div class="alert alert-danger">
                                Failed to load details. Please try again.
                            </div>
                        `);
                    });
            });

            // Event: Verify Action
            $('#btnVerify').on('click', function () {
                if (!currentRecordId) {
                    Swal.fire('Error', 'No record selected. Please close and re-open the details.', 'error');
                    return;
                }

                Swal.fire({
                    title: 'Verify Application?',
                    text: "This will mark the onboarding info as verified.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Verify',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        performAction(currentRecordId, 'verify');
                    }
                });
            });

            // Event: Reject Action
            $('#btnReject').on('click', function () {
                if (!currentRecordId) return;

                Swal.fire({
                    title: 'Reject Application',
                    input: 'textarea',
                    inputLabel: 'Reason for Rejection',
                    inputPlaceholder: 'Please explain what needs to be corrected...',
                    inputAttributes: {
                        'aria-label': 'Reason for Rejection'
                    },
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Reject Application',
                    showLoaderOnConfirm: true,
                    preConfirm: (reason) => {
                        if (!reason) {
                            Swal.showValidationMessage('A reason is required to reject');
                        }
                        return reason;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        performAction(currentRecordId, 'reject', result.value);
                    }
                });
            });

            // Helper: Perform AJAX Action
            function performAction(id, action, reason = null) {
                // Show loading
                Swal.fire({
                    title: 'Processing...',
                    text: 'Updating status',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: 'verify_onboarding_action.php',
                    type: 'POST',
                    data: { id: id, action: action, reason: reason },
                    dataType: 'json',
                    success: function (response) {
                        if (response.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: action === 'verify' ? 'Verified!' : 'Rejected!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            });

                            $('#viewDetailsModal').modal('hide');
                            table.ajax.reload();
                        } else {
                            Swal.fire('Error', response.message || 'Unknown error occurred', 'error');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error("Action Error:", xhr.responseText);
                        Swal.fire('System Error', 'Failed to communicate with server.', 'error');
                    }
                });
            }
        });
    </script>
</body>

</html>