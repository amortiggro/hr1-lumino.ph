<?php
require_once '../config.php';

$id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT 
        u.firstname, u.lastname,
        j.title,
        sa.schedule_date, sa.schedule_time, sa.schedule_location,
        sa.interview_result,
        hr.status AS request_status
    FROM hiring_requests hr
    JOIN scheduled_appointments sa ON sa.id = hr.scheduled_appointment_id
    JOIN job_applications ja ON ja.id = sa.job_application_id
    JOIN users u ON u.id = ja.user_id
    JOIN jobs j ON j.id = ja.job_id
    WHERE hr.id = ?
");
$stmt->execute([$id]);
$info = $stmt->fetch(PDO::FETCH_ASSOC);

// Screening results
$screening = $conn->prepare("
    SELECT q.questions, sr.rating
    FROM screening_results sr
    JOIN questions_screening q ON q.id = sr.question_id
    WHERE sr.job_application_id = (
        SELECT job_application_id FROM scheduled_appointments 
        WHERE id = (SELECT scheduled_appointment_id FROM hiring_requests WHERE id = ?)
    )
");
$screening->execute([$id]);

// Interview evaluation
$evaluation = $conn->prepare("
    SELECT step, is_checked, remarks
    FROM interview_evaluations
    WHERE scheduled_appointment_id = (
        SELECT scheduled_appointment_id FROM hiring_requests WHERE id = ?
    )
");
$evaluation->execute([$id]);
?>

<h5>Applicant Information</h5>
<p><strong>Name:</strong> <?= $info['firstname'] . ' ' . $info['lastname'] ?></p>
<p><strong>Position:</strong> <?= $info['title'] ?></p>
<input type="hidden" id="request_status_val" value="<?= $info['request_status'] ?>">

<hr>

<h5>Screening Results</h5>
<table class="table table-sm table-bordered">
    <tr>
        <th>Question</th>
        <th>Rating</th>
    </tr>
    <?php while ($row = $screening->fetch()): ?>
        <tr>
            <td><?= htmlspecialchars($row['questions']) ?></td>
            <td><?= $row['rating'] ?></td>
        </tr>
    <?php endwhile; ?>
</table>

<hr>

<h5>Interview Evaluation</h5>
<table class="table table-sm table-bordered">
    <tr>
        <th>Step</th>
        <th>Completed</th>
        <th>Remarks</th>
    </tr>
    <?php while ($row = $evaluation->fetch()): ?>
        <tr>
            <td><?= $row['step'] ?></td>
            <td><?= $row['is_checked'] ? '✔' : '✖' ?></td>
            <td><?= htmlspecialchars($row['remarks']) ?></td>
        </tr>
    <?php endwhile; ?>
</table>