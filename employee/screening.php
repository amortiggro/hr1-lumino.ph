<?php
require_once '../config.php';   // ← ADD THIS
require_once '../auth/role_guard.php';
requireRole(['hr']);


$checkjobAppExist = $conn->prepare("SELECT id FROM job_applications WHERE id = :id");
$checkjobAppExist->execute(['id'=>$_GET['app']]);
$countcheckjobAppExist = $checkjobAppExist->rowCount();

if($countcheckjobAppExist == 0) {
    header("Location: ../page-404");
    exit();
}

$appId = (int) $_GET['app'];

$savedStmt = $conn->prepare("
    SELECT question_id, rating
    FROM screening_results
    WHERE job_application_id = :app_id
");
$savedStmt->execute(['app_id' => $appId]);

$savedRatings = [];
foreach ($savedStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $savedRatings[$row['question_id']] = $row['rating'];
}

$statusStmt = $conn->prepare("
    SELECT status FROM job_applications WHERE id = :id
");
$statusStmt->execute(['id' => $appId]);
$currentStatus = $statusStmt->fetchColumn();



include 'header.php';
?>
<style>
    .alert {
        margin-bottom: 1rem;
    }
</style>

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
                        <h1 class="page-title">Screening</h1>
                    </div> 
                </div>
            </div>
<?php
$catStmt = $conn->prepare("
    SELECT id, question_category 
    FROM questions_screening_cat 
    WHERE isDeleted = 0
");
$catStmt->execute();
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
?>


            <div class="col-12">
<div id="alert-wrapper">
<?php if (isset($_GET['saved']) && $_GET['saved'] == 1): ?>
    <div id="success-alert" class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>Success!</strong> Screening has been saved successfully.
        <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
        </button>
    </div>

    <script>
        if (window.history.replaceState) {
            const url = new URL(window.location);
            url.searchParams.delete('saved');
            window.history.replaceState({}, document.title, url.toString());
        }
    </script>
<?php endif; ?>
</div>


                <div class="card card-fill timeline">
                  <div class="card-body">
 <form method="POST" action="save_screening.php?app=<?= (int)$_GET['app'] ?>">
<?php foreach ($categories as $cat): ?>
    <h5 class="font-weight-bold text-primary mb-2">
        <?= htmlspecialchars($cat['question_category']) ?>
    </h5>

    <div class="table-responsive mb-4">
       
        <table class="table table-bordered">
            <thead class="thead-light">
                <tr>
                    <th style="width:70%">Question</th>
                    <th style="width:30%" class="text-center">Rating (1–10)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $qStmt = $conn->prepare("
                    SELECT id, questions 
                    FROM questions_screening 
                    WHERE question_screening_cat_id = :cat_id
                      AND isDeleted = 0
                ");
                $qStmt->execute(['cat_id' => $cat['id']]);
                $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if ($questions): ?>
                    <?php foreach ($questions as $q): ?>
                        <tr>
                            <td><?= htmlspecialchars($q['questions']) ?></td>
                            <td class="text-center">
                               <select 
                                    name="rating[<?= $q['id'] ?>]" 
                                    class="form-control form-control-sm w-50 mx-auto"
                                    required
                                >
                                    <option value="">--</option>
                                    <?php for ($i = 1; $i <= 10; $i++): ?>
                                        <option value="<?= $i ?>"
                                            <?= (isset($savedRatings[$q['id']]) && $savedRatings[$q['id']] == $i) ? 'selected' : '' ?>
                                        >
                                            <?= $i ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2" class="text-muted text-center">
                            No questions found
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th class="text-right">Final Result</th>
                    <th class="text-center">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="final_status" value="passed_screening" 
                                <?= $currentStatus === 'passed_screening' ? 'checked' : '' ?>>
                            <label class="form-check-label text-success font-weight-bold">
                                Passed
                            </label>
                        </div>

                        <div class="form-check form-check-inline">
                            
                            <input class="form-check-input" type="radio" name="final_status" value="failed"
                                <?= $currentStatus === 'failed' ? 'checked' : '' ?>>
                            <label class="form-check-label text-danger font-weight-bold">
                                Failed
                            </label>
                        </div>
                    </th>
                </tr>
            </tfoot>
        </table>

        <div class="text-right mt-3">
                <button class="btn btn-primary">
                    Save Screening
                </button>
            </div>

    </div>

<?php endforeach; ?>

</div>
        </form>

                </div>
            </div>
        </main>
    </div>
    <?php  include 'footer.php'; ?>
<script>
setTimeout(() => {
    const alert = document.getElementById('success-alert');
    const wrapper = document.getElementById('alert-wrapper');

    if (alert && wrapper) {
        alert.classList.remove('show');

        // remove space after fade animation
        setTimeout(() => {
            wrapper.remove();
        }, 300); // match Bootstrap fade duration
    }
}, 3000);
</script>

</body>
</html>