<?php
// Bypass environment check for CLI
$host = "localhost";
$db = "recruitment";
$user = "root";
$pass = "";
$charset = "utf8mb4";
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $conn = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    echo "DB Connection Failed: " . $e->getMessage() . "\n";
    exit;
}

echo "--- Admin Dashboard Data Debug ---\n";

// Pendings
$st = $conn->query("SELECT status, COUNT(*) as count FROM job_applications WHERE status NOT IN ('hired', 'rejected') GROUP BY status");
echo "Active Statuses (Pending):\n";
while ($r = $st->fetch())
    echo " - {$r['status']}: {$r['count']}\n";

// Trends
$st = $conn->query("SELECT DATE(applied_at) as date, COUNT(*) as count FROM job_applications GROUP BY DATE(applied_at) ORDER BY DATE(applied_at) DESC LIMIT 10");
$trends = $st->fetchAll();
echo "\nTrends Data:\n";
print_r($trends);

// Recruiter Load
$st = $conn->query("SELECT u.firstname, COUNT(ja.id) as assigned_count FROM users u JOIN job_applications ja ON ja.assigned_hr = u.id WHERE u.role = 'hr' GROUP BY u.id");
echo "\nRecruiter Loads:\n";
print_r($st->fetchAll());

?>