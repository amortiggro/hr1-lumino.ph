<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$userId = $_SESSION['user_id'];

// Fetch user's onboarding details
$stmt = $conn->prepare("
    SELECT od.*, u.firstname, u.lastname, u.email
    FROM onboarding_details od
    JOIN users u ON od.user_id = u.id
    WHERE od.user_id = ?
");
$stmt->execute([$userId]);
$details = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if user has a signed contract (status = Onboarding)
// Check if user has a signed contract (Source of Truth: job_offers table)
$stmt = $conn->prepare("
    SELECT 1
    FROM job_offers jo
    JOIN job_applications ja ON jo.job_application_id = ja.id
    WHERE ja.user_id = ? AND jo.status = 'signed'
    LIMIT 1
");
$stmt->execute([$userId]);
$hasOnboardingStatus = $stmt->fetch();

// DEBUG - Remove this after verification
error_log("Applicant Debug: user_id=$userId, hasOnboardingStatus=" . ($hasOnboardingStatus ? 'YES' : 'NO') . ", current_status=" . ($details['verification_status'] ?? 'NONE'));

$pageTitle = "Onboarding";
?>
<!doctype html>
<html lang="en">

<head>
    <?php include 'header.php'; ?>
</head>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php'; ?>
        <?php include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <div class="row align-items-center my-4">
                            <div class="col">
                                <h1 class="h3 mb-1 fw-bold">Onboarding Verification</h1>
                                <p class="text-muted mb-0">Provide your information to finalize your employment.</p>
                            </div>
                        </div>

                        <?php if (!$hasOnboardingStatus): ?>
                            <div class="alert alert-info">
                                <i class="fe fe-info fe-16 mr-2"></i>
                                You need to sign your job offer contract before accessing the onboarding form.
                            </div>
                        <?php else: ?>

                            <?php if ($details): ?>
                                <!-- Status Card -->
                                <div class="card glass-card mb-4 border-0">
                                    <div class="card-body p-4">
                                        <h5 class="card-title h6 mb-4 text-uppercase fw-600" style="letter-spacing: 0.5px;">
                                            Verification Status</h5>
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <p class="mb-0"><strong>Status:</strong>
                                                    <?php
                                                    $status = $details['verification_status'] ?? 'pending';
                                                    if (empty($status))
                                                        $status = 'pending';

                                                    $badgeClass = 'badge-secondary';
                                                    $statusText = $status;

                                                    if ($status == 'pending') {
                                                        $badgeClass = 'badge-warning';
                                                        $statusText = 'Instruction - Pending Completion';
                                                    } elseif ($status == 'reviewing') {
                                                        $badgeClass = 'badge-primary';
                                                        $statusText = 'Reviewing - Verification in Progress';
                                                    } elseif ($status == 'verified') {
                                                        $badgeClass = 'badge-success';
                                                        $statusText = 'Verified - Ready for Next Steps';
                                                    } elseif ($status == 'rejected') {
                                                        $badgeClass = 'badge-danger';
                                                        $statusText = 'Correction Required';
                                                    }
                                                    ?>
                                                    <span class="badge <?= $badgeClass ?> px-3 py-2 ml-2">
                                                        <?= strtoupper($statusText) ?>
                                                    </span>
                                                </p>
                                            </div>
                                            <?php if ($status == 'verified' && $details['verified_at']): ?>
                                                <div class="col-md-6 text-md-right mt-3 mt-md-0">
                                                    <p class="text-muted small mb-0">Verified on:
                                                        <strong><?= date('M d, Y', strtotime($details['verified_at'])) ?></strong>
                                                    </p>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($status == 'rejected' && !empty($details['rejection_reason'])): ?>
                                            <div class="alert alert-danger mt-4 border-0 shadow-sm" style="border-radius: 0.75rem;">
                                                <strong class="d-block mb-1">Feedback from HR:</strong>
                                                <?= nl2br(htmlspecialchars($details['rejection_reason'])) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($status == 'verified'): ?>
                                            <div class="alert alert-success mt-4 border-0 shadow-sm"
                                                style="border-radius: 0.75rem;">
                                                <i class="fe fe-check-circle fe-16 mr-2"></i>
                                                Everything looks good! HR will contact you for orientation scheduling.
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>


                            <?php
                            $isReadOnly = ($status == 'reviewing' || $status == 'verified');
                            $readonlyAttr = $isReadOnly ? 'readonly' : '';
                            $disabledAttr = $isReadOnly ? 'disabled' : '';
                            ?>

                            <?php if (true): // Always show form ?>
                                <!-- Onboarding Form -->
                                <div class="card glass-card border-0">
                                    <div class="card-body p-4">
                                        <h5 class="card-title h6 mb-4 text-uppercase fw-600" style="letter-spacing: 0.5px;">
                                            Personal Information & ID Details</h5>

                                        <div class="alert alert-info mb-4 border-0 shadow-sm"
                                            style="border-radius: 0.75rem; background: rgba(27, 104, 255, 0.05); color: #1b68ff;">
                                            <i class="fe fe-info fe-16 mr-2"></i>
                                            Please verify all entries before submission. Required fields are marked with (*).
                                        </div>

                                        <form id="onboardingForm">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label>Current Address <span class="text-danger">*</span></label>
                                                    <textarea class="form-control" name="current_address" rows="2" required
                                                        <?= $readonlyAttr ?>><?= htmlspecialchars($details['current_address'] ?? '') ?></textarea>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label>Permanent Address</label>
                                                    <textarea class="form-control" name="permanent_address" rows="2"
                                                        <?= $readonlyAttr ?>><?= htmlspecialchars($details['permanent_address'] ?? '') ?></textarea>
                                                    <small class="text-muted">Leave blank if same as current address</small>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <label>Civil Status</label>
                                                    <select class="form-control" name="civil_status" <?= $disabledAttr ?>>
                                                        <option value="">Select</option>
                                                        <option <?= ($details['civil_status'] ?? '') == 'Single' ? 'selected' : '' ?>>Single</option>
                                                        <option <?= ($details['civil_status'] ?? '') == 'Married' ? 'selected' : '' ?>>Married</option>
                                                        <option <?= ($details['civil_status'] ?? '') == 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                                                        <option <?= ($details['civil_status'] ?? '') == 'Separated' ? 'selected' : '' ?>>Separated</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 mb-3">
                                                    <label>Gender</label>
                                                    <select class="form-control" name="gender" <?= $disabledAttr ?>>
                                                        <option value="">Select</option>
                                                        <option <?= ($details['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male
                                                        </option>
                                                        <option <?= ($details['gender'] ?? '') == 'Female' ? 'selected' : '' ?>>
                                                            Female</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 mb-3">
                                                    <label>Nationality</label>
                                                    <input type="text" class="form-control" name="nationality"
                                                        value="<?= htmlspecialchars($details['nationality'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label>Mobile Number <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" name="mobile_number" required
                                                        value="<?= htmlspecialchars($details['mobile_number'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                            </div>

                                            <hr class="my-4">
                                            <h6 class="mb-3">Government ID Numbers</h6>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label>SSS Number <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" name="sss_number" required
                                                        value="<?= htmlspecialchars($details['sss_number'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label>TIN Number <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" name="tin_number" required
                                                        value="<?= htmlspecialchars($details['tin_number'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label>PhilHealth Number</label>
                                                    <input type="text" class="form-control" name="philhealth_number"
                                                        value="<?= htmlspecialchars($details['philhealth_number'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label>Pag-IBIG Number</label>
                                                    <input type="text" class="form-control" name="pagibig_number"
                                                        value="<?= htmlspecialchars($details['pagibig_number'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                            </div>

                                            <hr class="my-4">
                                            <h6 class="mb-3">Emergency Contact</h6>

                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label>Emergency Contact Name</label>
                                                    <input type="text" class="form-control" name="emergency_contact_name"
                                                        value="<?= htmlspecialchars($details['emergency_contact_name'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label>Emergency Contact Phone</label>
                                                    <input type="text" class="form-control" name="emergency_contact_phone"
                                                        value="<?= htmlspecialchars($details['emergency_contact_phone'] ?? '') ?>"
                                                        <?= $readonlyAttr ?>>
                                                </div>
                                            </div>
                                            <?php if (!$isReadOnly): ?>
                                                <div class="mt-4">
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fe fe-save fe-16 mr-2"></i>Submit for Verification
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>

                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $('#onboardingForm').on('submit', function (e) {
            e.preventDefault();

            $.post('save_onboarding_details.php', $(this).serialize(), function (response) {
                if (response.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Submitted!',
                        text: 'Your onboarding information has been submitted for verification.',
                        confirmButtonColor: '#3085d6'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to submit information'
                    });
                }
            }, 'json');
        });
    </script>
</body>

</html>