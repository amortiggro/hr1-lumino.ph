<?php
header("Content-Type: application/json");
require_once __DIR__ . '/../config.php';

// 1. Authenticate Request (CORS instead of API Key)
// 1. Authenticate Request (CORS)
$allowed_origins = [
    "https://hr2.lumino-ph.com",
    "http://log2.lumino-ph.com",
    "https://log2.lumino-ph.com"
];

if (isset($_SERVER['HTTP_ORIGIN']) && in_array($_SERVER['HTTP_ORIGIN'], $allowed_origins)) {
    header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
}

// Debug Logging
file_put_contents('api_debug.log', date('[Y-m-d H:i:s] ') . $_SERVER['REQUEST_METHOD'] . ' ' . $_SERVER['REQUEST_URI'] . " Body: " . file_get_contents('php://input') . "\n", FILE_APPEND);

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}


// 2. Handle Actions
$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        listRequests($conn);
        break;

    case 'update':
        updateRequest($conn);
        break;

    case 'create':
        createRequest($conn);
        break;

    default:
        // Default to list if action matches nothing, though previous fallback handles empty.
        // But if they send ?action=invalid, show list or error? Default behavior is listRequests for empty.
        // The switch handles exact matches.
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function listRequests($conn)
{
    try {
        // Fetch pending requests with user details
        $stmt = $conn->prepare("
            SELECT r.id, r.department_name, r.position_name, r.quantity, r.status, r.created_at, 
            u.firstname as transferred_firstname, u.lastname as transferred_lastname
            FROM employee_transfer_requests r 
            LEFT JOIN users u ON u.id = r.transferred_user_id 
            ORDER BY r.created_at DESC
        ");
        $stmt->execute();
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $requests]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function createRequest($conn)
{
    // Only allow POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        exit;
    }

    // Get input
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $department_name = $input['department_name'] ?? null;
    $position_name = $input['position_name'] ?? null;
    $quantity = $input['quantity'] ?? null;

    if (!$department_name || !$position_name || !$quantity) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields (department_name, position_name, quantity)']);
        exit;
    }

    try {
        $stmt = $conn->prepare("INSERT INTO employee_transfer_requests (department_name, position_name, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$department_name, $position_name, $quantity]);

        // Notify Admins
        require_once __DIR__ . '/../notifications_helper.php';
        notifyAdmins(
            "New Transfer Request",
            "A new request for $quantity $position_name(s) in $department_name has been received.",
            "employee_requests.php"
        );

        echo json_encode(['success' => true, 'message' => 'Request created successfully', 'id' => $conn->lastInsertId()]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateRequest($conn)
{
    // Only allow POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        exit;
    }

    // Get input (support both JSON and Form Data)
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $id = $input['id'] ?? null;
    $user_id = $input['transferred_user_id'] ?? null;
    $status = $input['status'] ?? 'completed';

    if (!$id || !$user_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields (id, transferred_user_id)']);
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE employee_transfer_requests SET status = ?, transferred_user_id = ? WHERE id = ?");
        $stmt->execute([$status, $user_id, $id]);

        if ($stmt->rowCount() > 0) {
            // Trigger Logistics 2 Integration
            if ($status == 'completed' && $user_id) {
                $userStmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $userStmt->execute([$user_id]);
                $user = $userStmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    require_once __DIR__ . '/../logistics_helper.php';
                    sendToLogistics2($user);

                    // Remove user from local database as they are now in a different department/system
                    $delParams = [$user_id];
                    $delStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $delStmt->execute($delParams);
                }
            }

            echo json_encode(['success' => true, 'message' => 'Request updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes made or ID not found']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>