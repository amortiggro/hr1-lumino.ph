<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appId = $_POST['jobApplicationId'];
    $salary = $_POST['salaryOffer'];

    if (empty($appId) || empty($salary)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing fields']);
        exit;
    }

    // Check if offer already exists
    $stmt = $conn->prepare("SELECT id FROM job_offers WHERE job_application_id = ?");
    $stmt->execute([$appId]);
    if ($stmt->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Offer already sent!']);
        exit;
    }

    // Insert new offer
    $stmt = $conn->prepare("INSERT INTO job_offers (job_application_id, salary_offer, status) VALUES (?, ?, 'sent')");
    if ($stmt->execute([$appId, $salary])) {
        echo json_encode(['status' => 'success', 'message' => 'Contract sent successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }
    exit;
}
?>