<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr', 'admin']);

// Include helper for $sys_name
include '../helper.php';

$offerId = $_GET['id'] ?? 0;

// Fetch offer details securely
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
    die("Offer not found or access denied.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signed Contract -
        <?php echo htmlspecialchars($offer['firstname'] . ' ' . $offer['lastname']); ?>
    </title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background: #f4f7f6;
            padding: 40px 0;
        }

        .contract-paper {
            background: #fff;
            padding: 60px;
            max-width: 850px;
            margin: 0 auto;
            border: 1px solid #dee2e6;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            font-family: 'Times New Roman', serif;
            line-height: 1.8;
            color: #2c3e50;
        }

        .contract-header h2 {
            font-weight: bold;
            letter-spacing: 2px;
            border-bottom: 2px solid #333;
            display: inline-block;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }

        .signed-image {
            max-width: 250px;
            border-bottom: 1px solid #333;
            margin-bottom: 5px;
        }

        .btn-print {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .contract-paper {
                box-shadow: none;
                border: none;
                padding: 20px;
                max-width: 100%;
            }

            .btn-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <button onclick="window.print()" class="btn btn-primary btn-print shadow-sm">
        Print Contract
    </button>

    <div class="contract-paper">
        <div class="text-center contract-header">
            <h2>EMPLOYMENT CONTRACT</h2>
            <p class="h4"><strong>
                    <?php echo htmlspecialchars($sys_name); ?>
                </strong></p>
        </div>

        <div class="row mt-5">
            <div class="col-12">
                <p><strong>Date of Issue:</strong>
                    <?php echo date('F d, Y', strtotime($offer['created_at'])); ?>
                </p>
                <p><strong>To:</strong>
                    <?php echo htmlspecialchars($offer['firstname'] . ' ' . $offer['lastname']); ?>
                </p>
            </div>
        </div>

        <div class="mt-4">
            <p>Dear
                <?php echo htmlspecialchars($offer['firstname']); ?>,
            </p>

            <p>Following your successful interview process, we are pleased to formalize this employment offer for the
                position of
                <strong>
                    <?php echo htmlspecialchars($offer['job_title']); ?>
                </strong> within <strong>
                    <?php echo htmlspecialchars($sys_name); ?>
                </strong>.
            </p>
        </div>

        <h5 class="mt-5 font-weight-bold">Summary of Employment Terms:</h5>
        <table class="table table-borderless table-sm mt-3">
            <tr>
                <td width="30%"><strong>Position Title:</strong></td>
                <td>
                    <?php echo htmlspecialchars($offer['job_title']); ?>
                </td>
            </tr>
            <tr>
                <td><strong>Location:</strong></td>
                <td>
                    <?php echo htmlspecialchars($offer['location']); ?>
                </td>
            </tr>
            <tr>
                <td><strong>Employment Type:</strong></td>
                <td>
                    <?php echo htmlspecialchars($offer['job_type']); ?>
                </td>
            </tr>
            <tr>
                <td><strong>Initial Monthly Salary:</strong></td>
                <td>₱
                    <?php echo number_format($offer['salary_offer'], 2); ?>
                </td>
            </tr>
        </table>

        <div class="mt-5">
            <p>This document serves as the official record of your employment agreement. By signing this contract, the
                applicant has agreed to the policies, terms, and conditions set forth by the company.</p>
        </div>

        <div class="mt-5 pt-5">
            <div class="row">
                <div class="col-6">
                    <p class="mb-4"><strong>For the Employer:</strong></p>
                    <div style="height: 60px;"></div>
                    <p class="mb-0"><strong>HR Management</strong></p>
                    <p>
                        <?php echo htmlspecialchars($sys_name); ?>
                    </p>
                </div>
                <div class="col-6 text-center">
                    <p class="mb-4"><strong>Applicant Acceptance:</strong></p>
                    <?php if ($offer['status'] === 'signed' && $offer['signature_data']): ?>
                        <img src="<?php echo $offer['signature_data']; ?>" class="signed-image" alt="E-Signature">
                        <p class="small text-muted mb-0"><strong>Digitally Signed</strong></p>
                        <p class="small text-muted font-italic">
                            <?php echo date('M d, Y h:i A', strtotime($offer['signed_at'])); ?>
                        </p>
                    <?php else: ?>
                        <div style="height: 60px; border-bottom: 1px solid #ccc; width: 80%; margin: 0 auto;"></div>
                        <p class="text-danger mt-2 font-weight-bold">[NOT SIGNED YET]</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>