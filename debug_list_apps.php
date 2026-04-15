<?php
require_once 'config.php';
$stmt = $conn->query("SELECT id, user_id, status FROM job_applications");
$apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($apps);
?>