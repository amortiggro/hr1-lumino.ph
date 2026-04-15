<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

$userId = $_GET['user_id'] ?? null;
if (!$userId)
    exit('No user ID provided');

$conn = $pdo->open();
$stmt = $conn->prepare("
    SELECT ml.*, u.firstname, u.lastname 
    FROM manual_training_logs ml
    LEFT JOIN users u ON ml.created_by = u.id
    WHERE ml.user_id = ? 
    ORDER BY ml.date_conducted DESC
");
$stmt->execute([$userId]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($logs)): ?>
    <div class="alert alert-light text-center">
        No physical training events logged yet.
    </div>
<?php else: ?>
    <div class="list-group list-group-flush">
        <?php foreach ($logs as $log): ?>
            <div class="list-group-item px-0">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="mb-1">
                            <?= htmlspecialchars($log['title']) ?>
                        </h6>
                        <p class="small text-muted mb-1">
                            <strong>Date:</strong>
                            <?= date('M d, Y h:i A', strtotime($log['date_conducted'])) ?>
                            | <strong>Duration:</strong>
                            <?= $log['duration_hours'] ?> hrs
                        </p>
                        <p class="small text-muted mb-2">
                            <strong>Logged by:</strong>
                            <?= htmlspecialchars($log['firstname'] . ' ' . $log['lastname']) ?>
                        </p>
                    </div>
                    <span class="badge badge-pill badge-<?= $log['status'] === 'Completed' ? 'success' : 'warning' ?>">
                        <?= $log['status'] ?>
                    </span>
                </div>
                <p class="small mb-2">
                    <?= nl2br(htmlspecialchars($log['description'])) ?>
                </p>

                <div class="d-flex justify-content-between">
                    <?php if ($log['evidence_file']): ?>
                        <a href="../<?= htmlspecialchars($log['evidence_file']) ?>" target="_blank"
                            class="btn btn-xs btn-outline-info">
                            <i class="fe fe-image mr-1"></i> View Evidence
                        </a>
                    <?php else: ?>
                        <span class="text-muted small italic">No evidence attached</span>
                    <?php endif; ?>

                    <?php if (!empty($log['signature_data'])): ?>
                        <span class="text-success small"><i class="fe fe-edit-3 mr-1"></i> Digitally Signed</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>