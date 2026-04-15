<?php
// Simplistic read-only view for Admin to see the signed contract
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['admin', 'hr']); // Admin or HR can view

// Reuse the applicant view logic roughly, but stripped of actions
$offerId = $_GET['id'] ?? 0;

$sql = "SELECT 
            jo.*,
            u.firstname, u.lastname,
            j.title as job_title,
            j.location,
            j.job_type
        FROM job_offers jo
        JOIN job_applications ja ON jo.job_application_id = ja.id
        JOIN jobs j ON ja.job_id = j.id
        JOIN users u ON ja.user_id = u.id
        WHERE jo.id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$offerId]);
$offer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$offer) {
    die("Offer not found.");
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Contract View</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background: #eee;
            padding: 20px;
        }

        .contract-paper {
            background: #fff;
            padding: 40px;
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #ddd;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            font-family: 'Times New Roman', serif;
            line-height: 1.6;
        }

        .signed-image {
            max-width: 200px;
            border-bottom: 1px solid #000;
        }
    </style>
</head>

<body>
    <div class="contract-paper">
        <div class="text-center mb-5">
            <h2>EMPLOYMENT CONTRACT</h2>
            <p><strong>
                    <?php echo htmlspecialchars($sys_name); ?>
                </strong></p>
        </div>

        <p><strong>Date:</strong>
            <?php echo date('F d, Y', strtotime($offer['created_at'])); ?>
        </p>
        <p><strong>To:</strong>
            <?php echo htmlspecialchars($offer['firstname'] . ' ' . $offer['lastname']); ?>
        </p>

        <p>Dear
            <?php echo htmlspecialchars($offer['firstname']); ?>,
        </p>

        <p>We are pleased to offer you the position of <strong>
                <?php echo htmlspecialchars($offer['job_title']); ?>
            </strong> at
            <?php echo htmlspecialchars($sys_name); ?>.
        </p>

        <h4 class="mt-4">Terms of Employment</h4>
        <ul>
            <li><strong>Position:</strong>
                <?php echo htmlspecialchars($offer['job_title']); ?>
            </li>
            <li><strong>Location:</strong>
                <?php echo htmlspecialchars($offer['location']); ?>
            </li>
            <li><strong>Type:</strong>
                <?php echo htmlspecialchars($offer['job_type']); ?>
            </li>
            <li><strong>Monthly Salary:</strong> ₱
                <?php echo number_format($offer['salary_offer'], 2); ?>
            </li>
        </ul>

        <div class="mt-5">
            <div class="row">
                <div class="col-6">
                    <p><strong>For the Company:</strong></p>
                    <p>HR Department</p>
                </div>
                <div class="col-6">
                    <p><strong>Applicant Signature:</strong></p>
                    <?php if ($offer['status'] === 'signed' && $offer['signature_data']): ?>
                        <img src="<?php echo $offer['signature_data']; ?>" class="signed-image">
                        <p class="small text-muted">Signed on
                            <?php echo date('M d, Y h:i A', strtotime($offer['signed_at'])); ?>
                        </p>
                    <?php else: ?>
                        <p class="text-muted">[Not Signed Yet]</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>