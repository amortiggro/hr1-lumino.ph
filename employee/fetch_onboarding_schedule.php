<?php
require_once '../config.php';

$conn = $pdo->open();

$appointmentId = $_POST['appointment_id'];
$type          = $_POST['type'];

$stmt = $conn->prepare("
    SELECT *
    FROM onboarding_schedules
    WHERE scheduled_appointment_id = :id
      AND type = :type
    LIMIT 1
");

$stmt->execute([
    ':id'   => $appointmentId,
    ':type' => $type
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'exists' => $data ? true : false,
    'data'   => $data
]);
