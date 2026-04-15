<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

header('Content-Type: application/json');

if (!isset($_POST['training_id']) || !isset($_POST['items'])) {
    echo json_encode(['status' => 'error', 'message' => 'Required data missing.']);
    exit;
}

$training_id = $_POST['training_id'];
$items = $_POST['items'];

try {
    $conn = $pdo->open();

    // Check if checklist already exists for this training
    $checkStmt = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM probation_checklist 
        WHERE training_id = :training_id
    ");
    $checkStmt->execute(['training_id' => $training_id]);
    $row = $checkStmt->fetch();

    if ($row['total'] > 0) {
        echo json_encode([
            'status' => 'locked',
            'message' => 'This checklist has already been saved and cannot be altered.'
        ]);
        exit;
    }

    // Begin transaction
    $conn->beginTransaction();

    $insertStmt = $conn->prepare("
        INSERT INTO probation_checklist (training_id, item_text) 
        VALUES (:training_id, :item_text)
    ");

    foreach ($items as $item) {
        $item = trim($item);
        if ($item !== '') {
            $insertStmt->execute([
                'training_id' => $training_id,
                'item_text' => $item
            ]);
        }
    }

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Checklist saved successfully. It is now locked and cannot be edited.'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
