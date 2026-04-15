<?php
require_once 'config.php';
session_start();
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    die("Not logged in");
}

$stmt = $conn->prepare("SELECT * FROM onboarding_details WHERE user_id = ?");
$stmt->execute([$userId]);
$details = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<pre>";
print_r($details);
echo "</pre>";

$stmt = $conn->prepare("
    SELECT jo.status as offer_status, ja.status as app_status
    FROM job_offers jo
    JOIN job_applications ja ON jo.job_application_id = ja.id
    WHERE ja.user_id = ?
");
$stmt->execute([$userId]);
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Offers/Applications:</h3><pre>";
print_r($offers);
echo "</pre>";
?>