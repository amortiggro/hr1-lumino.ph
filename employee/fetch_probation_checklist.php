<?php
require_once '../config.php';



header('Content-Type: application/json');

if (!isset($_GET['training_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Training ID not provided.']);
    exit;
}

$training_id = $_GET['training_id'];

try {
    $conn = $pdo->open();

    $stmt = $conn->prepare("
        SELECT id, item_text, completed
        FROM probation_checklist
        WHERE training_id = :training_id
        ORDER BY id ASC
    ");
    $stmt->execute(['training_id' => $training_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'items' => $items
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
