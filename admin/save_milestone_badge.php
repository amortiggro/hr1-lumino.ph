<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

header('Content-Type: application/json');

$badge_name   = $_POST['badge_name'] ?? '';
$description  = $_POST['description'] ?? '';
$type         = $_POST['type'] ?? '';
$rule_code    = $_POST['rule_code'] ?? null;
$icon         = $_POST['icon'] ?? null;

if (!$badge_name || !$type) {
    echo json_encode(['status'=>'error','message'=>'Badge name and type are required.']);
    exit;
}

try {
    $conn = $pdo->open();
    $stmt = $conn->prepare("
        INSERT INTO milestone_badges (badge_name, description, type, rule_code, icon, is_active, created_at)
        VALUES (:badge_name, :description, :type, :rule_code, :icon, 1, NOW())
    ");
    $stmt->execute([
        'badge_name'  => $badge_name,
        'description' => $description,
        'type'        => $type,
        'rule_code'   => $rule_code,
        'icon'        => $icon
    ]);

    echo json_encode(['status'=>'success','message'=>'Milestone badge added successfully.']);
} catch(PDOException $e) {
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
