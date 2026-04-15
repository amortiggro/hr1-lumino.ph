<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

header('Content-Type: application/json');

if(!isset($_POST['badge_id'], $_POST['badge_name'], $_POST['type'])) {
    echo json_encode(['status'=>'error','message'=>'Incomplete data']);
    exit;
}

$badge_id = $_POST['badge_id'];
$badge_name = $_POST['badge_name'];
$description = $_POST['description'] ?? '';
$type = $_POST['type'];
$rule_code = $_POST['rule_code'] ?? '';
$icon = $_POST['icon'] ?? '';

try {
    $conn = $pdo->open();

    $stmt = $conn->prepare("UPDATE milestone_badges 
                            SET badge_name=:badge_name, description=:description, type=:type, rule_code=:rule_code, icon=:icon
                            WHERE id=:id");
    $stmt->execute([
        'badge_name'=>$badge_name,
        'description'=>$description,
        'type'=>$type,
        'rule_code'=>$rule_code,
        'icon'=>$icon,
        'id'=>$badge_id
    ]);

    echo json_encode(['status'=>'success','message'=>'Badge updated successfully']);
} catch(PDOException $e) {
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
