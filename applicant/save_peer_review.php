<?php
require_once '../config.php';
require_once '../auth/role_guard.php';
requireRole(['applicant']);

header('Content-Type: application/json');

if(empty($_POST['reviewee_id']) || empty($_POST['review_text'])){
    echo json_encode(['status'=>'error','message'=>'Please fill all required fields.']);
    exit;
}

$reviewer_id = $_SESSION['user_id'];
$reviewee_id = $_POST['reviewee_id'];
$review_text = $_POST['review_text'];
$rating = $_POST['rating'] ?? 5;

try {
    $conn = $pdo->open();
    $stmt = $conn->prepare("
        INSERT INTO peer_reviews (reviewer_id, reviewee_id, review_text, rating)
        VALUES (:reviewer_id, :reviewee_id, :review_text, :rating)
    ");
    $stmt->execute([
        'reviewer_id'=>$reviewer_id,
        'reviewee_id'=>$reviewee_id,
        'review_text'=>$review_text,
        'rating'=>$rating
    ]);

    echo json_encode(['status'=>'success','message'=>'Review submitted successfully.']);

} catch(PDOException $e){
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
