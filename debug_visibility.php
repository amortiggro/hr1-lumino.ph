<?php
require_once 'config.php';
$stmt = $conn->query("SELECT id, email, google_id FROM users WHERE id = 21");
$user = $stmt->fetch(PDO::FETCH_ASSOC);
echo "<h3>Verification of ID 21</h3><pre>";
print_r($user);
echo "</pre>";

$stmt = $conn->query("SELECT * FROM job_applications WHERE id = 26");
echo "<h3>Job Application 26</h3><pre>";
print_r($stmt->fetch(PDO::FETCH_ASSOC));
echo "</pre>";
?>