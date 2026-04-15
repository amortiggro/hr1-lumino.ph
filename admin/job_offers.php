<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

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
                        <h1 class="page-title">Job Offers Oversight</h1>
                        <p class="text-muted">Monitor all employment contracts sent to applicants.</p>

                        <div class="card shadow">
                            <div class="card-body">
                                <table class="table table-hover" id="adminOffersTable" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th>Applicant</th>
                                            <th>Job Title</th>
                                            <th>Salary Offered</th>
                                            <th>Status</th>
                                            <th>Sent Date</th>
                                            <th>Signed Date</th>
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
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <script>
        $(document).ready(function () {
            $('#adminOffersTable').DataTable({
                destroy: true,
                processing: true,
                ajax: {
                    url: 'job_offers_ajax.php',
                    dataSrc: 'data'
                },
                columns: [
                    { data: 'applicant_name' },
                    { data: 'job_title' },
                    {
                        data: 'salary_offer',
                        render: function (data) { return '₱' + parseFloat(data).toLocaleString(); }
                    },
                    {
                        data: 'offer_status',
                        render: function (data) {
                            let badge = 'secondary';
                            if (data === 'sent') badge = 'primary';
                            if (data === 'signed') badge = 'success';
                            if (data === 'rejected') badge = 'danger';
                            return `<span class="badge badge-${badge}">${data.toUpperCase()}</span>`;
                        }
                    },
                    {
                        data: 'created_at',
                        render: function (data) { return data ? new Date(data).toLocaleDateString() : '-'; }
                    },
                    {
                        data: 'signed_at',
                        render: function (data) { return data ? new Date(data).toLocaleDateString() : '-'; }
                    },
                    {
                        data: null,
                        render: function (data, type, row) {
                            if (row.offer_status === 'signed') {
                                return `<a href="../applicant/view_offer_admin.php?id=${row.id}" target="_blank" class="btn btn-sm btn-outline-primary">View Contract</a>`;
                            }
                            return '-';
                        }
                    }
                ],
                order: [[4, 'desc']]
            });
        });
    </script>
</body>

</html>