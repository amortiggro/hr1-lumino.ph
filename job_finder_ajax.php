<?php
session_start();
require_once 'config.php';

$title = $_GET['title'] ?? '';
$location = $_GET['location'] ?? '';

$isApplicant = isset($_SESSION['user_id']) && $_SESSION['role'] === 'applicant';

$stmt = $conn->prepare("
    SELECT j.*, p.name AS position_name
    FROM jobs j
    JOIN positions p ON p.id = j.position_id
    WHERE j.status = 'open'
      AND j.title LIKE :title
      AND j.location LIKE :location
    ORDER BY j.created_at DESC
");

$stmt->execute([
    ':title' => "%$title%",
    ':location' => "%$location%"
]);

$jobs = $stmt->fetchAll();

if (!$jobs) {
    echo '<div class="alert alert-info">No jobs found.</div>';
    exit;
}

foreach ($jobs as $job):
    $shortDesc = strlen($job['description']) > 150 ? substr($job['description'], 0, 150) . '...' : $job['description'];
    $fullDesc = nl2br(htmlspecialchars($job['description']));
    $fullQual = nl2br(htmlspecialchars($job['qualifications'] ?? 'No specific qualifications listed.'));

    $encTitle = rawurlencode($job['title']);
    $encDesc = rawurlencode($fullDesc);
    $encQual = rawurlencode($fullQual);

    $salaryStr = '₱' . number_format($job['salary_min']) . ' – ₱' . number_format($job['salary_max']);
    ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card glass-card h-100 border-0 shadow-sm" style="transition: transform 0.3s ease;">
            <div class="card-body p-4 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="badge badge-primary px-2 py-1 small fw-600 text-uppercase" style="font-size: 0.65rem;">
                        <i class="fe fe-tag mr-1"></i><?= htmlspecialchars($job['job_type']) ?>
                    </span>
                    <small class="text-muted"><i
                            class="fe fe-calendar mr-1"></i><?= date('M d', strtotime($job['created_at'])) ?></small>
                </div>

                <h5 class="card-title fw-bold text-dark mb-1"><?= htmlspecialchars($job['title']) ?></h5>
                <p class="small text-primary font-weight-bold mb-3"><?= htmlspecialchars($job['position_name']) ?></p>

                <div class="mb-3">
                    <div class="d-flex align-items-center mb-1">
                        <i class="fe fe-map-pin fe-12 text-muted mr-2"></i>
                        <span class="small text-muted"><?= htmlspecialchars($job['location']) ?></span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fe fe-briefcase fe-12 text-success mr-2"></i>
                        <span class="small text-success font-weight-bold"><?= $salaryStr ?></span>
                    </div>
                </div>

                <p class="text-muted small mb-4 flex-grow-1">
                    <?= htmlspecialchars($shortDesc) ?>
                    <a href="#" class="text-primary fw-600 ml-1"
                        onclick="viewJobDetails('<?= $job['id'] ?>', '<?= $encTitle ?>', '<?= $encDesc ?>', '<?= $encQual ?>', '<?= htmlspecialchars($job['location']) ?>', '<?= htmlspecialchars($job['job_type']) ?>', '<?= $salaryStr ?>'); return false;">
                        More Details
                    </a>
                </p>

                <div class="mt-auto pt-3 border-top">
                    <?php if ($isApplicant): ?>
                        <button class="btn btn-primary btn-block shadow-sm" onclick="applyJob(<?= (int) $job['id'] ?>)">
                            <i class="fe fe-send mr-2"></i>Apply Now
                        </button>
                    <?php else: ?>
                        <a href="index.php?t=apply" class="btn btn-primary btn-block">
                            <i class="fe fe-log-in mr-2"></i>Login to Apply
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>