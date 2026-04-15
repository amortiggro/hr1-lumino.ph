<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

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
                    <div class="col-12 mb-4">
                        <h1 class="h3 mb-1 fw-bold">My Job Offers</h1>
                        <p class="text-muted mb-0">Review and sign your career opportunities.</p>
                    </div>

                    <div class="card glass-card border-0">
                        <div class="card-body p-4">
                            <table class="table table-hover" id="myOffersTable">
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Date Received</th>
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
        $(document).ready(function () {
            // Load offers
            $.get('job_offers_ajax.php', function (res) {
                let html = '';
                if (res.data && res.data.length > 0) {
                    res.data.forEach(row => {
                        let badge = 'secondary';
                        let text = 'Pending';
                        if (row.offer_status === 'sent') { badge = 'primary'; text = 'Ready to Review'; }
                        if (row.offer_status === 'signed') { badge = 'success'; text = 'Signed'; }

                        html += `
                        <tr>
                            <td>${row.job_title}</td>
                            <td>${row.sent_date}</td>
                            <td><span class="badge badge-${badge}">${text}</span></td>
                            <td>
                                <a href="view_offer.php?id=${row.offer_id}" class="btn btn-sm btn-info">View Contract</a>
                            </td>
                        </tr>
                        `;
                    });
                } else {
                    html = '<tr><td colspan="4" class="text-center">No job offers received yet.</td></tr>';
                }
                $('#myOffersTable tbody').html(html);
            }, 'json');
        });
    </script>
</body>

</html>