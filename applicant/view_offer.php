<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

$offerId = $_GET['id'] ?? 0;
$userId = $_SESSION['user_id'];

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
        WHERE jo.id = ? AND u.id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$offerId, $userId]);
$offer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$offer) {
    die("Offer not found or access denied.");
}

include 'header.php';
?>
<style>
    .contract-paper {
        background: #fff;
        padding: 40px;
        border: 1px solid #ddd;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        font-family: 'Times New Roman', serif;
        line-height: 1.6;
        color: #333;
    }

    .signature-pad-wrapper {
        border: 2px dashed #ccc;
        background: #f9f9f9;
        display: inline-block;
        position: relative;
    }

    canvas {
        display: block;
        cursor: crosshair;
    }

    .signed-image {
        max-width: 200px;
        border-bottom: 1px solid #000;
    }
</style>

<body class="vertical light">
    <div class="wrapper">
        <?php include 'topbar.php';
        include 'sidebar.php'; ?>

        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h1 class="page-title">Review Contract</h1>
                            <a href="job_offers.php" class="btn btn-secondary">Back</a>
                        </div>

                        <!-- Contract Content -->
                        <div class="contract-paper mb-4" id="contractContent">
                            <div class="text-center mb-5">
                                <h2>EMPLOYMENT CONTRACT</h2>
                                <p><strong>
                                        <?php echo htmlspecialchars($sys_name); ?>
                                    </strong></p>
                            </div>

                            <p><strong>Date:</strong>
                                <?php echo date('F d, Y'); ?>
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
                                <li><strong>Start Date:</strong> Immediately upon signing</li>
                            </ul>

                            <p class="mt-4">
                                By signing below, you acknowledge and agree to the terms and conditions outlined in this
                                offer.
                                This contract represents the full agreement between you and the company.
                            </p>

                            <div class="mt-5">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>For the Company:</strong></p>
                                        <p>HR Department</p>
                                        <p>
                                            <?php echo htmlspecialchars($sys_name); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Applicant Signature:</strong></p>

                                        <?php if ($offer['status'] === 'signed' && $offer['signature_data']): ?>
                                            <img src="<?php echo $offer['signature_data']; ?>" class="signed-image">
                                            <p class="small text-muted">Signed on
                                                <?php echo date('M d, Y h:i A', strtotime($offer['signed_at'])); ?>
                                            </p>
                                        <?php else: ?>
                                            <div class="signature-area">
                                                <div class="signature-pad-wrapper">
                                                    <canvas id="signaturePad" width="400" height="200"></canvas>
                                                </div>
                                                <div class="mt-2">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                                        onclick="clearSignature()">Clear</button>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <?php if ($offer['status'] !== 'signed'): ?>
                            <div class="card shadow">
                                <div class="card-body text-center">
                                    <p class="text-muted">Please sign in the box above to accept the offer.</p>
                                    <button type="button" class="btn btn-success btn-lg" onclick="saveContract()">Sign &
                                        Accept Contract</button>
                                    <button type="button" class="btn btn-danger btn-lg ml-3">Reject Offer</button>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Init Canvas
        const canvas = document.getElementById('signaturePad');
        let signaturePadCtx = null;
        if (canvas) {
            signaturePadCtx = canvas.getContext('2d');
            let isDrawing = false;

            // Mouse Events
            canvas.addEventListener('mousedown', startDrawing);
            canvas.addEventListener('mouseup', stopDrawing);
            canvas.addEventListener('mousemove', draw);

            // Touch Events (for mobile)
            canvas.addEventListener('touchstart', (e) => {
                e.preventDefault(); // Prevent scrolling
                const touch = e.touches[0];
                const mouseEvent = new MouseEvent('mousedown', {
                    clientX: touch.clientX,
                    clientY: touch.clientY
                });
                canvas.dispatchEvent(mouseEvent);
            });
            canvas.addEventListener('touchend', () => {
                const mouseEvent = new MouseEvent('mouseup', {});
                canvas.dispatchEvent(mouseEvent);
            });
            canvas.addEventListener('touchmove', (e) => {
                e.preventDefault();
                const touch = e.touches[0];
                const mouseEvent = new MouseEvent('mousemove', {
                    clientX: touch.clientX,
                    clientY: touch.clientY
                });
                canvas.dispatchEvent(mouseEvent);
            });

            function startDrawing(e) {
                isDrawing = true;
                draw(e);
            }

            function stopDrawing() {
                isDrawing = false;
                signaturePadCtx.beginPath();
            }

            function draw(e) {
                if (!isDrawing) return;

                const rect = canvas.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                signaturePadCtx.lineWidth = 2;
                signaturePadCtx.lineCap = 'round';
                signaturePadCtx.strokeStyle = '#000';

                signaturePadCtx.lineTo(x, y);
                signaturePadCtx.stroke();
                signaturePadCtx.beginPath();
                signaturePadCtx.moveTo(x, y);
            }
        }

        function clearSignature() {
            if (signaturePadCtx) {
                signaturePadCtx.clearRect(0, 0, canvas.width, canvas.height);
                // Reset path
                signaturePadCtx.beginPath();
            }
        }

        function saveContract() {
            if (!signaturePadCtx) return;

            // Check if blank (simple check)
            const blank = document.createElement('canvas');
            blank.width = canvas.width;
            blank.height = canvas.height;
            if (canvas.toDataURL() === blank.toDataURL()) {
                Swal.fire('Error', 'Please sign the contract before submitting.', 'error');
                return;
            }

            const signatureData = canvas.toDataURL('image/png');
            const offerId = <?php echo $offerId; ?>;

            Swal.fire({
                title: 'Confirm Signing',
                text: "You are about to legally accept this employment offer.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, I Accept',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Signing your contract',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: 'sign_contract_action.php',
                        type: 'POST',
                        data: {
                            offer_id: offerId,
                            signature: signatureData
                        },
                        dataType: 'json',
                        success: function (res) {
                            console.log('Success response:', res);
                            if (res.status === 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Signed!',
                                    text: res.message || 'Contract accepted successfully.',
                                    confirmButtonColor: '#28a745'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: res.message || 'Failed to sign contract'
                                });
                            }
                        },
                        error: function (xhr, status, error) {
                            console.error('AJAX Error:', status, error);
                            console.error('Response Text:', xhr.responseText);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Failed to submit signature. Please check console for details.'
                            });
                        }
                    });
                }
            });
        }
    </script>
</body>

</html>