<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

header('Content-Type: application/json');

$badge_id = $_POST['badge_id'] ?? null;
$user_id  = $_POST['user_id'] ?? null;

if (!$badge_id || !$user_id) {
    echo json_encode(['status'=>'error','message'=>'Badge and Employee are required.']);
    exit;
}

try {
    $conn = $pdo->open();
    $stmt = $conn->prepare("
        INSERT INTO user_badges (user_id, badge_id, awarded_by, awarded_at)
        VALUES (:user_id, :badge_id, :awarded_by, NOW())
    ");
    $stmt->execute([
        'user_id'  => $user_id,
        'badge_id' => $badge_id,
        'awarded_by'=>   $_SESSION['user_id']
    ]);

    echo json_encode(['status'=>'success','message'=>'Badge awarded successfully.']);
} catch(PDOException $e) {
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
