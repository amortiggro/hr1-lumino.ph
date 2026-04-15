<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

$pageTitle = "Orientation & Tracking";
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
                                <h2 class="h3 mb-0 page-title">Orientation & Tracking</h2>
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

    <!-- AI Styles are now in portal_modern.css -->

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

            // Reload Data on Tab Change (Server-side filtering handles the rest)
            $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                var target = $(e.target).attr("href"); // activated tab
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
                    dataSrc: 'data' // Standard data source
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
                    visible: false, // Hidden again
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
                        let btns = '';

                        // AI Auto Schedule Button (Only if not fully scheduled)
                        if (data.schedule_count < 10) {
                            btns += `<button class="btn btn-sm btn-primary ai-schedule-btn mr-1" 
                                            data-id="${data.app_id}" 
                                            data-user="${data.user_id}"
                                            data-email="${data.email}"
                                            data-name="${data.firstname} ${data.lastname}">
                                            <i class="fe fe-cpu mr-1"></i> AI Auto Schedule
                                         </button>`;
                        }

                        // View Progress (Always visible if scheduled)
                        if (data.schedule_count > 0) {
                            btns += `<button class="btn btn-sm btn-info view-progress-btn" data-id="${data.app_id}">
                                            <i class="fe fe-activity mr-1"></i> Progress
                                         </button>`;
                        }

                        return btns;
                    }
                }
                ],
                order: [[3, 'asc'], [2, 'desc']] // Not scheduled first, then newest verified
            });

            // Action: AI Auto Schedule
            $('#trackingTable').on('click', '.ai-schedule-btn', function () {
                const btn = $(this);
                const data = btn.data();

                Swal.fire({
                    html: `
                        <div class="ai-schedule-container">
                            <div class="ai-clock-wrapper">
                                <div class="ai-clock-ring"></div>
                                <div class="ai-clock-face"></div>
                                <div class="ai-clock-hand"></div>
                                <div class="ai-clock-center"></div>
                            </div>
                            <h4 class="ai-title text-success mb-2">Optimizing Schedule...</h4>
                            <p class="text-muted mb-4 small">Generating 10-day itinerary for ${data.name}...</p>
                            
                            <div class="ai-schedule-steps text-left pl-3 pr-3">
                                <div class="ai-schedule-step active" id="ai-step-1">
                                    <i class="fe fe-calendar"></i>
                                    <div>
                                        <strong class="d-block text-dark">Analyzing Availability</strong>
                                        <span class="text-xs text-muted">Checking open slots...</span>
                                    </div>
                                </div>
                                <div class="ai-schedule-step" id="ai-step-2">
                                    <i class="fe fe-map-pin"></i>
                                    <div>
                                        <strong class="d-block text-dark">Logistics Check</strong>
                                        <span class="text-xs text-muted">Optimizing training flow...</span>
                                    </div>
                                </div>
                                <div class="ai-schedule-step" id="ai-step-3">
                                    <i class="fe fe-check-circle"></i>
                                    <div>
                                        <strong class="d-block text-dark">Finalizing</strong>
                                        <span class="text-xs text-muted">Saving itinerary...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    width: 500,
                    padding: 0,
                    background: '#fff',
                    didOpen: () => {
                        // Animation Sequence
                        const steps = ['#ai-step-1', '#ai-step-2', '#ai-step-3'];
                        let currentStep = 0;

                        const nextStep = () => {
                            if (currentStep < steps.length) {
                                // Mark previous as done
                                if (currentStep > 0) {
                                    $(steps[currentStep - 1]).removeClass('active').addClass('done');
                                }
                                // Activate current
                                $(steps[currentStep]).addClass('active');
                                currentStep++;
                                setTimeout(nextStep, 800);
                            } else {
                                // All steps done, trigger AJAX
                                performAutoSchedule();
                            }
                        };

                        setTimeout(nextStep, 500);

                        function performAutoSchedule() {
                            $.ajax({
                                url: 'auto_schedule_action.php',
                                type: 'POST',
                                data: {
                                    app_id: data.id,
                                    user_id: data.user,
                                    email: data.email,
                                    name: data.name
                                },
                                dataType: 'json'
                            }).then(response => {
                                if (response.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Itinerary Optimized!',
                                        text: response.message,
                                        timer: 2000,
                                        showConfirmButton: false
                                    });
                                    table.ajax.reload();
                                } else {
                                    Swal.fire('Error', response.message, 'error');
                                }
                            }).catch(error => {
                                Swal.fire('Error', 'Request failed', 'error');
                            });
                        }
                    }
                });
            });

            // Action: View Progress
            $('#trackingTable').on('click', '.view-progress-btn', function () {
                const id = $(this).data('id');

                // Show modal
                $('#viewProgressModal').modal('show');

                // Load content
                $('#progressContent').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>');

                $.get('get_orientation_progress_view.php', { app_id: id })
                    .done(function (html) {
                        $('#progressContent').html(html);
                    })
                    .fail(function () {
                        $('#progressContent').html('<div class="alert alert-danger">Failed to load schedule.</div>');
                    });
            });

            // Action: Mark Complete (Delegated to Modal)
            $('#viewProgressModal').on('click', '.mark-complete-btn', function () {
                const btn = $(this);
                const type = btn.data('type');
                const id = btn.data('id');

                Swal.fire({
                    title: `Mark ${type} as Complete?`,
                    text: "This will unlock the next phase or finalize the process.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Mark Complete',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('update_orientation_progress.php', { app_id: id, type: type, status: 'completed' }, function (res) {
                            if (res.success) {
                                Swal.fire('Updated!', res.message, 'success');
                                // Reload the modal content
                                $.get('get_orientation_progress_view.php', { app_id: id }).done(function (html) {
                                    $('#progressContent').html(html);
                                });
                                // Also reload main table to update status if needed
                                table.ajax.reload(null, false);
                            } else {
                                Swal.fire('Error', res.message, 'error');
                            }
                        }, 'json').fail(function () {
                            Swal.fire('Error', 'Network error or endpoint not found', 'error');
                        });
                    }
                });
            });

        });
    </script>
</body>

</html>