<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['hr', 'admin']);

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT * FROM onboarding_details WHERE id = ?");
$stmt->execute([$id]);
$d = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$d) {
    echo '<div class="alert alert-danger">Details not found.</div>';
    exit;
}
?>

<div class="row">
    <div class="col-12 mb-3">
        <h6 class="text-primary">Personal Information</h6>
        <table class="table table-sm table-bordered">
            <tr>
                <th width="20%">Nationality</th>
                <td>
                    <?= htmlspecialchars($d['nationality']) ?>
                </td>
                <th width="20%">Civil Status</th>
                <td>
                    <?= htmlspecialchars($d['civil_status']) ?>
                </td>
            </tr>
            <tr>
                <th>Gender</th>
                <td>
                    <?= htmlspecialchars($d['gender']) ?>
                </td>
                <th>Mobile</th>
                <td>
                    <?= htmlspecialchars($d['mobile_number']) ?>
                </td>
            </tr>
            <tr>
                <th>Current Address</th>
                <td colspan="3">
                    <?= nl2br(htmlspecialchars($d['current_address'])) ?>
                </td>
            </tr>
            <tr>
                <th>Permanent Address</th>
                <td colspan="3">
                    <?= nl2br(htmlspecialchars($d['permanent_address'])) ?>
                </td>
            </tr>
        </table>
    </div>

    <div class="col-md-6">
        <h6 class="text-primary">Government IDs</h6>
        <table class="table table-sm table-bordered">
            <tr>
                <th>SSS</th>
                <td>
                    <?= htmlspecialchars($d['sss_number']) ?>
                </td>
            </tr>
            <tr>
                <th>TIN</th>
                <td>
                    <?= htmlspecialchars($d['tin_number']) ?>
                </td>
            </tr>
            <tr>
                <th>PhilHealth</th>
                <td>
                    <?= htmlspecialchars($d['philhealth_number']) ?>
                </td>
            </tr>
            <tr>
                <th>Pag-IBIG</th>
                <td>
                    <?= htmlspecialchars($d['pagibig_number']) ?>
                </td>
            </tr>
        </table>
    </div>
    <div class="col-md-6">
        <h6 class="mt-3 text-primary">Emergency Contact</h6>
        <table class="table table-sm table-bordered">
            <tr>
                <th>Name</th>
                <td>
                    <?= htmlspecialchars($d['emergency_contact_name']) ?>
                </td>
            </tr>
            <tr>
                <th>Phone</th>
                <td>
                    <?= htmlspecialchars($d['emergency_contact_phone']) ?>
                </td>
            </tr>
        </table>
    </div>
</div>