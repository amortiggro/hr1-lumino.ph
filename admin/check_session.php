<?php
// This file will be included in the dashboard to check session inline
require_once '../config.php';
require_once '../auth/role_guard.php';

// Try to require admin role
try {
    requireRole(['admin']);
    $authenticated = true;
    $userId = $_SESSION['user_id'] ?? 'none';
    $role = $_SESSION['role'] ?? 'none';
} catch (Exception $e) {
    $authenticated = false;
    $userId = 'ERROR';
    $role = 'ERROR';
}

header('Content-Type: application/json');
echo json_encode([
    'authenticated' => $authenticated,
    'userId' => $userId,
    'role' => $role,
    'sessionId' => session_id(),
    'message' => $authenticated ? 'User is logged in' : 'User is NOT logged in'
]);
