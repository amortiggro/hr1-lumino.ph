<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

header('Content-Type: application/json');

$userId = $_SESSION['user_id'];

// Get offers for this user
$sql = "SELECT 
            jo.id as offer_id,
            jo.status as offer_status,
            jo.created_at as sent_date,
            j.title as job_title
        FROM job_offers jo
        JOIN job_applications ja ON jo.job_application_id = ja.id
        JOIN jobs j ON ja.job_id = j.id
        WHERE ja.user_id = ?
        ORDER BY jo.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$userId]);
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($offers as &$offer) {
    if ($offer['sent_date']) {
        $offer['sent_date'] = date('M d, Y', strtotime($offer['sent_date']));
    }
}

echo json_encode(['data' => $offers]);
?>