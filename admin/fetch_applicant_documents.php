<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$conn = $pdo->open();

$appId = $_POST['application_id'] ?? 0;

$stmt = $conn->prepare("
    SELECT 
        u.firstname,
        u.lastname,
        ja.resume
    FROM job_applications ja
    JOIN users u ON u.id = ja.user_id
    WHERE ja.id = :id
");
$stmt->execute(['id' => $appId]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$app || empty($app['resume'])) {
    echo '<p class="text-muted text-center">No document uploaded.</p>';
    exit;
}

$resumePath = '../' . $app['resume'];
$ext = strtolower(pathinfo($resumePath, PATHINFO_EXTENSION));
?>

<div class="mb-3">
    <strong>Applicant:</strong>
    <?= htmlspecialchars($app['firstname'].' '.$app['lastname']) ?>
</div>

<div class="border rounded p-3">

<?php if ($ext === 'pdf'): ?>
    <iframe 
        src="<?= $resumePath ?>" 
        width="100%" 
        height="500px" 
        style="border:none;">
    </iframe>

<?php elseif (in_array($ext, ['jpg','jpeg','png'])): ?>
    <img src="<?= $resumePath ?>" class="img-fluid rounded">

<?php else: ?>
    <p>
        <a href="<?= $resumePath ?>" target="_blank" class="btn btn-primary">
            Download Resume
        </a>
    </p>
<?php endif; ?>

</div>
