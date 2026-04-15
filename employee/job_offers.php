<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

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
                <ul class="nav nav-tabs mb-3" id="jobOffersTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="offers-tab" data-toggle="tab" href="#offers" role="tab"
                            data-type="offers">
                            Job Offers
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="contracts-tab" data-toggle="tab" href="#contracts" role="tab"
                            data-type="contracts">
                            Signed Contracts
                        </a>
                    </li>
                </ul>

                <div class="card card-fill shadow">
                    <div class="card-body">
                        <table class="table table-hover" id="offersTable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Job Title</th>
                                    <th>Date Hired</th>
                                    <th>Offer Status</th>
                                    <th>Signed Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Send Contract Modal -->
    <div class="modal fade" id="sendContractModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Job Offer</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <form id="offerForm">
                        <input type="hidden" id="jobApplicationId" name="jobApplicationId">

                        <div class="form-group">
                            <label>Applicant</label>
                            <input type="text" class="form-control" id="applicantName" readonly>
                        </div>

                        <div class="form-group">
                            <label>Job Title</label>
                            <input type="text" class="form-control" id="jobTitle" readonly>
                        </div>

                        <div class="form-group">
                            <label>Salary Offer (Monthly)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">₱</span>
                                </div>
                                <input type="number" class="form-control" id="salaryOffer" name="salaryOffer" required>
                            </div>
                            <small class="text-muted">Enter the final salary to appear in the contract.</small>
                        </div>

                        <div class="alert alert-info">
                            The applicant will receive a notification to view and digitally sign the contract.
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Send Contract</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function () {
            loadOffers('offers');

            // Tab switch listener
            $('#jobOffersTabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                const type = $(e.target).data('type');
                loadOffers(type);
            });

            function loadOffers(type) {
                $('#offersTable').DataTable({
                    destroy: true,
                    processing: true,
                    ajax: {
                        url: 'job_offers_ajax.php',
                        data: { type: type },
                        dataSrc: 'data'
                    },
                    columns: [
                        { data: 'applicant_name' },
                        { data: 'job_title' },
                        { data: 'hired_date' },
                        {
                            data: 'offer_status',
                            render: function (data) {
                                let badge = 'secondary';
                                let text = 'Not Sent';
                                if (data === 'sent') { badge = 'primary'; text = 'Sent'; }
                                if (data === 'signed') { badge = 'success'; text = 'Signed'; }
                                if (data === 'rejected') { badge = 'danger'; text = 'Rejected'; }
                                return `<span class="badge badge-${badge}">${text}</span>`;
                            }
                        },
                        {
                            data: 'signed_at',
                            render: function (data) { return data ? data : '-'; }
                        },
                        {
                            data: null,
                            render: function (data, type, row) {
                                if (row.offer_status === 'pending' || row.offer_status === null) {
                                    return `<button class="btn btn-sm btn-primary send-offer-btn" 
                                        data-id="${row.id}" 
                                        data-name="${row.applicant_name}" 
                                        data-job="${row.job_title}"
                                        data-expected="${row.expected_salary || ''}">
                                        Send Contract
                                    </button>`;
                                } else if (row.offer_status === 'sent') {
                                    return `<span class="text-muted small">Waiting for applicant...</span>`;
                                } else if (row.offer_status === 'signed') {
                                    return `<a href="view_signed_contract.php?id=${row.offer_id}" target="_blank" class="btn btn-sm btn-success">View Contract</a>`;
                                }
                                return '';
                            }
                        }
                    ]
                });
            }

            $(document).on('click', '.send-offer-btn', function () {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const job = $(this).data('job');
                const expected = $(this).data('expected');

                $('#jobApplicationId').val(id);
                $('#applicantName').val(name);
                $('#jobTitle').val(job);
                $('#salaryOffer').val(expected);

                $('#sendContractModal').modal('show');
            });

            $('#offerForm').submit(function (e) {
                e.preventDefault();
                $.post('job_offer_actions.php', $(this).serialize(), function (res) {
                    if (res.status === 'success') {
                        $('#sendContractModal').modal('hide');
                        Swal.fire('Success', 'Contract sent successfully!', 'success');
                        loadOffers();
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }, 'json');
            });
        });
    </script>
</body>

</html>