<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin', 'hr']);

$appId = $_POST['job_application_id'] ?? 0;

if (!$appId) {
    echo "Invalid Application ID";
    exit;
}

    // Development Mode: ALWAYS re-evaluate to verify parser fixes.
    // We do NOT check check if screening_score is null.
    
    $score = 0;
    $feedback = "Screening Service Unavailable.";
    $is_qualified = false;
    
    // Get Job ID & Resume
    $jStmt = $conn->prepare("SELECT job_id, resume FROM job_applications WHERE id = :id");
    $jStmt->execute([':id' => $appId]);
    $jobApp = $jStmt->fetch();
    
    $debugText = "";

    if ($jobApp) {

    try {
        if (file_exists('../ScreeningService.php')) {
            require_once '../ScreeningService.php';
            if (class_exists('ScreeningService')) {
                $screener = new ScreeningService();
                $evaluation = $screener->evaluate($job['qualifications'] ?? '', '../' . $jobApp['resume']);
            
                $score = $evaluation['score'];
                $feedback = $evaluation['feedback'];
                $is_qualified = $evaluation['is_qualified'];
            }
        }
    } catch (Throwable $e) {
        error_log("Screening Fetch Error: " . $e->getMessage());
        $feedback = "Screening skipped due to configuration error: " . $e->getMessage();
    }

    // Debug Info if score is 0
    if ($score == 0) {
        $fullPath = '../' . $jobApp['resume'];
        $debugText = "Resume Path: " . $jobApp['resume'];

        if (file_exists($fullPath)) {
            $debugText .= " (File Exists, Size: " . filesize($fullPath) . " bytes)";
            // Optional: peek at content length if text extraction failed
            // $debugText .= " Content: " . substr(file_get_contents($fullPath), 0, 50) . "..."; 
        } else {
            $debugText .= " (File NOT Found at $fullPath)";
        }
    }

    // Update DB - Advisory ONLY, do not change status
    $uStmt = $conn->prepare("UPDATE job_applications SET screening_score = :s, screening_feedback = :f WHERE id = :id");
    $uStmt->execute([':s' => $score, ':f' => $feedback, ':id' => $appId]);

    // if ($is_qualified) {
    //     $uStmt = $conn->prepare("UPDATE job_applications SET screening_score = :s, screening_feedback = :f, status = 'passed_screening' WHERE id = :id");
    // } else {
    //     $uStmt = $conn->prepare("UPDATE job_applications SET screening_score = :s, screening_feedback = :f WHERE id = :id");
    // }
    // $uStmt->execute([':s' => $score, ':f' => $feedback, ':id' => $appId]);

} else {
    echo "Application details not found.";
    exit;
}

// Display Logic
$badgeClass = $is_qualified ? 'badge-success' : 'badge-danger';
$badgeText = $is_qualified ? 'QUALIFIED' : 'NOT QUALIFIED';
?>

<div class="mb-4">
    <h1 class="display-4 text-center mb-0">
        <span class="badge <?= $badgeClass ?>"><?= $badgeText ?></span>
    </h1>
    <?php if ($is_qualified): ?>
        <p class="text-success font-weight-bold mt-2">Recommended for Interview</p>
        <button class="btn btn-success mt-2 update-status-btn" data-id="<?= $appId ?>" data-status="passed">
            <i class="fe fe-check-circle mr-2"></i> Forward to Interview
        </button>
    <?php else: ?>
        <p class="text-muted mt-2">Below Qualification Threshold (Score: <?= $score ?>%)</p>
        <button class="btn btn-danger mt-2 update-status-btn" data-id="<?= $appId ?>" data-status="failed">
            <i class="fe fe-x-circle mr-2"></i> Mark as Failed
        </button>
    <?php endif; ?>
</div>

<div class="text-left bg-light p-3 rounded">
    <h6 class="font-weight-bold">Detailed Feedback:</h6>
    <p class="mb-0">
        <?php
        // Simple Markdown-ish to HTML parser for display
        $formatted = htmlspecialchars($feedback);
        $formatted = preg_replace('/^### (.*)$/m', '<h5 class="mt-3 text-primary">$1</h5>', $formatted);
        $formatted = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $formatted);

        // Handle list
        $formatted = preg_replace('/^- (.*)$/m', '<li>$1</li>', $formatted);
        // Wrap adjacent lis in ul
        $formatted = preg_replace('/(<li>.*<\/li>\s*)+/', '<ul class="pl-3">$0</ul>', $formatted);

        echo nl2br($formatted); // preserve other line breaks
        ?>
    </p>

    <?php if (!empty($debugText)): ?>
        <hr>
        <div class="alert alert-warning">
            <strong>Debug Info:</strong> <?= htmlspecialchars($debugText) ?>
        </div>
    <?php endif; ?>
</div>