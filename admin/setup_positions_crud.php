<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin']);

header('Content-Type: application/json');

$mode = $_GET['mode'] ?? $_POST['mode'] ?? '';

try {
    if ($mode === 'list') {
        // Fetch positions for DataTables
        $stmt = $conn->prepare("SELECT id, name FROM positions WHERE is_active = 1");
        $stmt->execute();
        $positions = $stmt->fetchAll();

        echo json_encode(['data' => $positions]);
        exit;
    }

    if ($mode === 'save') {
        $id = $_POST['position_id'] ?? null;
        $name =  trim(strtoupper($_POST['name']) ?? '');

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Position name is required']);
            exit;
        }

        if ($id) {
            // Update
            $stmt = $conn->prepare("UPDATE positions SET name = :name WHERE id = :id");
            $stmt->execute(['name' => $name, 'id' => $id]);
            echo json_encode(['status' => 'success', 'message' => 'Position updated successfully']);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO positions (name) VALUES (:name)");
            $stmt->execute(['name' => $name]);
            echo json_encode(['status' => 'success', 'message' => 'Position added successfully']);
        }
        exit;
    }

    if ($mode === 'get') {
        $id = $_GET['id'] ?? null;
        if (!$id) throw new Exception('Invalid ID');

        $stmt = $conn->prepare("SELECT id, name FROM positions WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $position = $stmt->fetch();

        if (!$position) throw new Exception('Position not found');

        echo json_encode(['status' => 'success', 'data' => $position]);
        exit;
    }

    if ($mode === 'delete') {
        $id = $_POST['id'] ?? null;
        if (!$id) throw new Exception('Invalid ID');

        $stmt = $conn->prepare("UPDATE positions SET is_active = 0  WHERE id = :id");
        $stmt->execute(['id' => $id]);

        echo json_encode(['status' => 'success', 'message' => 'Position deleted successfully']);
        exit;
    }

    throw new Exception('Invalid mode');

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
