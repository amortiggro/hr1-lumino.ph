<?php
// Start output buffering immediately to catch ANY stray output
ob_start();

require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

// Suppress errors and clean buffer to ensure valid JSON
error_reporting(0);
ini_set('display_errors', 0);

// Clean the buffer
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];

    // Sanitize
    $sss = $_POST['sss_number'] ?? '';
    $tin = $_POST['tin_number'] ?? '';
    $philhealth = $_POST['philhealth_number'] ?? '';
    $pagibig = $_POST['pagibig_number'] ?? '';
    $ecName = $_POST['emergency_contact_name'] ?? '';
    $ecPhone = $_POST['emergency_contact_phone'] ?? '';

    // New Fields
    $currentAddr = $_POST['current_address'] ?? '';
    $permAddr = $_POST['permanent_address'] ?? '';

    // Removed Birth Date and Birth Place

    $civilStatus = $_POST['civil_status'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $nationality = $_POST['nationality'] ?? '';
    $mobile = $_POST['mobile_number'] ?? '';

    if (empty($permAddr))
        $permAddr = $currentAddr; // Default if empty

    // Removed check for birthDate and Bank Details
    if (empty($sss) || empty($tin) || empty($currentAddr) || empty($mobile)) {
        echo json_encode(['status' => 'error', 'message' => 'Required fields missing']);
        exit;
    }

    try {
        // Check if exists
        $stmt = $conn->prepare("SELECT id FROM onboarding_details WHERE user_id = ?");
        $stmt->execute([$userId]);

        if ($stmt->fetch()) {
            // Update
            $sql = "UPDATE onboarding_details SET 
                sss_number=?, tin_number=?, philhealth_number=?, pagibig_number=?,
                emergency_contact_name=?, emergency_contact_phone=?,
                current_address=?, permanent_address=?,
                civil_status=?, gender=?, nationality=?, mobile_number=?,
                verification_status='reviewing',
                updated_at=NOW()
                WHERE user_id=?";
        } else {
            // Insert
            $sql = "INSERT INTO onboarding_details 
                (sss_number, tin_number, philhealth_number, pagibig_number, 
                emergency_contact_name, emergency_contact_phone, 
                current_address, permanent_address,
                civil_status, gender, nationality, mobile_number, 
                verification_status, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)";
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $sss,
            $tin,
            $philhealth,
            $pagibig,
            $ecName,
            $ecPhone,
            $currentAddr,
            $permAddr,
            $civilStatus,
            $gender,
            $nationality,
            $mobile,
            $userId
        ]);

        echo json_encode(['status' => 'success', 'message' => 'Saved successfully']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>