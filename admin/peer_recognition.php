<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$conn = $pdo->open();

include 'header.php';

// Fetch all peer reviews
$reviews = $conn->query("
    SELECT pr.id, 
           CONCAT_WS(' ', r.firstname, r.lastname) AS reviewer_name,
           CONCAT_WS(' ', e.firstname, e.lastname) AS reviewee_name,
           pr.review_text,
           pr.rating,
           pr.status,
           pr.created_at
    FROM peer_reviews pr
    INNER JOIN users r ON r.id = pr.reviewer_id
    INNER JOIN users e ON e.id = pr.reviewee_id
    ORDER BY pr.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<body class="vertical light">
    <div class="wrapper">
        <?php
        include 'topbar.php';
        include 'sidebar.php';
        ?>

        <main role="main" class="main-content">
            <div class="container-fluid">

                <!-- PAGE HEADER -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h1 class="page-title">Peer Recognition & Kudos</h1>
                        <p class="text-muted">Track peer-to-peer reviews. Admins can monitor all submitted reviews and
                            their status.</p>
                    </div>
                </div>

                <!-- REVIEWS TABLE -->
                <div class="row">
                    <div class="col-12">
                        <div class="card card-fill">
                            <div class="card-header">
                                <strong class="card-title">All Peer Reviews</strong>
                            </div>
                            <div class="card-body table-responsive">
                                <table class="table table-bordered table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Reviewer</th>
                                            <th>Reviewee</th>
                                            <th>Review</th>
                                            <th>Rating</th>
                                            <th>Status</th>
                                            <th>Date Submitted</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($reviews)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">No peer reviews yet.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($reviews as $row): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars(ucwords($row['reviewer_name'])) ?></strong>
                                                    </td>
                                                    <td><strong><?= htmlspecialchars(ucwords($row['reviewee_name'])) ?></strong>
                                                    </td>
                                                    <td>
                                                        <div class="bg-light p-2 rounded small border-left border-primary"
                                                            style="border-width: 3px !important;">
                                                            "<?= htmlspecialchars($row['review_text']) ?>"
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="h6 mb-0"><?= $row['rating'] ?> <i
                                                                class="fe fe-star text-warning"></i></div>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge badge-pill badge-<?= $row['status'] == 'unread' ? 'warning' : 'success' ?>">
                                                            <?= ucfirst($row['status']) ?>
                                                        </span>
                                                    </td>
                                                    <td><small
                                                            class="text-muted"><?= date('M d, Y', strtotime($row['created_at'])) ?></small>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>