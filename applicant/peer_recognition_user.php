<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$conn = $pdo->open();
$userId = $_SESSION['user_id']; // assuming session stores logged-in user

include 'header.php';

// Fetch all users except self
$employees = $conn->prepare("
    SELECT id, firstname, lastname 
    FROM users 
    WHERE role='applicant' AND id != :user_id
    ORDER BY firstname, lastname
");
$employees->execute(['user_id' => $userId]);
$employeeList = $employees->fetchAll(PDO::FETCH_ASSOC);

// Fetch reviews submitted by this user
$myReviews = $conn->prepare("
    SELECT pr.id, u.firstname, u.lastname, pr.review_text, pr.rating, pr.created_at
    FROM peer_reviews pr
    INNER JOIN users u ON u.id = pr.reviewee_id
    WHERE pr.reviewer_id = :user_id
    ORDER BY pr.created_at DESC
");
$myReviews->execute(['user_id' => $userId]);
$myReviewsList = $myReviews->fetchAll(PDO::FETCH_ASSOC);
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
                        <p class="text-muted">Leave reviews for your colleagues and track your submitted kudos.</p>
                        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#leaveReviewModal">
                            + Leave Review
                        </button>
                    </div>
                </div>

                <!-- MY REVIEWS -->
                <div class="row">
                    <div class="col-12">
                        <div class="card card-fill">
                            <div class="card-header">
                                <strong class="card-title">My Submitted Reviews</strong>
                            </div>
                            <div class="card-body table-responsive">
                                <table class="table table-bordered table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Reviewee</th>
                                            <th>Review</th>
                                            <th>Rating</th>
                                            <th>Date Submitted</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($myReviewsList)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">You haven't submitted any
                                                    reviews yet.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($myReviewsList as $r): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($r['firstname'] . ' ' . $r['lastname']) ?></td>
                                                    <td><?= htmlspecialchars($r['review_text']) ?></td>
                                                    <td><?= $r['rating'] ?></td>
                                                    <td><?= date('M d, Y H:i', strtotime($r['created_at'])) ?></td>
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

    <!-- LEAVE REVIEW MODAL -->
    <div class="modal fade" id="leaveReviewModal" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="leaveReviewForm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Leave Peer Review</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <label>Reviewee</label>
                            <select name="reviewee_id" class="form-control" required>
                                <option value="">Select Employee</option>
                                <?php foreach ($employeeList as $emp): ?>
                                    <option value="<?= $emp['id'] ?>">
                                        <?= htmlspecialchars($emp['firstname'] . ' ' . $emp['lastname']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Review</label>
                            <textarea name="review_text" class="form-control" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Rating (1-5)</label>
                            <input type="number" name="rating" min="1" max="5" value="5" class="form-control" required>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-primary">Submit Review</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function () {

            $('#leaveReviewForm').on('submit', function (e) {
                e.preventDefault();

                $.post('save_peer_review.php', $(this).serialize(), function (res) {
                    if (res.status === 'success') {
                        ModalHelper.showAlert(res.message, function () {
                            $('#leaveReviewModal').modal('hide');
                            location.reload();
                        });
                    } else {
                        ModalHelper.showAlert(res.message);
                    }
                }, 'json');
            });

        });
    </script>
</body>

</html>